<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/notify.php';

db();

function ics_escape(string $value): string
{
    return str_replace(
        ['\\', "\r\n", "\n", "\r", ';', ','],
        ['\\\\', '\\n', '\\n', '\\n', '\\;', '\\,'],
        $value
    );
}

function ics_fold(string $line): string
{
    $parts = [];
    $current = '';
    $length = 0;
    foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $char) {
        $charLength = strlen($char);
        $limit = $parts ? 74 : 75;
        if ($length + $charLength > $limit) {
            $parts[] = $current;
            $current = '';
            $length = 0;
        }
        $current .= $char;
        $length += $charLength;
    }
    $parts[] = $current;
    return implode("\r\n ", $parts);
}

$token = (string)($_GET['token'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Kalender nicht gefunden.');
}

$st = db()->prepare('SELECT id, display_name, is_admin FROM users WHERE calendar_token = ? AND is_active = 1');
$st->execute([$token]);
$owner = $st->fetch();
if (!$owner) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Kalender nicht gefunden.');
}

$projectParam = trim((string)($_GET['project'] ?? ''));
$assigneeParam = trim((string)($_GET['assignee'] ?? ''));
$assigneeId = 0;
if ($assigneeParam !== '') {
    if ($assigneeParam === 'me') {
        $assigneeId = (int)$owner['id'];
    } elseif (ctype_digit($assigneeParam)) {
        $ast = db()->prepare('SELECT id FROM users WHERE id = ? AND is_active = 1');
        $ast->execute([(int)$assigneeParam]);
        $assigneeId = (int)($ast->fetchColumn() ?: 0);
    } else {
        $ast = db()->prepare('SELECT id FROM users WHERE username = ? COLLATE NOCASE AND is_active = 1');
        $ast->execute([$assigneeParam]);
        $assigneeId = (int)($ast->fetchColumn() ?: 0);
    }
    if ($assigneeId <= 0) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Bearbeiter nicht gefunden.');
    }
}
$projectId = 0;
$projectName = '';
$projectCode = '';
if ($projectParam !== '') {
    if (ctype_digit($projectParam)) {
        $pst = db()->prepare('SELECT id, name, short_code FROM projects WHERE id = ?');
        $pst->execute([(int)$projectParam]);
    } else {
        $pst = db()->prepare('SELECT id, name, short_code FROM projects WHERE short_code = ? COLLATE NOCASE');
        $pst->execute([$projectParam]);
    }
    $project = $pst->fetch();
    if (!$project) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Projekt nicht gefunden.');
    }
    if (!can_access_project($owner, (int)$project['id'])) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Projekt nicht gefunden.');
    }
    $projectId = (int)$project['id'];
    $projectName = (string)$project['name'];
    $projectCode = (string)$project['short_code'];
}

$sql = 'SELECT t.id, t.project_id, t.title, t.description, t.start_date, t.due_date, t.priority,
        b.name AS bucket_name, u.display_name AS assignee_name,
        p.name AS project_name, p.short_code AS project_code
    FROM tickets t
    JOIN buckets b ON b.id = t.bucket_id
    JOIN projects p ON p.id = t.project_id
    LEFT JOIN users u ON u.id = t.assignee_id
    WHERE t.archived_at IS NULL AND (t.start_date IS NOT NULL AND t.start_date <> \'\' OR t.due_date IS NOT NULL AND t.due_date <> \'\')';
$params = [];
if (!is_admin($owner)) {
    // Nur Projekte, in denen der Besitzer des Links Mitglied ist
    $sql .= ' AND EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = t.project_id AND pm.user_id = ?)';
    $params[] = (int)$owner['id'];
}
if ($projectId > 0) {
    $sql .= ' AND t.project_id = ?';
    $params[] = $projectId;
}
if ($assigneeId > 0) {
    $sql .= ' AND t.assignee_id = ?';
    $params[] = $assigneeId;
}
$sql .= ' ORDER BY COALESCE(NULLIF(t.start_date, \'\'), t.due_date), t.id';
$st = db()->prepare($sql);
$st->execute($params);

$base = rtrim(notify_app_url(), '/');
$calHost = (string)(parse_url($base, PHP_URL_HOST) ?: APP_HOST);
$stamp = gmdate('Ymd\THis\Z');
$calendarTitle = $projectId > 0 ? 'Kanban · ' . $projectName . ' (' . $projectCode . ')' : 'Kanban Fristen';
$calendarDesc = $projectId > 0 ? 'Fällige Aufgaben aus dem Projekt ' . $projectName : 'Fällige Aufgaben aus dem Kanban';
if ($assigneeId > 0) {
    $calendarTitle .= ' · meine Aufgaben';
    $calendarDesc .= ' · nur mir zugewiesene Aufgaben';
}

$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//Kanban//' . $calHost . '//DE',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'X-WR-CALNAME:' . ics_escape($calendarTitle),
    'X-WR-CALDESC:' . ics_escape($calendarDesc),
];

foreach ($st->fetchAll() as $ticket) {
    $startValue = trim((string)($ticket['start_date'] ?? ''));
    $dueValue = trim((string)($ticket['due_date'] ?? ''));
    if ($startValue === '') {
        $startValue = $dueValue;
    }
    if ($dueValue === '') {
        $dueValue = $startValue;
    }
    $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startValue);
    $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueValue);
    if (!$startDate || !$endDate) {
        continue;
    }
    if ($endDate < $startDate) {
        $endDate = $startDate;
    }
    $priority = priority_meta((string)$ticket['priority'])['label'];
    $ticketKey = ticket_key((int)$ticket['id'], (int)$ticket['project_id']);
    $description = 'Ticket: ' . $ticketKey . ' · Projekt: ' . $ticket['project_name'] . ' · Bucket: ' . $ticket['bucket_name'] . ' · Priorität: ' . $priority;
    if (!empty($ticket['assignee_name'])) {
        $description .= ' · Zugewiesen: ' . $ticket['assignee_name'];
    }
    $text = trim((string)$ticket['description']);
    if ($text !== '') {
        $description .= "\n\n" . mb_substr($text, 0, 500);
    }
    $url = $base . '/' . rawurlencode($ticketKey);
    $description .= "\n\n" . $url;

    $lines[] = 'BEGIN:VEVENT';
    $lines[] = 'UID:kanban-ticket-' . (int)$ticket['id'] . '@' . $calHost;
    $lines[] = 'DTSTAMP:' . $stamp;
    $lines[] = 'DTSTART;VALUE=DATE:' . $startDate->format('Ymd');
    $lines[] = 'DTEND;VALUE=DATE:' . $endDate->modify('+1 day')->format('Ymd');
    $lines[] = 'SUMMARY:' . ics_escape((string)$ticket['title']);
    $lines[] = 'DESCRIPTION:' . ics_escape($description);
    $lines[] = 'URL:' . $url;
    $lines[] = 'STATUS:CONFIRMED';
    $lines[] = 'TRANSP:TRANSPARENT';
    $lines[] = 'END:VEVENT';
}

$lines[] = 'END:VCALENDAR';

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="kanban.ics"');
header('Cache-Control: private, max-age=300');

echo implode("\r\n", array_map('ics_fold', $lines)) . "\r\n";
