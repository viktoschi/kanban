<?php
declare(strict_types=1);

/*
 * „Mein Tag“, Briefkasten und Schnellsuche gehen über alle Projekte. Gezeigt wird nur, was die Person auch öffnen darf.
 */

/** Sichtbare Projekte für „IN (…)“ */
function visible_projects_sql(): string
{
    return implode(',', array_map('intval', array_column(projects_all(), 'id'))) ?: '0';
}

/** Kurzes Datum für Listen: heute, morgen, „Sa, 26.“ in den nächsten Tagen, sonst „5. Jan.“ */
function day_label(string $date): string
{
    $ts = strtotime($date);
    $days = (int)round(($ts - strtotime('today')) / 86400);
    if (abs($days) <= 1) {
        return ['gestern', 'heute', 'morgen'][$days + 1];
    }
    if ($days > 1 && $days < 7) {
        return de_weekday($ts) . ', ' . date('j.', $ts);
    }
    $months = ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sep.', 'Okt.', 'Nov.', 'Dez.'];
    return date('j. ', $ts) . $months[(int)date('n', $ts) - 1] . (abs($days) > 300 ? date(' Y', $ts) : '');
}

/** „Guten Morgen, Lena“ und daneben, was heute ansteht */
function day_greeting(array $user, int $dueCount): array
{
    $hour = (int)date('G');
    $greeting = $hour >= 18 || $hour < 5 ? 'Guten Abend' : ($hour < 11 ? 'Guten Morgen' : 'Guten Tag');
    return [
        'heading' => $greeting . ', ' . explode(' ', trim((string)$user['display_name']))[0],
        'note' => de_weekday(time(), true) . date(', j. ') . de_month((int)date('n')) . ' · '
            . match ($dueCount) { 0 => 'nichts fällig', 1 => '1 Aufgabe für heute', default => $dueCount . ' Aufgaben für heute' },
    ];
}

/** Aufgaben über alle sichtbaren Projekte, mit allem für eine Zeile in „Mein Tag“ */
function day_tickets(string $where, array $params, string $order, int $limit): array
{
    // other_bucket: dahin führt der Haken – offene Aufgaben in die erste „erledigt“-Spalte, erledigte zurück in die erste offene
    $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.due_date, t.repeat_rule, t.is_epic, t.issue_type, t.priority,
            b.name AS bucket_name, b.is_done, p.name AS project_name, p.color AS project_color,
            (SELECT o.id FROM buckets o WHERE o.project_id = t.project_id AND o.is_done <> b.is_done ORDER BY o.position, o.id LIMIT 1) AS other_bucket,
            EXISTS (SELECT 1 FROM ticket_dependencies dep
                JOIN tickets x ON x.id = dep.depends_on_id
                JOIN buckets xb ON xb.id = x.bucket_id
                WHERE dep.ticket_id = t.id AND xb.is_done = 0 AND x.archived_at IS NULL) AS is_waiting
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        JOIN projects p ON p.id = t.project_id
        WHERE t.archived_at IS NULL AND t.project_id IN (' . visible_projects_sql() . ') AND ' . $where . '
        ORDER BY ' . $order . ' LIMIT ' . $limit);
    $st->execute($params);
    return $st->fetchAll();
}

/** Alles für die Startseite */
function my_day(array $user): array
{
    $me = (int)$user['id'];
    $today = date('Y-m-d');
    $sunday = date('Y-m-d', strtotime('+' . (7 - (int)date('N')) . ' days'));
    $nextSunday = date('Y-m-d', strtotime($sunday . ' +7 days'));
    $byDue = 'COALESCE(NULLIF(t.due_date, \'\'), \'9999\'), CASE t.priority WHEN \'urgent\' THEN 0 WHEN \'high\' THEN 1 WHEN \'normal\' THEN 2 ELSE 3 END, p.position, t.position, t.id';

    $mine = day_tickets('b.is_done = 0 AND t.assignee_id = ?', [$me], $byDue, 300);
    $groups = ['overdue' => [], 'today' => [], 'week' => [], 'next' => [], 'later' => [], 'none' => []];
    foreach ($mine as $task) {
        $due = (string)$task['due_date'];
        $groups[match (true) {
            $due === '' => 'none',
            $due < $today => 'overdue',
            $due === $today => 'today',
            $due <= $sunday => 'week',
            $due <= $nextSunday => 'next',
            default => 'later',
        }][] = $task;
    }

    $perDay = array_count_values(array_map(static fn(array $task): string => (string)$task['due_date'], $mine));
    $week = [];
    for ($back = 6; $back >= 0; $back--) {
        $date = date('Y-m-d', strtotime($sunday . ' -' . $back . ' days'));
        $week[$date] = $perDay[$date] ?? 0;
    }

    $counts = array_column(db()->query('SELECT t.project_id, COUNT(*) AS total, SUM(b.is_done) AS done
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id
        WHERE t.archived_at IS NULL AND t.is_epic = 0 GROUP BY t.project_id')->fetchAll(), null, 'project_id');
    // Neue Aufgaben landen in der ersten offenen Spalte; die letzte Zeile je Projekt gewinnt
    $firstBuckets = db()->query('SELECT project_id, id FROM buckets WHERE is_done = 0 ORDER BY position DESC, id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
    $projects = [];
    foreach (projects_all() as $project) {
        $id = (int)$project['id'];
        $total = (int)($counts[$id]['total'] ?? 0);
        $done = (int)($counts[$id]['done'] ?? 0);
        $projects[] = [
            'id' => $id,
            'name' => $project['name'],
            'color' => $project['color'],
            'open' => $total - $done,
            'percent' => $total ? (int)round($done / $total * 100) : 0,
            'first_bucket' => (int)($firstBuckets[$id] ?? 0),
        ];
    }

    return [
        'groups' => $groups,
        'watched' => day_tickets('b.is_done = 0 AND t.assignee_id IS NOT ? AND EXISTS (SELECT 1 FROM ticket_watchers w WHERE w.ticket_id = t.id AND w.user_id = ?)', [$me, $me], $byDue, 100),
        'done' => day_tickets('b.is_done = 1 AND t.assignee_id = ?', [$me], 't.updated_at DESC, t.id DESC', 10),
        'week' => $week,
        'projects' => $projects,
    ];
}

/** Briefkasten, Neues zuerst; Einträge zu Aufgaben ohne Zugriff kommen ohne Projekt und lassen sich nicht öffnen */
function my_notifications(int $userId, int $limit, string $where = '1', string $order = 'n.created_at DESC, n.id DESC'): array
{
    $st = db()->prepare('SELECT n.id, n.ticket_id, n.text, n.is_read, n.created_at, t.project_id,
            u.display_name AS actor_name, u.color AS actor_color
        FROM notifications n
        LEFT JOIN tickets t ON t.id = n.ticket_id AND t.project_id IN (' . visible_projects_sql() . ')
        LEFT JOIN users u ON u.id = n.actor_id
        WHERE n.user_id = ? AND ' . NOTES_NOT_IN_TRASH . ' AND ' . $where . '
        ORDER BY ' . $order . ' LIMIT ' . $limit);
    $st->execute([$userId]);
    return $st->fetchAll();
}

/** Schnellsuche: genaue Nummer, dann Treffer im Titel, dann im übrigen Text; Archiviertes am Ende */
function quick_search(string $text, int $limit = 8): array
{
    $words = fts_query($text);
    if ($words === null) {
        return [];
    }
    $like = addcslashes($text, '\\%_');
    $st = db()->prepare("SELECT t.id, t.project_id, t.title, t.archived_at, b.name AS bucket_name, b.is_done,
            CASE
                WHEN t.id = ? OR t.ticket_number = ? THEN 0
                WHEN t.title LIKE ? ESCAPE '\\' THEN 1
                WHEN t.id IN (SELECT rowid FROM tickets_fts WHERE tickets_fts MATCH ?) THEN 2
                WHEN t.title LIKE ? ESCAPE '\\' THEN 3
                WHEN t.id IN (SELECT rowid FROM tickets_fts WHERE tickets_fts MATCH ?) THEN 4
            END AS hit
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id
        WHERE t.project_id IN (" . visible_projects_sql() . ') AND t.deleted_at IS NULL AND hit IS NOT NULL
        ORDER BY hit > 0 AND t.archived_at IS NOT NULL, hit, b.is_done, t.updated_at DESC, t.id DESC LIMIT ' . $limit);
    $st->execute([ticket_parse_key($text)['id'] ?? 0, ctype_digit($text) ? (int)$text : 0, $like . '%', 'title : (' . $words . ')', '%' . $like . '%', $words]);
    return array_map(static fn(array $task): array => [
        'id' => (int)$task['id'],
        'project_id' => (int)$task['project_id'],
        'key' => ticket_key((int)$task['id'], (int)$task['project_id']),
        'title' => $task['title'],
        'status' => $task['archived_at'] !== null ? 'Archiviert' : $task['bucket_name'],
        'done' => (int)$task['is_done'] === 1 || $task['archived_at'] !== null,
        'in_text' => (int)$task['hit'] === 4,
    ], $st->fetchAll());
}
