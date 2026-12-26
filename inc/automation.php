<?php
declare(strict_types=1);

/**
 * Automatik-Regeln je Projekt: „Wenn <Auslöser> und <Bedingungen>, dann <Aktionen>“.
 *
 * - ticket_event_log() merkt sich jedes Ereignis (automation_enqueue); ausgeführt wird
 *   am Ende der Anfrage (automation_flush, aus json_out und als shutdown-Rückfall),
 *   nie mitten in einer Transaktion.
 * - Änderungen einer Regel lösen keine weiteren Regeln aus (keine Schleifen).
 * - Zeitgesteuerte Auslöser (fällig in N Tagen, überfällig) laufen höchstens stündlich
 *   alle 10 Minuten bei live.poll und feuern je Regel und Karte einmal am Tag.
 * - Im Verlauf erscheinen die Änderungen ohne Person als „Automatik: <Regel>“.
 */

function automation_triggers(): array
{
    return [
        'created' => 'Aufgabe angelegt',
        'moved' => 'in eine Spalte verschoben',
        'assigned' => 'Bearbeiter geändert',
        'priority' => 'Priorität geändert',
        'labels' => 'Labels geändert',
        'comment' => 'Kommentar geschrieben',
        'checklist_complete' => 'Checkliste ganz abgehakt',
        'due_soon' => 'Frist in N Tagen (täglich)',
        'overdue' => 'Frist überschritten (täglich)',
        'schedule' => 'Zeitplan mit JQL',
        'manual' => 'Knopf an der Karte',
        'incoming' => 'Webhook von außen',
    ];
}

function automation_actions(): array
{
    return [
        'move' => 'in Spalte verschieben',
        'assign' => 'Bearbeiter setzen',
        'priority' => 'Priorität setzen',
        'add_label' => 'Label hinzufügen',
        'remove_label' => 'Label entfernen',
        'due' => 'Frist setzen (heute + N Tage)',
        'comment' => 'Kommentar schreiben',
        'checklist' => 'Checklistenpunkte anlegen',
        'notify' => 'Benachrichtigen',
        'email' => 'E-Mail senden',
        'watch' => 'Beobachter hinzufügen',
        'archive' => 'Archivieren',
        'create' => 'Aufgabe anlegen',
        'webhook' => 'Webhook aufrufen',
        'chat' => 'Teams/Slack-Nachricht senden',
        'ai' => 'KI schreibt Kommentar (KI-Aktion)',
        'related' => 'Für verbundene Aufgaben …',
        'if' => 'Wenn / Sonst-Block',
        'condition' => 'Weiter nur wenn …',
    ];
}

function automation_condition_fields(): array
{
    return [
        'column' => 'Spalte',
        'priority' => 'Priorität',
        'assignee' => 'Bearbeiter',
        'label' => 'Label',
        'type' => 'Typ',
        'title' => 'Titel enthält',
        'due' => 'Frist',
        'checklist' => 'Checkliste',
        'actor' => 'Ausgelöst von',
        'jql' => 'passt zu JQL',
        'children' => 'Aufgaben im Epic',
        'stale' => 'unverändert seit (Tagen)',
    ];
}

function automation_enqueue(int $ticketId, ?int $userId, string $kind, ?string $field, ?string $old, ?string $new): void
{
    if (!empty($GLOBALS['KANBAN_AUTOMATION_RUNNING'])) {
        return;
    }
    $trigger = match (true) {
        $kind === 'created' => 'created',
        $kind === 'update' && $field === 'bucket' => 'moved',
        $kind === 'update' && $field === 'assignee' => 'assigned',
        $kind === 'update' && $field === 'priority' => 'priority',
        $kind === 'update' && $field === 'labels' => 'labels',
        $kind === 'comment' => 'comment',
        $kind === 'checklist_done' => 'checklist_complete',
        default => null,
    };
    if ($trigger === null) {
        return;
    }
    if (!isset($GLOBALS['KANBAN_AUTOMATION_QUEUE'])) {
        $GLOBALS['KANBAN_AUTOMATION_QUEUE'] = [];
        register_shutdown_function('automation_flush');
    }
    $GLOBALS['KANBAN_AUTOMATION_QUEUE'][] = ['ticket_id' => $ticketId, 'user_id' => $userId, 'trigger' => $trigger];
}

/** Gesammelte Ereignisse abarbeiten. Fehler einer Regel halten nichts anderes auf. */
function automation_flush(): void
{
    $queue = $GLOBALS['KANBAN_AUTOMATION_QUEUE'] ?? [];
    if (!$queue || !empty($GLOBALS['KANBAN_AUTOMATION_RUNNING'])) {
        return;
    }
    $pdo = db();
    if ($pdo->inTransaction()) {
        return; // später, aus dem shutdown-Rückfall
    }
    $GLOBALS['KANBAN_AUTOMATION_QUEUE'] = [];
    $seen = [];
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = true;
    try {
        foreach ($queue as $event) {
            $key = $event['ticket_id'] . '|' . $event['trigger'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $st = $pdo->prepare('SELECT project_id FROM tickets WHERE id = ? AND archived_at IS NULL');
            $st->execute([$event['ticket_id']]);
            $projectId = (int)($st->fetchColumn() ?: 0);
            if ($projectId === 0) {
                continue;
            }
            foreach (automation_rules($projectId, true) as $rule) {
                if ($rule['trigger']['type'] !== $event['trigger']) {
                    continue;
                }
                automation_try($rule, (int)$event['ticket_id'], $event['user_id']);
            }
        }
    } finally {
        $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = false;
    }
}

/** Zeitgesteuerte Regeln eines Projekts, höchstens alle 10 Minuten (je Karte trotzdem nur einmal am Tag). */
function automation_run_scheduled(int $projectId): void
{
    $pdo = db();
    $rules = array_filter(automation_rules($projectId, true), static fn($r) => in_array($r['trigger']['type'], ['due_soon', 'overdue', 'schedule'], true));
    if (!$rules) {
        return;
    }
    $hour = date('Y-m-d H:') . intdiv((int)date('i'), 10);
    $st = $pdo->prepare('UPDATE automation_rules SET last_scheduled = ? WHERE project_id = ? AND enabled = 1 AND (last_scheduled IS NULL OR last_scheduled <> ?)');
    $st->execute([$hour, $projectId, $hour]);
    if ($st->rowCount() === 0) {
        return; // in diesem 10-Minuten-Fenster schon gelaufen
    }
    $today = date('Y-m-d');
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = true;
    try {
        foreach ($rules as $rule) {
            $type = $rule['trigger']['type'];
            if ($type === 'schedule') {
                automation_run_schedule_rule($rule);
                continue;
            }
            if ($type === 'due_soon') {
                $days = max(0, min(60, (int)($rule['trigger']['days'] ?? 1)));
                $st = $pdo->prepare('SELECT t.id FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.project_id = ? AND t.archived_at IS NULL AND b.is_done = 0 AND t.due_date = ?');
                $st->execute([$projectId, date('Y-m-d', strtotime("+$days days"))]);
            } else {
                $st = $pdo->prepare('SELECT t.id FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.project_id = ? AND t.archived_at IS NULL AND b.is_done = 0 AND t.due_date IS NOT NULL AND t.due_date <> \'\' AND t.due_date < ?');
                $st->execute([$projectId, $today]);
            }
            $mark = $pdo->prepare('INSERT OR IGNORE INTO automation_daily (rule_id, ticket_id, day) VALUES (?, ?, ?)');
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $ticketId) {
                $mark->execute([(int)$rule['id'], (int)$ticketId, $today]);
                if ($mark->rowCount() === 0) {
                    continue; // heute schon
                }
                automation_try($rule, (int)$ticketId, null);
            }
        }
        $pdo->prepare('DELETE FROM automation_daily WHERE day < ?')->execute([date('Y-m-d', strtotime('-14 days'))]);
    } finally {
        $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = false;
    }
}

/** Zeitfenster eines Zeitplans, z. B. „2026-12-09 14“ (stündlich), „2026-12-09“ (täglich), „2026-W50“ (wöchentlich); null = noch nicht fällig. */
function automation_schedule_slot(array $trigger, ?int $now = null): ?string
{
    $now ??= time();
    $every = (string)($trigger['every'] ?? 'daily');
    if ($every === 'hourly') {
        return date('Y-m-d H', $now);
    }
    [$h, $m] = array_map('intval', explode(':', (string)($trigger['time'] ?? '08:00')) + [0, 0]);
    if ((int)date('G', $now) * 60 + (int)date('i', $now) < $h * 60 + $m) {
        return null;
    }
    if ($every === 'weekly') {
        if ((int)date('N', $now) < (int)($trigger['weekday'] ?? 1)) {
            return null;
        }
        return date('o-\WW', $now);
    }
    return date('Y-m-d', $now);
}

function automation_run_schedule_rule(array $rule): void
{
    $slot = automation_schedule_slot($rule['trigger']);
    if ($slot === null || ($rule['last_slot'] ?? '') === $slot) {
        return;
    }
    $pdo = db();
    $st = $pdo->prepare('UPDATE automation_rules SET last_slot = ? WHERE id = ? AND (last_slot IS NULL OR last_slot <> ?)');
    $st->execute([$slot, (int)$rule['id'], $slot]);
    if ($st->rowCount() === 0) {
        return; // ein anderer Aufruf war schneller
    }
    $jql = trim((string)($rule['trigger']['jql'] ?? ''));
    try {
        $ids = automation_jql_ids($jql, (int)$rule['project_id'], $rule['created_by'] !== null ? (int)$rule['created_by'] : null);
    } catch (InvalidArgumentException $e) {
        automation_record($rule, null, $e->getMessage()); // z. B. eine Spalte, die jetzt anders heißt
        return;
    }
    foreach (array_slice($ids, 0, 200) as $ticketId) {
        automation_try($rule, $ticketId, null);
    }
}

/** Alle Projekte (für cron.php). */
function automation_run_all_scheduled(): int
{
    $ids = array_map('intval', db()->query('SELECT DISTINCT project_id FROM automation_rules WHERE enabled = 1')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($ids as $projectId) {
        db()->prepare('UPDATE automation_rules SET last_scheduled = NULL WHERE project_id = ?')->execute([$projectId]);
        automation_run_scheduled($projectId);
    }
    return count($ids);
}

/** Knopf-Regel oder Webhook: eine Regel gezielt für Karten ausführen. */
function automation_run_direct(array $rule, array $ticketIds, ?int $actorId): array
{
    $results = [];
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = true;
    try {
        foreach (array_slice($ticketIds, 0, 100) as $ticketId) {
            $results[] = automation_try($rule, (int)$ticketId, $actorId);
        }
    } finally {
        $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = false;
    }
    return $results;
}

/** Testlauf: zeigt, was die Regel mit dieser Karte täte – ändert nichts, sendet nichts. */
function automation_test(array $rule, int $ticketId, ?int $actorId): array
{
    $pdo = db();
    $ticket = automation_ticket($ticketId);
    if (!$ticket) {
        throw new InvalidArgumentException('Aufgabe nicht gefunden.');
    }
    if (!automation_conditions_met($rule['conditions'], $ticket, $actorId, (string)($rule['match_mode'] ?? 'all'))) {
        return ['ran' => false, 'steps' => ['Die Bedingungen der Regel passen nicht – sie würde nichts tun.']];
    }
    $done = [];
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = true;
    $GLOBALS['KANBAN_AUTOMATION_DRY'] = true;
    $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_HOOKS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_AI'] = [];
    $pdo->beginTransaction();
    try {
        $finished = automation_run_actions($rule['actions'], $ticketId, $ticket, $actorId, $rule, $done);
        if (!$finished) {
            $done[] = '(Regel endet hier)';
        }
    } catch (Throwable $e) {
        $done[] = 'Fehler: ' . ($e instanceof InvalidArgumentException ? $e->getMessage() : 'interner Fehler');
    } finally {
        $pdo->rollBack();
        $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = false;
        $GLOBALS['KANBAN_AUTOMATION_DRY'] = false;
        $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
        $GLOBALS['KANBAN_AUTOMATION_HOOKS'] = [];
        $GLOBALS['KANBAN_AUTOMATION_AI'] = [];
    }
    return ['ran' => true, 'steps' => $done ?: ['keine Änderung nötig']];
}

/** Regeln eines Projekts, JSON entpackt. */
function automation_rules(int $projectId, bool $onlyEnabled = false): array
{
    $GLOBALS['KANBAN_AUTOMATION_RULES'] ??= []; // api.php leert ihn nach jeder Änderung an den Regeln
    $cache = &$GLOBALS['KANBAN_AUTOMATION_RULES'];
    $cacheKey = $projectId . ($onlyEnabled ? 'e' : 'a');
    if (isset($cache[$cacheKey]) && $onlyEnabled) {
        return $cache[$cacheKey];
    }
    $st = db()->prepare('SELECT * FROM automation_rules WHERE project_id = ?' . ($onlyEnabled ? ' AND enabled = 1' : '') . ' ORDER BY position, id');
    $st->execute([$projectId]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $row['trigger'] = json_decode((string)$row['trigger_json'], true) ?: ['type' => ''];
        $row['conditions'] = json_decode((string)$row['conditions_json'], true) ?: [];
        $row['actions'] = json_decode((string)$row['actions_json'], true) ?: [];
        $out[] = $row;
    }
    return $cache[$cacheKey] = $out;
}

function automation_try(array $rule, int $ticketId, ?int $actorId): string
{
    $pdo = db();
    $ticket = automation_ticket($ticketId);
    if (!$ticket) {
        return 'Aufgabe nicht gefunden';
    }
    // Auslöser mit Ziel: „in Spalte X verschoben“
    if ($rule['trigger']['type'] === 'moved' && !empty($rule['trigger']['column'])
        && (int)$rule['trigger']['column'] !== (int)$ticket['bucket_id']) {
        return 'andere Spalte';
    }
    if ($rule['trigger']['type'] === 'checklist_complete') {
        $st = $pdo->prepare('SELECT COUNT(*), COALESCE(SUM(done), 0) FROM checklist_items WHERE ticket_id = ?');
        $st->execute([$ticketId]);
        [$total, $done] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
        if ($total === 0 || $done < $total) {
            return 'Checkliste nicht fertig';
        }
    }
    $done = [];
    $error = null;
    $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_HOOKS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_AI'] = [];
    $pdo->beginTransaction();
    try {
        if (!automation_conditions_met($rule['conditions'], $ticket, $actorId, (string)($rule['match_mode'] ?? 'all'))) {
            $pdo->rollBack();
            return 'Bedingungen passen nicht';
        }
        automation_run_actions($rule['actions'], $ticketId, $ticket, $actorId, $rule, $done);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'interner Fehler';
        $done = [];
        $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
        $GLOBALS['KANBAN_AUTOMATION_HOOKS'] = [];
        $GLOBALS['KANBAN_AUTOMATION_AI'] = [];
    }
    // Nach dem Commit: erst protokollieren, Webhooks und E-Mails erst nach der Antwort verschicken.
    // Grund: Während eines langsamen Versands können andere Anfragen schreiben; danach dürfte diese
    // Verbindung (veralteter Lesestand) nicht mehr schreiben.
    $hooks = $GLOBALS['KANBAN_AUTOMATION_HOOKS'] ?? [];
    $mails = $GLOBALS['KANBAN_AUTOMATION_MAILS'] ?? [];
    $aiJobs = $GLOBALS['KANBAN_AUTOMATION_AI'] ?? [];
    $GLOBALS['KANBAN_AUTOMATION_HOOKS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    $GLOBALS['KANBAN_AUTOMATION_AI'] = [];
    if ($error === null && $hooks) {
        $done[] = count($hooks) === 1 ? 'Webhook wird gesendet' : count($hooks) . ' Webhooks werden gesendet';
    }
    if ($error === null && $aiJobs) {
        $done[] = count($aiJobs) === 1 ? 'KI-Kommentar wird geschrieben' : count($aiJobs) . ' KI-Kommentare werden geschrieben';
    }
    automation_record($rule, $ticketId, $error, implode('; ', $done));
    if ($error === null && ($hooks || $mails || $aiJobs)) {
        if (!isset($GLOBALS['KANBAN_AUTOMATION_DEFERRED'])) {
            $GLOBALS['KANBAN_AUTOMATION_DEFERRED'] = [];
            register_shutdown_function('automation_send_deferred');
        }
        $GLOBALS['KANBAN_AUTOMATION_DEFERRED'][] = ['rule' => $rule, 'ticket_id' => $ticketId, 'hooks' => $hooks, 'mails' => $mails, 'ai' => $aiJobs];
    }
    return $error !== null ? 'Fehler: ' . $error : ($done ? implode('; ', $done) : 'keine Änderung nötig');
}

/** Ergebnis eines Laufs festhalten: an der Regel, unter „Letzte Ausführungen“ und im Verlauf der Aufgabe. */
function automation_record(array $rule, ?int $ticketId, ?string $error, string $done = ''): void
{
    $pdo = db();
    try {
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('UPDATE automation_rules SET run_count = run_count + ?, last_run_at = ?, last_error = ? WHERE id = ?')
            ->execute([$error === null ? 1 : 0, $now, $error, (int)$rule['id']]);
        $pdo->prepare('INSERT INTO automation_log (rule_id, project_id, ticket_id, ok, message, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$rule['id'], (int)$rule['project_id'], $ticketId, $error === null ? 1 : 0, $error ?? ($done ?: 'keine Änderung nötig'), $now]);
        $pdo->prepare('DELETE FROM automation_log WHERE project_id = ? AND id NOT IN (SELECT id FROM automation_log WHERE project_id = ? ORDER BY id DESC LIMIT 300)')
            ->execute([(int)$rule['project_id'], (int)$rule['project_id']]);
        if ($done !== '') {
            ticket_event_log($ticketId, null, 'automation', null, (string)$rule['name'], $done);
        }
    } catch (Throwable $e) {
        error_log('Kanban-Automatik ' . (int)$rule['id'] . ': ' . $e->getMessage());
    }
}

/**
 * Aktionen der Reihe nach, mit Wenn/Sonst-Blöcken (wie Jira: erster passender Zweig, sonst „Sonst“)
 * und „Weiter nur wenn“ (passt die Bedingung nicht, endet die Regel hier).
 * Gibt false zurück, wenn die Regel nicht weiterlaufen soll.
 */
function automation_run_actions(array $actions, int $ticketId, array &$ticket, ?int $actorId, array $rule, array &$done): bool
{
    foreach ($actions as $action) {
        $type = (string)($action['type'] ?? '');
        if ($type === 'condition') {
            if (!automation_conditions_met($action['conditions'] ?? [], $ticket, $actorId, (string)($action['match'] ?? 'all'))) {
                if (!empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
                    $done[] = '„Weiter nur wenn“ passt nicht';
                }
                return false;
            }
            continue;
        }
        if ($type === 'related') {
            $label = automation_ticket_key($ticket);
            foreach (automation_related_ids($ticket, (string)($action['relation'] ?? 'children')) as $relId) {
                $rel = automation_ticket($relId);
                if (!$rel || $rel['archived_at'] !== null) {
                    continue;
                }
                $sub = [];
                automation_run_actions($action['actions'] ?? [], $relId, $rel, $actorId, $rule, $sub);
                foreach ($sub as $text) {
                    $done[] = automation_ticket_key($rel) . ': ' . $text;
                }
            }
            $ticket = automation_ticket($ticketId) ?? $ticket;
            continue;
        }
        if ($type === 'if') {
            $branchActions = $action['else'] ?? [];
            $branchName = 'Sonst';
            foreach ($action['branches'] ?? [] as $i => $branch) {
                if (automation_conditions_met($branch['conditions'] ?? [], $ticket, $actorId, (string)($branch['match'] ?? 'all'))) {
                    $branchActions = $branch['actions'] ?? [];
                    $branchName = $i === 0 ? 'Wenn' : 'Sonst wenn ' . $i;
                    break;
                }
            }
            if (!empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
                $done[] = '→ Zweig „' . $branchName . '“';
            }
            if (!automation_run_actions($branchActions, $ticketId, $ticket, $actorId, $rule, $done)) {
                return false;
            }
            continue;
        }
        $text = automation_apply($action, $ticket, $actorId, $rule);
        if ($text !== null) {
            $done[] = $text;
        }
        $ticket = automation_ticket($ticketId) ?? $ticket;
        if ($ticket['archived_at'] !== null) {
            return false;
        }
    }
    return true;
}

function automation_ticket_key(array $t): string
{
    return ($t['short_code'] ?? '') !== '' ? $t['short_code'] . '-' . $t['ticket_number'] : '#' . $t['id'];
}

/** IDs verbundener Aufgaben (ohne archivierte), höchstens 50. */
function automation_related_ids(array $t, string $relation): array
{
    $id = (int)$t['id'];
    $sql = match ($relation) {
        'children' => 'SELECT id FROM tickets WHERE epic_id = ? AND archived_at IS NULL',
        'epic' => 'SELECT epic_id FROM tickets WHERE id = ? AND epic_id IS NOT NULL',
        'siblings' => 'SELECT s.id FROM tickets s JOIN tickets me ON me.epic_id = s.epic_id WHERE me.id = ? AND s.id <> me.id AND s.archived_at IS NULL',
        'depends_on' => 'SELECT depends_on_id FROM ticket_dependencies WHERE ticket_id = ?',
        'blocks' => 'SELECT ticket_id FROM ticket_dependencies WHERE depends_on_id = ?',
        default => null,
    };
    if ($sql === null) {
        return [];
    }
    $st = db()->prepare($sql . ' LIMIT 50');
    $st->execute([$id]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    // nur Projekte, die die Regel sehen darf: gleiches Projekt
    $out = [];
    foreach ($ids as $rid) {
        $r = automation_ticket($rid);
        if ($r && (int)$r['project_id'] === (int)$t['project_id']) {
            $out[] = $rid;
        }
    }
    return $out;
}

function automation_ticket(int $id): ?array
{
    $st = db()->prepare('SELECT t.*, b.name AS bucket_name, u.display_name AS assignee_name, p.short_code
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id LEFT JOIN users u ON u.id = t.assignee_id JOIN projects p ON p.id = t.project_id
        WHERE t.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function automation_ticket_label_ids(int $ticketId): array
{
    $st = db()->prepare('SELECT label_id FROM ticket_labels WHERE ticket_id = ?');
    $st->execute([$ticketId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function automation_conditions_met(array $conditions, array $ticket, ?int $actorId = null, string $match = 'all'): bool
{
    if (!$conditions) {
        return true;
    }
    $any = $match === 'any';
    foreach ($conditions as $c) {
        $value = (string)($c['value'] ?? '');
        $is = match ((string)($c['field'] ?? '')) {
            'due' => match ($value) {
                'set' => (string)($ticket['due_date'] ?? '') !== '',
                'overdue' => (string)($ticket['due_date'] ?? '') !== '' && $ticket['due_date'] < date('Y-m-d'),
                'today' => (string)($ticket['due_date'] ?? '') === date('Y-m-d'),
                default => false,
            },
            'checklist' => automation_checklist_state((int)$ticket['id']) === $value,
            'actor' => $value === 'automation' ? $actorId === null : (string)($actorId ?? '') === $value,
            'jql' => automation_jql_matches($value, $ticket, $actorId),
            'children' => automation_children_state((int)$ticket['id']) === $value,
            'stale' => (string)$ticket['updated_at'] < date('Y-m-d H:i:s', time() - max(1, (int)$value) * 86400),
            'column' => (string)$ticket['bucket_id'] === $value,
            'priority' => (string)$ticket['priority'] === $value,
            'assignee' => $value === 'none' ? $ticket['assignee_id'] === null : (string)($ticket['assignee_id'] ?? '') === $value,
            'label' => in_array((int)$value, automation_ticket_label_ids((int)$ticket['id']), true),
            'type' => $value === 'epic' ? (int)$ticket['is_epic'] === 1 : ((int)$ticket['is_epic'] === 0 && (string)$ticket['issue_type'] === $value),
            'title' => $value !== '' && mb_stripos((string)$ticket['title'], $value) !== false,
            default => true,
        };
        $ok = (($c['op'] ?? 'is') === 'not') ? !$is : $is;
        if ($any && $ok) {
            return true;
        }
        if (!$any && !$ok) {
            return false;
        }
    }
    return !$any;
}

/** Aufgaben eines Epics: 'none', 'all_done' oder 'open'. */
function automation_children_state(int $ticketId): string
{
    $st = db()->prepare('SELECT COUNT(*), COALESCE(SUM(b.is_done), 0) FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.epic_id = ? AND t.archived_at IS NULL');
    $st->execute([$ticketId]);
    [$total, $done] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
    return $total === 0 ? 'none' : ($done >= $total ? 'all_done' : 'open');
}

/** Treffer einer JQL in einem Projekt (für Zeitpläne und Webhooks). */
function automation_jql_ids(string $jql, int $projectId, ?int $userId): array
{
    if (!function_exists('jql_parse')) {
        require_once __DIR__ . '/jql.php';
    }
    $previous = $GLOBALS['KANBAN_PROJECT'] ?? null;
    $GLOBALS['KANBAN_PROJECT'] = $projectId;
    try {
        return jql_matching_ids($jql, (int)($userId ?? 0));
    } finally {
        if ($previous === null) {
            unset($GLOBALS['KANBAN_PROJECT']);
        } else {
            $GLOBALS['KANBAN_PROJECT'] = $previous;
        }
    }
}

/** 'none' (keine Punkte), 'complete' (alle abgehakt) oder 'open' (offene Punkte). */
function automation_checklist_state(int $ticketId): string
{
    $st = db()->prepare('SELECT COUNT(*), COALESCE(SUM(done), 0) FROM checklist_items WHERE ticket_id = ?');
    $st->execute([$ticketId]);
    [$total, $done] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
    return $total === 0 ? 'none' : ($done >= $total ? 'complete' : 'open');
}

function automation_jql_matches(string $jql, array $ticket, ?int $actorId): bool
{
    if (!function_exists('jql_parse')) {
        require_once __DIR__ . '/jql.php';
    }
    $previous = $GLOBALS['KANBAN_PROJECT'] ?? null;
    $GLOBALS['KANBAN_PROJECT'] = (int)$ticket['project_id'];
    try {
        return in_array((int)$ticket['id'], jql_matching_ids($jql, (int)($actorId ?? 0)), true);
    } finally {
        if ($previous === null) {
            unset($GLOBALS['KANBAN_PROJECT']);
        } else {
            $GLOBALS['KANBAN_PROJECT'] = $previous;
        }
    }
}

function automation_text(string $text, array $ticket, ?int $actorId, bool $slack = false): string
{
    $actor = $actorId ? get_user_by_id($actorId) : null;
    $key = ($ticket['short_code'] ?? '') !== '' ? $ticket['short_code'] . '-' . $ticket['ticket_number'] : '#' . $ticket['id'];
    $values = [
        '{key}' => $key,
        '{title}' => (string)$ticket['title'],
        '{column}' => (string)$ticket['bucket_name'],
        '{assignee}' => (string)($ticket['assignee_name'] ?? 'niemand'),
        '{actor}' => $actor ? (string)$actor['display_name'] : 'Automatik',
        '{due}' => $ticket['due_date'] ? fmt_date((string)$ticket['due_date']) : '–',
        '{description}' => (string)($ticket['description'] ?? ''),
        '{requester}' => $ticket['requester_name'] !== '' ? (string)$ticket['requester_name'] : '–',
    ];
    if ($slack) {
        // <!channel> und <Adresse|Text> sind für Slack Befehle; aus einer Aufgabe kommen sie nur als Text an
        $values = array_map(static fn (string $value): string => strtr($value, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;']), $values);
    }
    return strtr($text, $values);
}

/** Eine Aktion ausführen; gibt eine kurze Beschreibung zurück oder null, wenn nichts zu tun war. */
function automation_apply(array $a, array $t, ?int $actorId, array $rule): ?string
{
    $pdo = db();
    $id = (int)$t['id'];
    $projectId = (int)$t['project_id'];
    $now = date('Y-m-d H:i:s');
    $touch = $pdo->prepare('UPDATE tickets SET updated_at = ? WHERE id = ?');
    switch ((string)($a['type'] ?? '')) {
        case 'move':
            $st = $pdo->prepare('SELECT id, name FROM buckets WHERE id = ? AND project_id = ?');
            $st->execute([(int)($a['column'] ?? 0), $projectId]);
            $bucket = $st->fetch();
            if (!$bucket) {
                throw new InvalidArgumentException('Zielspalte gibt es nicht mehr.');
            }
            if ((int)$bucket['id'] === (int)$t['bucket_id']) {
                return null;
            }
            $st = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM tickets WHERE bucket_id = ?');
            $st->execute([(int)$bucket['id']]);
            $pdo->prepare('UPDATE tickets SET bucket_id = ?, position = ?, updated_at = ? WHERE id = ?')->execute([(int)$bucket['id'], (int)$st->fetchColumn(), $now, $id]);
            ticket_event_log($id, null, 'update', 'bucket', (string)$t['bucket_name'], (string)$bucket['name']);
            return 'verschoben nach „' . $bucket['name'] . '“';

        case 'assign':
            $who = (string)($a['who'] ?? '');
            $target = match ($who) {
                'none' => null,
                'creator' => $t['created_by'] !== null ? (int)$t['created_by'] : null,
                'actor' => $actorId,
                default => (int)$who,
            };
            if ($target !== null && !in_array($target, array_map(static fn($u) => (int)$u['id'], project_users($projectId)), true)) {
                throw new InvalidArgumentException('Bearbeiter ist nicht Mitglied des Projekts.');
            }
            if ($target === ($t['assignee_id'] !== null ? (int)$t['assignee_id'] : null)) {
                return null;
            }
            $pdo->prepare('UPDATE tickets SET assignee_id = ?, updated_at = ? WHERE id = ?')->execute([$target, $now, $id]);
            $newUser = $target ? get_user_by_id($target) : null;
            ticket_event_log($id, null, 'update', 'assignee', (string)($t['assignee_name'] ?? ''), $newUser ? (string)$newUser['display_name'] : '');
            if ($target) {
                add_watcher($id, $target);
                notification_add($target, $id, null, 'assigned', 'Automatik „' . $rule['name'] . '“ hat dir „' . $t['title'] . '“ zugewiesen.');
            }
            return 'Bearbeiter: ' . ($newUser ? $newUser['display_name'] : 'niemand');

        case 'priority':
            $value = (string)($a['value'] ?? '');
            if (!isset(priorities()[$value])) {
                throw new InvalidArgumentException('Unbekannte Priorität.');
            }
            if ($value === (string)$t['priority']) {
                return null;
            }
            $pdo->prepare('UPDATE tickets SET priority = ?, updated_at = ? WHERE id = ?')->execute([$value, $now, $id]);
            ticket_event_log($id, null, 'update', 'priority', (string)(priorities()[$t['priority']] ?? $t['priority']), (string)priorities()[$value]);
            return 'Priorität: ' . priorities()[$value];

        case 'add_label':
        case 'remove_label':
            $st = $pdo->prepare('SELECT id, name FROM labels WHERE id = ? AND project_id = ?');
            $st->execute([(int)($a['label'] ?? 0), $projectId]);
            $label = $st->fetch();
            if (!$label) {
                throw new InvalidArgumentException('Label gibt es nicht mehr.');
            }
            $st = $a['type'] === 'add_label'
                ? $pdo->prepare('INSERT OR IGNORE INTO ticket_labels (ticket_id, label_id) VALUES (?, ?)')
                : $pdo->prepare('DELETE FROM ticket_labels WHERE ticket_id = ? AND label_id = ?');
            $st->execute([$id, (int)$label['id']]);
            if ($st->rowCount() === 0) {
                return null;
            }
            $touch->execute([$now, $id]);
            $st = $pdo->prepare('SELECT l.name FROM ticket_labels tl JOIN labels l ON l.id = tl.label_id WHERE tl.ticket_id = ? ORDER BY l.name COLLATE DE');
            $st->execute([$id]);
            ticket_event_log($id, null, 'update', 'labels', null, implode(', ', $st->fetchAll(PDO::FETCH_COLUMN)));
            return ($a['type'] === 'add_label' ? 'Label + ' : 'Label − ') . $label['name'];

        case 'due':
            $days = max(0, min(365, (int)($a['days'] ?? 0)));
            $due = date('Y-m-d', strtotime("+$days days"));
            if ($due === (string)$t['due_date']) {
                return null;
            }
            if (!empty($t['start_date']) && $t['start_date'] > $due) {
                throw new InvalidArgumentException('Frist läge vor dem Startdatum.');
            }
            $pdo->prepare('UPDATE tickets SET due_date = ?, updated_at = ? WHERE id = ?')->execute([$due, $now, $id]);
            ticket_event_log($id, null, 'update', 'due_date', (string)($t['due_date'] ?? ''), $due);
            return 'Frist: ' . fmt_date($due);

        case 'comment':
            $text = trim(automation_text((string)($a['text'] ?? ''), $t, $actorId));
            if ($text === '') {
                return null;
            }
            $pdo->prepare('INSERT INTO comments (ticket_id, user_id, text, created_at, automated) VALUES (?, NULL, ?, ?, 1)')->execute([$id, mb_substr($text, 0, 5000), $now]);
            $touch->execute([$now, $id]);
            return 'Kommentar geschrieben';

        case 'checklist':
            $items = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)($a['items'] ?? '')) ?: [])));
            if (!$items) {
                return null;
            }
            $st = $pdo->prepare('SELECT text FROM checklist_items WHERE ticket_id = ?');
            $st->execute([$id]);
            $existing = array_map('mb_strtolower', $st->fetchAll(PDO::FETCH_COLUMN));
            $st = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM checklist_items WHERE ticket_id = ?');
            $st->execute([$id]);
            $pos = (int)$st->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO checklist_items (ticket_id, text, done, position, created_at) VALUES (?, ?, 0, ?, ?)');
            $added = 0;
            foreach (array_slice($items, 0, 30) as $item) {
                if (in_array(mb_strtolower($item), $existing, true)) {
                    continue;
                }
                $pos += 10;
                $ins->execute([$id, mb_substr($item, 0, 300), $pos, $now]);
                $added++;
            }
            if ($added === 0) {
                return null;
            }
            $touch->execute([$now, $id]);
            return $added . ' Checklistenpunkt' . ($added === 1 ? '' : 'e');

        case 'notify':
            $who = (string)($a['who'] ?? 'assignee');
            $targets = match ($who) {
                'assignee' => $t['assignee_id'] !== null ? [(int)$t['assignee_id']] : [],
                'creator' => $t['created_by'] !== null ? [(int)$t['created_by']] : [],
                'watchers' => array_map(static fn($u) => (int)$u['id'], ticket_watchers($id)),
                default => [(int)$who],
            };
            $members = array_map(static fn($u) => (int)$u['id'], project_users($projectId));
            $text = trim(automation_text((string)($a['text'] ?? ''), $t, $actorId));
            if ($text === '') {
                $text = 'Automatik „' . $rule['name'] . '“: {key} {title}';
                $text = automation_text($text, $t, $actorId);
            }
            $sent = 0;
            foreach (array_unique($targets) as $target) {
                if ($target > 0 && in_array($target, $members, true)) {
                    notification_add($target, $id, null, 'automation', $text);
                    $sent++;
                }
            }
            return $sent ? 'benachrichtigt (' . $sent . ')' : null;

        case 'email':
            if (!function_exists('notify_mail')) {
                require_once __DIR__ . '/notify.php';
            }
            $who = (string)($a['who'] ?? 'assignee');
            $addresses = [];
            $userIds = match ($who) {
                'assignee' => $t['assignee_id'] !== null ? [(int)$t['assignee_id']] : [],
                'creator' => $t['created_by'] !== null ? [(int)$t['created_by']] : [],
                'watchers' => array_map(static fn($u) => (int)$u['id'], ticket_watchers($id)),
                'address' => [],
                default => [(int)$who],
            };
            $members = array_map(static fn($u) => (int)$u['id'], project_users($projectId));
            foreach (array_unique($userIds) as $uid) {
                $u = in_array($uid, $members, true) ? get_user_by_id($uid) : null;
                if ($u && (int)$u['is_active'] === 1 && filter_var((string)$u['email'], FILTER_VALIDATE_EMAIL)) {
                    $addresses[] = (string)$u['email'];
                }
            }
            if ($who === 'address') {
                foreach (preg_split('/[\s,;]+/', (string)($a['to'] ?? '')) ?: [] as $addr) {
                    if (filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                        $addresses[] = $addr;
                    }
                }
            }
            $addresses = array_slice(array_values(array_unique(array_map('strtolower', $addresses))), 0, 20);
            if (!$addresses) {
                return null;
            }
            // Bremse: höchstens 100 E-Mails je Regel und Tag
            $day = date('Y-m-d');
            $pdo->prepare('INSERT OR IGNORE INTO automation_mail_count (rule_id, day, sent) VALUES (?, ?, 0)')->execute([(int)$rule['id'], $day]);
            $st = $pdo->prepare('SELECT sent FROM automation_mail_count WHERE rule_id = ? AND day = ?');
            $st->execute([(int)$rule['id'], $day]);
            if ((int)$st->fetchColumn() + count($addresses) > 100) {
                throw new InvalidArgumentException('Tagesgrenze von 100 E-Mails für diese Regel erreicht.');
            }
            $pdo->prepare('UPDATE automation_mail_count SET sent = sent + ? WHERE rule_id = ? AND day = ?')->execute([count($addresses), (int)$rule['id'], $day]);
            $subject = trim(automation_text((string)($a['subject'] ?? ''), $t, $actorId));
            if ($subject === '') {
                $subject = automation_text('[{key}] {title}', $t, $actorId);
            }
            $body = trim(automation_text((string)($a['text'] ?? ''), $t, $actorId));
            if ($body === '') {
                $body = automation_text('{key}: {title}' . "\n" . 'Spalte: {column} · Bearbeiter: {assignee} · Frist: {due}', $t, $actorId);
            }
            $body .= "\n\n" . ticket_url($id, $projectId, true) . "\n\n— Automatik „" . $rule['name'] . '“';
            foreach ($addresses as $addr) {
                $GLOBALS['KANBAN_AUTOMATION_MAILS'][] = ['to' => $addr, 'subject' => mb_substr(preg_replace('/[\r\n]+/', ' ', $subject) ?? '', 0, 200), 'body' => $body];
            }
            return 'E-Mail an ' . count($addresses);

        case 'create':
            $targetProject = (int)($a['project'] ?? 0) ?: $projectId;
            $st = $pdo->prepare('SELECT id, name FROM buckets WHERE project_id = ? ORDER BY position, id');
            $st->execute([$targetProject]);
            $buckets = $st->fetchAll();
            if (!$buckets) {
                throw new InvalidArgumentException('Zielprojekt hat keine Spalten.');
            }
            $bucketId = (int)$buckets[0]['id'];
            foreach ($buckets as $b) {
                if ((int)$b['id'] === (int)($a['column'] ?? 0)) {
                    $bucketId = (int)$b['id'];
                }
            }
            $title = trim(automation_text((string)($a['title'] ?? ''), $t, $actorId));
            if ($title === '') {
                throw new InvalidArgumentException('Titel für die neue Aufgabe fehlt.');
            }
            $who = (string)($a['who'] ?? 'none');
            $assignee = match ($who) {
                'none' => null,
                'actor' => $actorId,
                'assignee' => $t['assignee_id'] !== null ? (int)$t['assignee_id'] : null,
                'creator' => $t['created_by'] !== null ? (int)$t['created_by'] : null,
                default => (int)$who,
            };
            if ($assignee !== null && !in_array($assignee, array_map(static fn($u) => (int)$u['id'], project_users($targetProject)), true)) {
                $assignee = null;
            }
            $link = (string)($a['link'] ?? 'none');
            $epicId = $link === 'child' && (int)$t['is_epic'] === 1 && $targetProject === $projectId ? $id : null;
            $creator = $actorId ?? ($rule['created_by'] !== null ? (int)$rule['created_by'] : null);
            $newId = ticket_insert($targetProject, $bucketId, [
                'title' => mb_substr($title, 0, 200),
                'description' => mb_substr(trim(automation_text((string)($a['text'] ?? ''), $t, $actorId)), 0, 10000),
                'assignee_id' => $assignee, 'created_by' => $creator, 'epic_id' => $epicId,
            ]);
            ticket_event_log($newId, null, 'created');
            ticket_event_log($newId, null, 'automation', null, (string)$rule['name'], 'angelegt von ' . automation_ticket_key($t));
            if ($link === 'depends_on' || $link === 'blocks') {
                [$waiting, $on] = $link === 'depends_on' ? [$id, $newId] : [$newId, $id];
                $pdo->prepare('INSERT OR IGNORE INTO ticket_dependencies (ticket_id, depends_on_id, created_at) VALUES (?, ?, ?)')->execute([$waiting, $on, $now]);
            }
            if ($assignee !== null && empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
                add_watcher($newId, $assignee);
                notification_add($assignee, $newId, null, 'assigned', 'Automatik „' . $rule['name'] . '“ hat dir „' . $title . '“ zugewiesen.');
            }
            return 'Aufgabe ' . ticket_key($newId, $targetProject) . ' angelegt';

        case 'webhook':
            $url = (string)($a['url'] ?? '');
            if (!automation_url_allowed($url)) {
                throw new InvalidArgumentException('Webhook-Adresse ist nicht erlaubt.');
            }
            if (!function_exists('notify_app_url')) {
                require_once __DIR__ . '/notify.php';
            }
            $GLOBALS['KANBAN_AUTOMATION_HOOKS'][] = ['url' => $url, 'payload' => [
                'rule' => (string)$rule['name'],
                'event' => (string)($rule['trigger']['type'] ?? ''),
                'actor' => $actorId ? (string)(get_user_by_id($actorId)['display_name'] ?? '') : null,
                'ticket' => [
                    'key' => automation_ticket_key($t),
                    'title' => (string)$t['title'],
                    'column' => (string)$t['bucket_name'],
                    'priority' => (string)$t['priority'],
                    'assignee' => $t['assignee_name'],
                    'due_date' => $t['due_date'] ?: null,
                    'url' => ticket_url($id, $projectId, true),
                ],
                'sent_at' => date(DATE_ATOM),
            ]];
            return !empty($GLOBALS['KANBAN_AUTOMATION_DRY']) ? 'Webhook an ' . (string)parse_url($url, PHP_URL_HOST) . ' (wird im Test nicht gesendet)' : null;

        case 'chat':
            $url = (string)($a['url'] ?? '');
            automation_chat_check($url);
            $slack = str_ends_with(strtolower((string)parse_url($url, PHP_URL_HOST)), 'slack.com');
            $text = trim(automation_text((string)($a['text'] ?? ''), $t, $actorId, $slack));
            if ($text === '') {
                throw new InvalidArgumentException('Nachricht fehlt.');
            }
            $link = ticket_url($id, $projectId, true);
            $GLOBALS['KANBAN_AUTOMATION_HOOKS'][] = ['url' => $url, 'payload' => automation_chat_payload($url, $text, $link)];
            return !empty($GLOBALS['KANBAN_AUTOMATION_DRY']) ? 'Teams/Slack-Nachricht an ' . (string)parse_url($url, PHP_URL_HOST) . ' (wird im Test nicht gesendet)' : null;

        case 'ai':
            $prompt = trim(automation_text((string)($a['prompt'] ?? ''), $t, $actorId));
            if ($prompt === '') {
                throw new InvalidArgumentException('KI-Anweisung fehlt.');
            }
            if (!empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
                return 'KI-Kommentar (wird im Test nicht erzeugt)';
            }
            // Kostenbremse: höchstens 50 KI-Aufrufe je Regel und Tag, weitere werden übersprungen
            $day = date('Y-m-d');
            $pdo->prepare('INSERT OR IGNORE INTO automation_mail_count (rule_id, day, sent) VALUES (?, ?, 0)')->execute([(int)$rule['id'], $day]);
            $st = $pdo->prepare('UPDATE automation_mail_count SET ai = ai + 1 WHERE rule_id = ? AND day = ? AND ai < 50');
            $st->execute([(int)$rule['id'], $day]);
            if ($st->rowCount() === 0) {
                return 'KI übersprungen (Tagesgrenze von 50 je Regel)';
            }
            $GLOBALS['KANBAN_AUTOMATION_AI'][] = ['ticket_id' => $id, 'prompt' => mb_substr($prompt, 0, 4000)];
            return null;

        case 'watch':
            $target = (int)($a['user'] ?? 0);
            if (!in_array($target, array_map(static fn($u) => (int)$u['id'], project_users($projectId)), true)) {
                throw new InvalidArgumentException('Beobachter ist nicht Mitglied des Projekts.');
            }
            if (is_watching($id, $target)) {
                return null;
            }
            add_watcher($id, $target);
            return 'Beobachter hinzugefügt';

        case 'archive':
            $pdo->prepare('UPDATE tickets SET archived_at = ?, archived_by = NULL, updated_at = ? WHERE id = ? AND archived_at IS NULL')->execute([$now, $now, $id]);
            ticket_event_log($id, null, 'archived');
            return 'archiviert';
    }
    throw new InvalidArgumentException('Unbekannte Aktion.');
}

/** Eingaben aus dem Regel-Editor prüfen und säubern (rekursiv für Wenn/Sonst-Blöcke). */
function automation_validate(int $projectId, array $in): array
{
    $name = trim((string)($in['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 80) {
        throw new InvalidArgumentException('Bitte einen Namen (bis 80 Zeichen) angeben.');
    }
    $ctx = [
        'project' => $projectId,
        'buckets' => array_map('intval', db()->query('SELECT id FROM buckets WHERE project_id = ' . $projectId)->fetchAll(PDO::FETCH_COLUMN)),
        'labels' => array_map('intval', db()->query('SELECT id FROM labels WHERE project_id = ' . $projectId)->fetchAll(PDO::FETCH_COLUMN)),
        'users' => array_map(static fn($u) => (int)$u['id'], project_users($projectId)),
        'count' => 0,
    ];

    $tr = is_array($in['trigger'] ?? null) ? $in['trigger'] : [];
    $type = (string)($tr['type'] ?? '');
    if (!isset(automation_triggers()[$type])) {
        throw new InvalidArgumentException('Bitte einen Auslöser wählen.');
    }
    $trigger = ['type' => $type];
    if ($type === 'moved' && !empty($tr['column'])) {
        if (!in_array((int)$tr['column'], $ctx['buckets'], true)) {
            throw new InvalidArgumentException('Unbekannte Spalte im Auslöser.');
        }
        $trigger['column'] = (int)$tr['column'];
    }
    if ($type === 'due_soon') {
        $trigger['days'] = max(0, min(60, (int)($tr['days'] ?? 1)));
    }
    if ($type === 'schedule') {
        $every = (string)($tr['every'] ?? 'daily');
        $trigger['every'] = in_array($every, ['hourly', 'daily', 'weekly'], true) ? $every : 'daily';
        $time = (string)($tr['time'] ?? '08:00');
        $trigger['time'] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) ? $time : '08:00';
        $trigger['weekday'] = max(1, min(7, (int)($tr['weekday'] ?? 1)));
        $trigger['jql'] = trim((string)($tr['jql'] ?? ''));
        if ($trigger['jql'] === '' || !automation_jql_valid($trigger['jql'], $projectId)) {
            throw new InvalidArgumentException('Der Zeitplan braucht eine gültige JQL, z. B. status != "Done".');
        }
    }
    if ($type === 'incoming') {
        $old = (string)($in['old_token'] ?? '');
        $trigger['token'] = preg_match('/^[a-f0-9]{40}$/', $old) ? $old : bin2hex(random_bytes(20));
    }

    $conditions = automation_validate_conditions($in['conditions'] ?? [], $ctx);
    $actions = automation_validate_actions($in['actions'] ?? [], $ctx, 0);
    if (!$actions) {
        throw new InvalidArgumentException('Bitte mindestens eine Aktion angeben.');
    }
    return ['name' => $name, 'match' => ($in['match'] ?? 'all') === 'any' ? 'any' : 'all', 'trigger' => $trigger, 'conditions' => $conditions, 'actions' => $actions];
}

function automation_validate_conditions(mixed $list, array $ctx): array
{
    $out = [];
    foreach (array_slice(is_array($list) ? $list : [], 0, 10) as $c) {
        $field = (string)($c['field'] ?? '');
        $value = trim((string)($c['value'] ?? ''));
        $ok = match ($field) {
            'column' => in_array((int)$value, $ctx['buckets'], true),
            'priority' => isset(priorities()[$value]),
            'assignee' => $value === 'none' || in_array((int)$value, $ctx['users'], true),
            'label' => in_array((int)$value, $ctx['labels'], true),
            'type' => in_array($value, ['task', 'story', 'epic'], true),
            'title' => $value !== '' && mb_strlen($value) <= 80,
            'due' => in_array($value, ['set', 'overdue', 'today'], true),
            'checklist' => in_array($value, ['none', 'open', 'complete'], true),
            'actor' => $value === 'automation' || in_array((int)$value, $ctx['users'], true),
            'jql' => automation_jql_valid($value, $ctx['project']),
            'children' => in_array($value, ['none', 'all_done', 'open'], true),
            'stale' => ctype_digit($value) && (int)$value >= 1 && (int)$value <= 365,
            default => false,
        };
        if (!$ok) {
            throw new InvalidArgumentException($field === 'jql' ? 'Die JQL-Bedingung ist ungültig.' : 'Eine Bedingung ist unvollständig.');
        }
        $out[] = ['field' => $field, 'op' => ($c['op'] ?? 'is') === 'not' ? 'not' : 'is', 'value' => $value];
    }
    return $out;
}

function automation_jql_valid(string $jql, int $projectId): bool
{
    if ($jql === '' || mb_strlen($jql) > 500) {
        return false;
    }
    if (!function_exists('jql_parse')) {
        require_once __DIR__ . '/jql.php';
    }
    try {
        jql_parse($jql, board_filter_context((int)(current_user()['id'] ?? 0)));
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function automation_validate_actions(mixed $list, array &$ctx, int $depth): array
{
    $out = [];
    foreach (array_slice(is_array($list) ? $list : [], 0, 15) as $a) {
        if (++$ctx['count'] > 60) {
            throw new InvalidArgumentException('Zu viele Schritte in einer Regel (höchstens 60).');
        }
        $t = (string)($a['type'] ?? '');
        $clean = ['type' => $t];
        $ok = true;
        switch ($t) {
            case 'if':
                if ($depth >= 2) {
                    throw new InvalidArgumentException('Wenn/Sonst-Blöcke höchstens zwei Ebenen tief.');
                }
                $branches = [];
                foreach (array_slice(is_array($a['branches'] ?? null) ? $a['branches'] : [], 0, 6) as $b) {
                    $conds = automation_validate_conditions($b['conditions'] ?? [], $ctx);
                    if (!$conds) {
                        throw new InvalidArgumentException('Jeder Wenn-Zweig braucht mindestens eine Bedingung.');
                    }
                    $branches[] = [
                        'match' => ($b['match'] ?? 'all') === 'any' ? 'any' : 'all',
                        'conditions' => $conds,
                        'actions' => automation_validate_actions($b['actions'] ?? [], $ctx, $depth + 1),
                    ];
                }
                if (!$branches) {
                    throw new InvalidArgumentException('Ein Wenn/Sonst-Block braucht mindestens einen Wenn-Zweig.');
                }
                $clean['branches'] = $branches;
                $clean['else'] = automation_validate_actions($a['else'] ?? [], $ctx, $depth + 1);
                break;
            case 'related':
                if ($depth >= 2) {
                    throw new InvalidArgumentException('Blöcke höchstens zwei Ebenen tief.');
                }
                $rel = (string)($a['relation'] ?? '');
                $ok = in_array($rel, ['children', 'epic', 'siblings', 'depends_on', 'blocks'], true);
                $clean['relation'] = $rel;
                $clean['actions'] = automation_validate_actions($a['actions'] ?? [], $ctx, $depth + 1);
                $ok = $ok && (bool)$clean['actions'];
                break;
            case 'create':
                $target = (int)($a['project'] ?? 0);
                if ($target !== 0 && $target !== $ctx['project']) {
                    if (!can_access_project(current_user(), $target)) {
                        throw new InvalidArgumentException('Auf das Zielprojekt hast du keinen Zugriff.');
                    }
                    $clean['project'] = $target;
                    $clean['column'] = 0;
                } else {
                    $clean['project'] = 0;
                    $clean['column'] = in_array((int)($a['column'] ?? 0), $ctx['buckets'], true) ? (int)$a['column'] : 0;
                }
                $clean['title'] = mb_substr(trim((string)($a['title'] ?? '')), 0, 200);
                $clean['text'] = mb_substr(trim((string)($a['text'] ?? '')), 0, 5000);
                $who = (string)($a['who'] ?? 'none');
                $clean['who'] = in_array($who, ['none', 'actor', 'assignee', 'creator'], true) || in_array((int)$who, $ctx['users'], true) ? $who : 'none';
                $link = (string)($a['link'] ?? 'none');
                $clean['link'] = in_array($link, ['none', 'depends_on', 'blocks', 'child'], true) ? $link : 'none';
                $ok = $clean['title'] !== '';
                break;
            case 'webhook':
                $clean['url'] = trim((string)($a['url'] ?? ''));
                if (!automation_url_allowed($clean['url'])) {
                    throw new InvalidArgumentException('Webhook: nur https-Adressen im öffentlichen Internet.');
                }
                break;
            case 'chat':
                $clean['url'] = trim((string)($a['url'] ?? ''));
                automation_chat_check($clean['url']);
                $clean['text'] = mb_substr(trim((string)($a['text'] ?? '')), 0, 2000);
                $ok = $clean['text'] !== '';
                break;
            case 'ai':
                $clean['prompt'] = mb_substr(trim((string)($a['prompt'] ?? '')), 0, 4000);
                $ok = $clean['prompt'] !== '';
                break;
            case 'condition':
                $clean['match'] = ($a['match'] ?? 'all') === 'any' ? 'any' : 'all';
                $clean['conditions'] = automation_validate_conditions($a['conditions'] ?? [], $ctx);
                $ok = (bool)$clean['conditions'];
                break;
            case 'move':
                $ok = in_array((int)($a['column'] ?? 0), $ctx['buckets'], true);
                $clean['column'] = (int)($a['column'] ?? 0);
                break;
            case 'assign':
                $who = (string)($a['who'] ?? '');
                $ok = in_array($who, ['none', 'creator', 'actor'], true) || in_array((int)$who, $ctx['users'], true);
                $clean['who'] = $who;
                break;
            case 'priority':
                $ok = isset(priorities()[(string)($a['value'] ?? '')]);
                $clean['value'] = (string)($a['value'] ?? '');
                break;
            case 'add_label':
            case 'remove_label':
                $ok = in_array((int)($a['label'] ?? 0), $ctx['labels'], true);
                $clean['label'] = (int)($a['label'] ?? 0);
                break;
            case 'due':
                $ok = is_numeric($a['days'] ?? null);
                $clean['days'] = max(0, min(365, (int)($a['days'] ?? 0)));
                break;
            case 'comment':
                $clean['text'] = mb_substr(trim((string)($a['text'] ?? '')), 0, 2000);
                $ok = $clean['text'] !== '';
                break;
            case 'checklist':
                $clean['items'] = mb_substr(trim((string)($a['items'] ?? '')), 0, 3000);
                $ok = $clean['items'] !== '';
                break;
            case 'notify':
                $who = (string)($a['who'] ?? 'assignee');
                $ok = in_array($who, ['assignee', 'creator', 'watchers'], true) || in_array((int)$who, $ctx['users'], true);
                $clean['who'] = $who;
                $clean['text'] = mb_substr(trim((string)($a['text'] ?? '')), 0, 400);
                break;
            case 'email':
                $who = (string)($a['who'] ?? 'assignee');
                $ok = in_array($who, ['assignee', 'creator', 'watchers', 'address'], true) || in_array((int)$who, $ctx['users'], true);
                $clean['who'] = $who;
                if ($who === 'address') {
                    $list = array_values(array_filter(preg_split('/[\s,;]+/', (string)($a['to'] ?? '')) ?: []));
                    foreach ($list as $addr) {
                        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                            throw new InvalidArgumentException('Ungültige E-Mail-Adresse: ' . mb_substr($addr, 0, 80));
                        }
                    }
                    if (!$list || count($list) > 5) {
                        throw new InvalidArgumentException('Bitte 1 bis 5 E-Mail-Adressen angeben.');
                    }
                    $clean['to'] = implode(', ', $list);
                }
                $clean['subject'] = mb_substr(trim((string)($a['subject'] ?? '')), 0, 200);
                $clean['text'] = mb_substr(trim((string)($a['text'] ?? '')), 0, 5000);
                break;
            case 'watch':
                $ok = in_array((int)($a['user'] ?? 0), $ctx['users'], true);
                $clean['user'] = (int)($a['user'] ?? 0);
                break;
            case 'archive':
                break;
            default:
                $ok = false;
        }
        if (!$ok) {
            throw new InvalidArgumentException('Eine Aktion ist unvollständig.');
        }
        $out[] = $clean;
    }
    return $out;
}

/**
 * Webhook-Ziel prüfen (Schutz gegen Anfragen ins interne Netz): nur https, kein Benutzer:Passwort,
 * Port 443, Name löst nur auf öffentliche Adressen auf.
 */
function automation_url_allowed(string $url, ?array &$ips = null): bool
{
    $ips = [];
    if ($url === '' || strlen($url) > 1000) {
        return false;
    }
    $parts = parse_url($url);
    if (!$parts || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }
    if (isset($parts['port']) && (int)$parts['port'] !== 443) {
        return false;
    }
    $host = strtolower(trim((string)($parts['host'] ?? ''), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return false;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips = [$host];
    } else {
        foreach (@dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $rec) {
            if (!empty($rec['ip'])) {
                $ips[] = $rec['ip'];
            }
            if (!empty($rec['ipv6'])) {
                $ips[] = $rec['ipv6'];
            }
        }
    }
    if (!$ips) {
        return false;
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }
    return true;
}

/** Webhook senden (nach Commit); gibt den HTTP-Status zurück oder 0. Adresse wird auf die geprüfte IP festgenagelt. */
function automation_webhook_send(string $url, array $payload): int
{
    $ips = [];
    if (!automation_url_allowed($url, $ips) || !function_exists('curl_init')) {
        return 0;
    }
    $host = (string)parse_url($url, PHP_URL_HOST);
    $ip = $ips[0];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: Kanban-Automatik/1'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_RESOLVE => [$host . ':443:' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip)],
        CURLOPT_MAXFILESIZE => 65536,
    ]);
    curl_exec($ch);
    return (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
}

/** Teams/Slack-Adresse prüfen; wirft eine verständliche Meldung. */
function automation_chat_check(string $url): void
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    if ($host === 'outlook.office.com' || str_ends_with($host, '.webhook.office.com')) {
        throw new InvalidArgumentException('Microsoft hat diese Teams-Webhooks abgeschaltet. Lege in Teams über „Workflows“ einen neuen Webhook an.');
    }
    if (!automation_url_allowed($url)) {
        throw new InvalidArgumentException('Teams/Slack: nur https-Adressen im öffentlichen Internet.');
    }
}

/** Nachricht im passenden Format: Teams-Workflows erwarten eine Adaptive Card, Slack und andere {"text": …}. */
function automation_chat_payload(string $url, string $text, string $link): array
{
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    if (!str_ends_with($host, '.logic.azure.com') && !str_ends_with($host, '.powerplatform.com')) {
        return ['text' => mb_substr($text, 0, 3500) . "\n\n" . $link];
    }
    return [
        'type' => 'message',
        'attachments' => [[
            'contentType' => 'application/vnd.microsoft.card.adaptive',
            'contentUrl' => null,
            'content' => [
                '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                'type' => 'AdaptiveCard',
                'version' => '1.4',
                'body' => [['type' => 'TextBlock', 'text' => mb_substr($text, 0, 3500), 'wrap' => true]],
                'actions' => [['type' => 'Action.OpenUrl', 'title' => 'Aufgabe öffnen', 'url' => $link]],
            ],
        ]],
    ];
}

/** KI-Aufruf (OpenAI-kompatibel, Chat Completions): ['ok'=>true,'text'=>…] oder ['ok'=>false,'error'=>…]. */
function automation_ai_complete(string $prompt): array
{
    if (AI_URL === '' || AI_MODEL === '' || !function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'KI nicht konfiguriert (ai_url/ai_model in inc/local.php)'];
    }
    $payload = json_encode([
        'model' => AI_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => 'Du bist ein hilfreicher Assistent in einem Kanban-Board. Antworte auf Deutsch, kurz und sachlich in Markdown.'],
            ['role' => 'user', 'content' => $prompt],
        ],
        'temperature' => 0.3,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $headers = ['Content-Type: application/json', 'User-Agent: Kanban-Automatik/1'];
    if (AI_KEY !== '') {
        $headers[] = 'Authorization: Bearer ' . AI_KEY;
    }
    $ch = curl_init(AI_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (!is_string($body) || $code < 200 || $code >= 300) {
        return ['ok' => false, 'error' => 'KI-Aufruf fehlgeschlagen (HTTP ' . $code . ')'];
    }
    $data = json_decode($body, true);
    $text = trim((string)($data['choices'][0]['message']['content'] ?? ''));
    if ($text === '') {
        return ['ok' => false, 'error' => 'KI-Antwort leer'];
    }
    return ['ok' => true, 'text' => mb_substr($text, 0, 5000)];
}

/** Eigene, frische Verbindung für Schreibzugriffe nach langsamen Aufrufen. */
function automation_fresh_db(): PDO
{
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}

/** Webhooks und E-Mails nach der Antwort senden, Ergebnis ins Protokoll der Regel. */
function automation_send_deferred(): void
{
    $jobs = $GLOBALS['KANBAN_AUTOMATION_DEFERRED'] ?? [];
    $GLOBALS['KANBAN_AUTOMATION_DEFERRED'] = [];
    if (!$jobs) {
        return;
    }
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request(); // Antwort ist beim Browser, der Rest läuft im Hintergrund
    }
    if (!function_exists('notify_mail')) {
        require_once __DIR__ . '/notify.php';
    }
    foreach ($jobs as $job) {
        $notes = [];
        $failedAny = false;
        foreach ($job['hooks'] as $hook) {
            $code = automation_webhook_send($hook['url'], $hook['payload']);
            $ok = $code >= 200 && $code < 300;
            $failedAny = $failedAny || !$ok;
            $notes[] = 'Webhook ' . ($ok ? 'ok (' . $code . ')' : 'fehlgeschlagen' . ($code ? ' (' . $code . ')' : ''));
        }
        $failed = 0;
        foreach ($job['mails'] as $mail) {
            if (!notify_mail($mail['to'], $mail['subject'], $mail['body'])) {
                $failed++;
            }
        }
        if ($failed > 0) {
            $failedAny = true;
            $notes[] = $failed . ' E-Mail' . ($failed === 1 ? '' : 's') . ' nicht zugestellt';
        }
        foreach ($job['ai'] ?? [] as $aiJob) {
            $ai = automation_ai_complete((string)$aiJob['prompt']);
            if (empty($ai['ok'])) {
                $failedAny = true;
                $notes[] = 'KI fehlgeschlagen: ' . (string)($ai['error'] ?? 'unbekannt');
                continue;
            }
            try {
                $freshAi = automation_fresh_db();
                $nowAi = date('Y-m-d H:i:s');
                $freshAi->prepare('INSERT INTO comments (ticket_id, user_id, text, created_at, automated) VALUES (?, NULL, ?, ?, 1)')
                    ->execute([(int)$aiJob['ticket_id'], mb_substr((string)$ai['text'], 0, 5000), $nowAi]);
                $freshAi->prepare('UPDATE tickets SET updated_at = ? WHERE id = ?')->execute([$nowAi, (int)$aiJob['ticket_id']]);
                $notes[] = 'KI-Kommentar geschrieben';
            } catch (Throwable $e) {
                $failedAny = true;
                $notes[] = 'KI-Kommentar nicht gespeichert: ' . $e->getMessage();
            }
        }
        if (!$notes) {
            continue;
        }
        try {
            $fresh = automation_fresh_db();
            $now = date('Y-m-d H:i:s');
            $fresh->prepare('INSERT INTO automation_log (rule_id, project_id, ticket_id, ok, message, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([(int)$job['rule']['id'], (int)$job['rule']['project_id'], (int)$job['ticket_id'], $failedAny ? 0 : 1, implode('; ', $notes), $now]);
            if ($failedAny) {
                $fresh->prepare('UPDATE automation_rules SET last_error = ? WHERE id = ?')->execute([mb_substr(implode('; ', $notes), 0, 300), (int)$job['rule']['id']]);
            }
            $fresh->prepare('INSERT INTO ticket_events (ticket_id, user_id, kind, field, old_value, new_value, created_at, automated) VALUES (?, NULL, ?, NULL, ?, ?, ?, 1)')
                ->execute([(int)$job['ticket_id'], 'automation', (string)$job['rule']['name'], implode('; ', $notes), $now]);
        } catch (Throwable $e) {
            error_log('Kanban-Automatik Versand: ' . $e->getMessage());
        }
    }
}

