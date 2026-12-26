<?php
declare(strict_types=1);

/*
 * Aufgaben, die sich wiederholen: Ist eine erledigt, entsteht gleich die nächste als Kopie, und die Regel zieht mit um.
 * Geht die erledigte wieder auf, verschwindet die nächste, solange niemand etwas an ihr geändert hat.
 *
 * Eine Regel ist Anzahl + Einheit (d, w, m, y), etwa 2w, oder „wd“ für Montag bis Freitag. Steht dahinter @31, war der
 * letzte Monat für den eigentlichen Tag zu kurz; der nächste Termin liegt dann wieder richtig.
 */

function repeat_choices(): array
{
    return [
        '1d' => 'Täglich',
        'wd' => 'Montag bis Freitag',
        '1w' => 'Wöchentlich',
        '2w' => 'Alle 2 Wochen',
        '1m' => 'Monatlich',
        '3m' => 'Alle 3 Monate',
        '1y' => 'Jährlich',
    ];
}

/** Regel ohne den gemerkten Monatstag, so wie sie in der Auswahl steht */
function repeat_value(string $rule): string
{
    return explode('@', $rule)[0];
}

function repeat_label(string $rule): string
{
    $rule = repeat_value($rule);
    if ($rule === '') {
        return '';
    }
    return repeat_choices()[$rule]
        ?? 'Alle ' . (int)$rule . ' ' . ['d' => 'Tage', 'w' => 'Wochen', 'm' => 'Monate', 'y' => 'Jahre'][substr($rule, -1)];
}

/** Eingabe prüfen; leer heißt: wiederholt sich nicht */
function repeat_rule(mixed $value): string
{
    $rule = $value ?? '';
    if ($rule !== '' && (!is_string($rule) || !preg_match('/^(wd|[1-9]\d?[dwmy])$/D', $rule))) {
        throw new InvalidArgumentException('Diese Wiederholung gibt es nicht.');
    }
    return $rule;
}

/** Zeichen neben der Frist */
function repeat_mark(array $ticket): string
{
    $label = repeat_label((string)$ticket['repeat_rule']);
    return $label === '' ? '' : '<span class="repeat-mark" title="Wiederholung: ' . h($label) . '">' . icon('repeat') . '</span>';
}

/** Der Termin nach $from, immer erst nach heute: [Datum, Regel für die neue Aufgabe] */
function repeat_next(string $rule, string $from, string $today): array
{
    $date = new DateTimeImmutable($from);
    if ($rule === 'wd') {
        $date = max($date, new DateTimeImmutable($today));
        do {
            $date = $date->modify('+1 day');
        } while ((int)$date->format('N') > 5);
        return [$date->format('Y-m-d'), $rule];
    }

    $step = repeat_value($rule);
    $count = (int)$step;
    $unit = substr($step, -1);
    if ($unit === 'd' || $unit === 'w') {
        $days = $unit === 'w' ? $count * 7 : $count;
        $late = max(0, (int)$date->diff(new DateTimeImmutable($today))->format('%r%a'));
        return [$date->modify('+' . (intdiv($late, $days) + 1) * $days . ' days')->format('Y-m-d'), $rule];
    }

    $day = (int)$date->format('j');
    if ($date->format('j') === $date->format('t')) {
        $day = max($day, (int)(explode('@', $rule)[1] ?? 0));
    }
    $month = $date->modify('first day of this month');
    do {
        $month = $month->modify('+' . ($unit === 'y' ? $count * 12 : $count) . ' months');
        $next = $month->modify('+' . (min($day, (int)$month->format('t')) - 1) . ' days');
    } while ($next->format('Y-m-d') <= $today);
    return [$next->format('Y-m-d'), $step . ($day > (int)$next->format('j') ? '@' . $day : '')];
}

/** Die Aufgabe, die beim Erledigen dieser entstanden ist */
function repeat_follower(int $ticketId): ?array
{
    $st = db()->prepare('SELECT id, project_id, due_date, repeat_rule FROM tickets WHERE repeat_from_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$ticketId]);
    $next = $st->fetch();
    return $next ? $next + ['key' => ticket_key((int)$next['id'], (int)$next['project_id'])] : null;
}

/** Aus ticket_event_log: Spalte oder Wiederholung haben sich geändert */
function repeat_enqueue(int $ticketId, ?int $userId): void
{
    if (!empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
        return; // Probelauf einer Regel
    }
    if (!isset($GLOBALS['KANBAN_REPEAT_QUEUE'])) {
        register_shutdown_function('repeat_flush');
    }
    $GLOBALS['KANBAN_REPEAT_QUEUE'][$ticketId] = $userId;
}

/** Nach der Änderung: Es zählt, wo die Aufgabe jetzt steht, nicht der Weg dorthin */
function repeat_flush(): void
{
    $queue = $GLOBALS['KANBAN_REPEAT_QUEUE'] ?? [];
    if (!$queue || db()->inTransaction()) {
        return;
    }
    $GLOBALS['KANBAN_REPEAT_QUEUE'] = [];
    // Die Kopie bringt schon alles mit: Regeln für „Aufgabe angelegt“ laufen für sie nicht
    $running = $GLOBALS['KANBAN_AUTOMATION_RUNNING'] ?? false;
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = true;
    $st = db()->prepare('SELECT t.*, b.is_done,
            (SELECT id FROM users WHERE id = t.assignee_id AND is_active = 1) AS active_assignee_id,
            (SELECT e.id FROM tickets e WHERE e.id = t.epic_id AND e.archived_at IS NULL) AS open_epic_id
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.id = ? AND t.archived_at IS NULL');
    foreach ($queue as $ticketId => $userId) {
        try {
            $st->execute([$ticketId]);
            $ticket = $st->fetch();
            if ($ticket && (int)$ticket['is_done'] === 1 && $ticket['repeat_rule'] !== '') {
                repeat_create($ticket, $userId);
            } elseif ($ticket && (int)$ticket['is_done'] === 0 && $ticket['repeat_rule'] === '') {
                repeat_take_back($ticketId);
            }
        } catch (Throwable $e) {
            error_log('Kanban-Wiederholung, Aufgabe ' . $ticketId . ': ' . $e->getMessage());
        }
    }
    $GLOBALS['KANBAN_AUTOMATION_RUNNING'] = $running;
}

function repeat_create(array $ticket, ?int $userId): void
{
    $pdo = db();
    $id = (int)$ticket['id'];
    $projectId = (int)$ticket['project_id'];
    $due = (string)$ticket['due_date'];
    $start = (string)$ticket['start_date'];
    $today = date('Y-m-d');
    $from = $due ?: ($start ?: $today);
    [$next, $rule] = repeat_next((string)$ticket['repeat_rule'], $from, $today);
    $days = (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($next))->format('%a');
    $newStart = $start === '' ? null : (new DateTimeImmutable($start))->modify('+' . $days . ' days')->format('Y-m-d');
    $newDue = $due === '' && $start !== '' ? null : $next;

    $bucketId = open_bucket($projectId, (int)$ticket['repeat_bucket_id']);

    $pdo->beginTransaction();
    try {
        // Nur wer die Regel hier wegnimmt, legt die nächste an: Zwei gleichzeitige Klicks ergeben trotzdem eine Aufgabe
        $st = $pdo->prepare("UPDATE tickets SET repeat_rule = '' WHERE id = ? AND repeat_rule = ?");
        $st->execute([$id, $ticket['repeat_rule']]);
        if ($st->rowCount() === 0) {
            $pdo->rollBack();
            return;
        }
        $newId = ticket_insert($projectId, $bucketId, [
            'title' => $ticket['title'], 'description' => $ticket['description'], 'summary' => $ticket['summary'],
            'priority' => $ticket['priority'], 'issue_type' => $ticket['issue_type'], 'created_by' => $ticket['created_by'],
            'assignee_id' => $ticket['active_assignee_id'], 'epic_id' => $ticket['open_epic_id'],
            'due_date' => $newDue, 'start_date' => $newStart,
            'repeat_rule' => $rule, 'repeat_bucket_id' => $ticket['repeat_bucket_id'], 'repeat_from_id' => $id,
        ]);
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO ticket_labels (ticket_id, label_id) SELECT ?, label_id FROM ticket_labels WHERE ticket_id = ?')->execute([$newId, $id]);
        $pdo->prepare('INSERT INTO ticket_watchers (ticket_id, user_id, created_at) SELECT ?, user_id, ? FROM ticket_watchers WHERE ticket_id = ?')->execute([$newId, $now, $id]);
        $pdo->prepare('INSERT INTO checklist_items (ticket_id, text, position, created_at) SELECT ?, text, position, ? FROM checklist_items WHERE ticket_id = ? ORDER BY position, id')->execute([$newId, $now, $id]);
        $pdo->prepare('INSERT INTO ticket_wiki_links (ticket_id, url, title, created_by, created_at) SELECT ?, url, title, created_by, ? FROM ticket_wiki_links WHERE ticket_id = ? ORDER BY id')->execute([$newId, $now, $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $newKey = ticket_key($newId, $projectId);
    ticket_event_log($newId, null, 'created', null, null, ticket_key($id, $projectId));
    ticket_event_log($id, null, 'repeat_next', null, null, $newKey);
    $GLOBALS['KANBAN_REPEATED'][] = ['id' => $newId, 'key' => $newKey, 'due' => $newDue];

    $assigneeId = (int)$ticket['assignee_id'];
    if ($assigneeId > 0 && $assigneeId !== $userId) {
        notification_add($assigneeId, $newId, $userId, 'assigned', '„' . $ticket['title'] . '“ steht wieder an' . ($newDue !== null ? ', fällig am ' . fmt_date($newDue) : '') . '.');
    }
}

function repeat_take_back(int $ticketId): void
{
    $next = repeat_follower($ticketId);
    if ($next === null) {
        return;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Unberührt ist sie, solange im Verlauf nur ihr Anlegen steht und niemand auf sie wartet
        $st = $pdo->prepare('DELETE FROM tickets WHERE id = ? AND (SELECT COUNT(*) FROM ticket_events WHERE ticket_id = tickets.id) = 1
            AND NOT EXISTS (SELECT 1 FROM ticket_dependencies WHERE depends_on_id = tickets.id)');
        $st->execute([(int)$next['id']]);
        $gone = $st->rowCount() > 0;
        if ($gone) {
            $pdo->prepare('UPDATE tickets SET repeat_rule = ? WHERE id = ?')->execute([$next['repeat_rule'], $ticketId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    if ($gone) {
        ticket_event_log($ticketId, null, 'repeat_back', null, null, $next['key']);
    }
}
