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
    $rules = array_filter(automation_rules($projectId, true), static fn($r) => in_array($r['trigger']['type'], ['due_soon', 'overdue'], true));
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

/** Regeln eines Projekts, JSON entpackt. */
function automation_rules(int $projectId, bool $onlyEnabled = false): array
{
    static $cache = [];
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

function automation_try(array $rule, int $ticketId, ?int $actorId): void
{
    $pdo = db();
    $ticket = automation_ticket($ticketId);
    if (!$ticket) {
        return;
    }
    // Auslöser mit Ziel: „in Spalte X verschoben“
    if ($rule['trigger']['type'] === 'moved' && !empty($rule['trigger']['column'])
        && (int)$rule['trigger']['column'] !== (int)$ticket['bucket_id']) {
        return;
    }
    if ($rule['trigger']['type'] === 'checklist_complete') {
        $st = $pdo->prepare('SELECT COUNT(*), COALESCE(SUM(done), 0) FROM checklist_items WHERE ticket_id = ?');
        $st->execute([$ticketId]);
        [$total, $done] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
        if ($total === 0 || $done < $total) {
            return;
        }
    }
    if (!automation_conditions_met($rule['conditions'], $ticket, $actorId, (string)($rule['match_mode'] ?? 'all'))) {
        return;
    }
    $done = [];
    $error = null;
    $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    $pdo->beginTransaction();
    try {
        automation_run_actions($rule['actions'], $ticketId, $ticket, $actorId, $rule, $done);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $error = $e instanceof InvalidArgumentException ? $e->getMessage() : 'interner Fehler';
        $done = [];
        $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    }
    // E-Mails erst nach erfolgreicher Regel (SMTP ist langsam und lässt sich nicht zurücknehmen)
    $mails = $GLOBALS['KANBAN_AUTOMATION_MAILS'] ?? [];
    $GLOBALS['KANBAN_AUTOMATION_MAILS'] = [];
    if ($mails) {
        if (!function_exists('notify_mail')) {
            require_once __DIR__ . '/notify.php';
        }
        $failed = 0;
        foreach ($mails as $mail) {
            if (!notify_mail($mail['to'], $mail['subject'], $mail['body'])) {
                $failed++;
            }
        }
        if ($failed > 0) {
            $done[] = $failed . ' E-Mail' . ($failed === 1 ? '' : 's') . ' nicht zugestellt';
        }
    }
    $now = date('Y-m-d H:i:s');
    $pdo->prepare('UPDATE automation_rules SET run_count = run_count + ?, last_run_at = ?, last_error = ? WHERE id = ?')
        ->execute([$error === null ? 1 : 0, $now, $error, (int)$rule['id']]);
    $pdo->prepare('INSERT INTO automation_log (rule_id, project_id, ticket_id, ok, message, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([(int)$rule['id'], (int)$rule['project_id'], $ticketId, $error === null ? 1 : 0, $error ?? implode('; ', $done), $now]);
    $pdo->prepare('DELETE FROM automation_log WHERE project_id = ? AND id NOT IN (SELECT id FROM automation_log WHERE project_id = ? ORDER BY id DESC LIMIT 300)')
        ->execute([(int)$rule['project_id'], (int)$rule['project_id']]);
    if ($error === null && $done) {
        ticket_event_log($ticketId, null, 'automation', null, (string)$rule['name'], implode('; ', $done));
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
                return false;
            }
            continue;
        }
        if ($type === 'if') {
            $branchActions = $action['else'] ?? [];
            foreach ($action['branches'] ?? [] as $branch) {
                if (automation_conditions_met($branch['conditions'] ?? [], $ticket, $actorId, (string)($branch['match'] ?? 'all'))) {
                    $branchActions = $branch['actions'] ?? [];
                    break;
                }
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

function automation_text(string $text, array $ticket, ?int $actorId): string
{
    $actor = $actorId ? get_user_by_id($actorId) : null;
    $key = ($ticket['short_code'] ?? '') !== '' ? $ticket['short_code'] . '-' . $ticket['ticket_number'] : '#' . $ticket['id'];
    return strtr($text, [
        '{key}' => $key,
        '{title}' => (string)$ticket['title'],
        '{column}' => (string)$ticket['bucket_name'],
        '{assignee}' => (string)($ticket['assignee_name'] ?? 'niemand'),
        '{actor}' => $actor ? (string)$actor['display_name'] : 'Automatik',
        '{due}' => $ticket['due_date'] ? fmt_date((string)$ticket['due_date']) : '–',
    ]);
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
            $pdo->prepare('INSERT INTO comments (ticket_id, user_id, text, created_at) VALUES (?, NULL, ?, ?)')->execute([$id, mb_substr($text, 0, 5000), $now]);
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
