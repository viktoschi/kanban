<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/day.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/notify.php';
require __DIR__ . '/inc/folio.php';

db();

// mcp.php bindet diese Datei nur für api_handle() ein
if (!defined('KANBAN_API_EMBED')) {
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Nur POST erlaubt.'], 405);
}

$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'error' => 'Nicht angemeldet.', 'code' => 'auth'], 401);
}
if ((int)($user['totp_enabled'] ?? 0) !== 1) {
    json_out(['ok' => false, 'error' => 'Zwei-Faktor-Authentifizierung ist nicht eingerichtet.', 'code' => '2fa'], 403);
}

csrf_check();

// Jede Seite nennt ihr Projekt; ohne Angabe gilt das zuletzt benutzte aus der Sitzung
$projectParam = trim((string)($_GET['project'] ?? ''));
if ($projectParam !== '') {
    $GLOBALS['KANBAN_PROJECT'] = project_id_from($projectParam);
    if ($GLOBALS['KANBAN_PROJECT'] === 0) {
        json_out(['ok' => false, 'error' => 'Dieses Projekt gibt es nicht, oder du hast keinen Zugriff darauf.', 'code' => 'project'], 403);
    }
}

$action = (string)($_GET['action'] ?? '');
$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody === false ? '' : $rawBody, true);
if (!is_array($input)) {
    $input = [];
}

try {
    api_handle($action, $input, $user);
} catch (InvalidArgumentException $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (PDOException $e) {
    json_out(['ok' => false, 'error' => 'Datenbankfehler.'], 500);
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => 'Serverfehler.'], 500);
}
json_out(['ok' => false, 'error' => 'Unbekannte Aktion.'], 404);
}

function api_require_admin(array $user): void
{
    if (!is_admin($user)) {
        json_out(['ok' => false, 'error' => 'Keine Berechtigung.'], 403);
    }
}

function api_require_project_admin(array $user): void
{
    if (!is_project_admin($user, current_project_id())) {
        json_out(['ok' => false, 'error' => 'Nur Projekt-Admins dürfen das.'], 403);
    }
}

function api_int(array $input, string $key, int $min = 1, int $max = 2147483647): int
{
    $raw = $input[$key] ?? null;
    if (is_int($raw)) {
        $value = $raw;
    } elseif (is_string($raw) && preg_match('/^-?\d+$/', $raw) === 1) {
        $value = (int)$raw;
    } else {
        throw new InvalidArgumentException('Ungültiger Wert.');
    }
    if ($value < $min || $value > $max) {
        throw new InvalidArgumentException('Ungültiger Wert.');
    }
    return $value;
}

function api_text(array $input, string $key, int $min = 1, int $max = 5000): string
{
    $raw = $input[$key] ?? '';
    if (!is_string($raw)) {
        throw new InvalidArgumentException('Ungültiger Text.');
    }
    $raw = trim($raw);
    $length = mb_strlen($raw);
    if ($length < $min) {
        throw new InvalidArgumentException('Der Text ist zu kurz.');
    }
    if ($length > $max) {
        throw new InvalidArgumentException('Der Text ist zu lang (max. ' . $max . ' Zeichen).');
    }
    return $raw;
}

function api_optional_text(array $input, string $key, int $max = 10000): string
{
    $raw = $input[$key] ?? '';
    if ($raw === null) {
        return '';
    }
    if (!is_string($raw)) {
        throw new InvalidArgumentException('Ungültiger Text.');
    }
    $raw = trim($raw);
    if (mb_strlen($raw) > $max) {
        throw new InvalidArgumentException('Der Text ist zu lang (max. ' . $max . ' Zeichen).');
    }
    return $raw;
}

function api_date(array $input, string $key): ?string
{
    $raw = $input[$key] ?? null;
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_string($raw)) {
        throw new InvalidArgumentException('Ungültiges Datum.');
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
    if (!$date || $date->format('Y-m-d') !== $raw) {
        throw new InvalidArgumentException('Ungültiges Datum.');
    }
    return $raw;
}

function api_optional_user(array $input, string $key): ?int
{
    $raw = $input[$key] ?? null;
    if ($raw === null || $raw === '' || $raw === 0) {
        return null;
    }
    $id = api_int($input, $key);
    $candidate = get_user_by_id($id);
    if (!$candidate) {
        throw new InvalidArgumentException('Benutzer nicht gefunden.');
    }
    if (!can_access_project($candidate, current_project_id())) {
        throw new InvalidArgumentException($candidate['display_name'] . ' ist kein Mitglied dieses Projekts.');
    }
    return $id;
}

function bulk_ticket_ids(array $input): array
{
    $raw = $input['ids'] ?? [];
    if (!is_array($raw)) {
        throw new InvalidArgumentException('Ungültige Auswahl.');
    }
    $ids = [];
    foreach ($raw as $value) {
        $id = (int)$value;
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    $ids = array_values($ids);
    if (!$ids) {
        throw new InvalidArgumentException('Keine Aufgaben ausgewählt.');
    }
    if (count($ids) > 500) {
        throw new InvalidArgumentException('Höchstens 500 Aufgaben auf einmal.');
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare('SELECT id FROM tickets WHERE project_id = ? AND id IN (' . $placeholders . ')');
    $st->execute(array_merge([current_project_id()], $ids));
    $valid = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    sort($valid);
    sort($ids);
    if ($valid !== $ids) {
        throw new InvalidArgumentException('Die Auswahl enthält Aufgaben aus einem anderen Projekt.');
    }
    return $valid;
}

function api_jql_text(array $input): string
{
    $encoded = (string)($input['jql_b64'] ?? '');
    if ($encoded !== '') {
        $normalized = strtr($encoded, '-_', '+/');
        $normalized .= str_repeat('=', (4 - strlen($normalized) % 4) % 4);
        $decoded = base64_decode($normalized, true);
        if ($decoded !== false) {
            return trim($decoded);
        }
    }
    return trim((string)($input['jql'] ?? ''));
}

function api_priority(array $input): string
{
    $raw = $input['priority'] ?? 'normal';
    if (!is_string($raw) || !array_key_exists($raw, priorities())) {
        throw new InvalidArgumentException('Ungültige Priorität.');
    }
    return $raw;
}

/** Typ einer Aufgabe beim Anlegen/Ändern: Aufgabe oder Story. */
function api_issue_type(array $input, string $key = 'issue_type'): string
{
    $raw = $input[$key] ?? 'task';
    if ($raw === null || $raw === '') {
        return 'task';
    }
    if (!is_string($raw) || !in_array($raw, ['task', 'story'], true)) {
        throw new InvalidArgumentException('Ungültiger Aufgabentyp.');
    }
    return $raw;
}

function api_color(array $input): string
{
    $raw = $input['color'] ?? '';
    if (!is_hex_color($raw)) {
        throw new InvalidArgumentException('Ungültige Farbe.');
    }
    return $raw;
}

function api_optional_email(array $input): ?string
{
    $raw = $input['email'] ?? null;
    if ($raw === null) {
        return null;
    }
    if (!is_string($raw)) {
        throw new InvalidArgumentException('Ungültige E-Mail-Adresse.');
    }
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (mb_strlen($raw) > 190 || !filter_var($raw, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Ungültige E-Mail-Adresse.');
    }
    return $raw;
}

function api_png($raw): ?string
{
    if ($raw === null || $raw === '') {
        return null;
    }
    if (!is_string($raw)) {
        throw new InvalidArgumentException('Ungültiges Vorschaubild.');
    }
    if (strpos($raw, 'data:') === 0) {
        $comma = strpos($raw, ',');
        if ($comma === false) {
            throw new InvalidArgumentException('Ungültiges Vorschaubild.');
        }
        $raw = substr($raw, $comma + 1);
    }
    if (strlen($raw) > 4000000) {
        throw new InvalidArgumentException('Das Vorschaubild ist zu groß.');
    }
    $decoded = base64_decode($raw, true);
    if ($decoded === false || strlen($decoded) > 3000000) {
        throw new InvalidArgumentException('Ungültiges Vorschaubild.');
    }
    return $decoded;
}

function api_bucket(int $id): array
{
    $st = db()->prepare('SELECT * FROM buckets WHERE id = ? AND project_id = ?');
    $st->execute([$id, current_project_id()]);
    $bucket = $st->fetch();
    if (!$bucket) {
        throw new InvalidArgumentException('Spalte nicht gefunden.');
    }
    return $bucket;
}

function api_ticket(int $id): array
{
    $ticket = get_ticket($id, current_project_id());
    if (!$ticket) {
        throw new InvalidArgumentException('Karte nicht gefunden.');
    }
    return $ticket;
}

/** Der Zeicheneditor ist eine eigene Seite und nennt kein Projekt, deshalb zählt das der Aufgabe. */
function api_sketch_ticket(int $ticketId): void
{
    $ticket = get_ticket($ticketId);
    if (!$ticket || !can_access_project(current_user(), (int)$ticket['project_id'])) {
        throw new InvalidArgumentException('Karte nicht gefunden.');
    }
}

function api_file_list(int $ticketId): array
{
    $safeImages = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $out = [];
    foreach (ticket_files($ticketId) as $f) {
        $out[] = [
            'id' => (int)$f['id'],
            'name' => $f['name'],
            'size' => (int)$f['size'],
            'mime' => $f['mime'],
            'is_image' => in_array((string)$f['mime'], $safeImages, true),
            'url' => 'file.php?id=' . (int)$f['id'],
            'thumb' => is_file(image_thumb_path(file_storage_dir($ticketId) . '/' . $f['stored_name'])) ? 'file.php?id=' . (int)$f['id'] . '&thumb=1' : null,
            'user_id' => $f['user_id'] !== null ? (int)$f['user_id'] : null,
            'display_name' => $f['display_name'],
            'color' => $f['color'],
            'created_at' => $f['created_at'],
            'ago' => time_ago($f['created_at']),
        ];
    }
    return $out;
}

function api_user_row(int $id): array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        throw new InvalidArgumentException('Benutzer nicht gefunden.');
    }
    return $row;
}

function api_renumber_bucket(int $bucketId): void
{
    $st = db()->prepare('SELECT id FROM tickets WHERE bucket_id = ? ORDER BY position, id');
    $st->execute([$bucketId]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    $upd = db()->prepare('UPDATE tickets SET position = ? WHERE id = ?');
    $position = 10;
    foreach ($ids as $id) {
        $upd->execute([$position, (int)$id]);
        $position += 10;
    }
}

function api_handle(string $action, array $input, array $user): void
{
    switch ($action) {
        case 'ticket.get':
            $id = api_int($input, 'id');
            $ticket = api_ticket($id);

            $checklist = [];
            foreach (ticket_checklist($id) as $item) {
                $checklist[] = [
                    'id' => (int)$item['id'],
                    'text' => $item['text'],
                    'done' => (int)$item['done'],
                    'done_by' => $item['done_by'] !== null ? (int)$item['done_by'] : null,
                    'done_by_name' => $item['done_by_name'] ?? null,
                    'done_at' => $item['done_at'] ?? null,
                    'done_at_label' => !empty($item['done_at']) ? fmt_datetime($item['done_at']) : null,
                ];
            }

            $commentReactions = comment_reactions_for_ticket($id, (int)$user['id']);
            $comments = [];
            foreach (ticket_comments($id) as $comment) {
                $comments[] = [
                    'id' => (int)$comment['id'],
                    'text' => $comment['text'],
                    'html' => markdown_render((string)$comment['text']),
                    'edited_at' => $comment['edited_at'] ?? null,
                    'created_at' => $comment['created_at'],
                    'user_id' => $comment['user_id'] !== null ? (int)$comment['user_id'] : null,
                    'deleted' => !empty($comment['deleted_at']),
                    'display_name' => author_label($comment),
                    'color' => $comment['user_id'] === null ? '#8a8886' : $comment['color'],
                    'ago' => time_ago($comment['created_at']),
                    'parent_id' => !empty($comment['parent_id']) ? (int)$comment['parent_id'] : null,
                    'reactions' => $commentReactions[(int)$comment['id']] ?? [],
                ];
            }

            $users = [];
            foreach (project_users(current_project_id()) as $u) {
                $users[] = [
                    'id' => (int)$u['id'],
                    'username' => $u['username'],
                    'display_name' => $u['display_name'],
                    'color' => $u['color'],
                    'is_active' => (int)$u['is_active'],
                ];
            }

            $buckets = [];
            $taskCounts = [];
            $st = db()->prepare('SELECT t.bucket_id, COUNT(*) AS cnt FROM tickets t
                JOIN buckets b ON b.id = t.bucket_id
                WHERE t.is_epic = 0 AND t.archived_at IS NULL AND b.project_id = ?
                GROUP BY t.bucket_id');
            $st->execute([current_project_id()]);
            foreach ($st->fetchAll() as $countRow) {
                $taskCounts[(int)$countRow['bucket_id']] = (int)$countRow['cnt'];
            }
            foreach (get_buckets() as $b) {
                $buckets[] = [
                    'id' => (int)$b['id'],
                    'name' => $b['name'],
                    'color' => $b['color'],
                    'is_done' => (int)$b['is_done'],
                    'wip_limit' => (int)$b['wip_limit'],
                    'task_count' => $taskCounts[(int)$b['id']] ?? 0,
                ];
            }

            $labels = [];
            foreach (ticket_labels($id) as $l) {
                $labels[] = ['id' => (int)$l['id'], 'name' => $l['name'], 'color' => $l['color']];
            }
            $allLabels = [];
            foreach (labels_all() as $l) {
                $allLabels[] = ['id' => (int)$l['id'], 'name' => $l['name'], 'color' => $l['color']];
            }

            $epics = [];
            $st = db()->prepare('SELECT id, title FROM tickets WHERE is_epic = 1 AND project_id = ? AND archived_at IS NULL AND id <> ? ORDER BY title COLLATE DE');
            $st->execute([current_project_id(), $id]);
            foreach ($st->fetchAll() as $row) {
                $epics[] = ['id' => (int)$row['id'], 'title' => $row['title']];
            }

            $children = [];
            if ((int)$ticket['is_epic'] === 1) {
                foreach (ticket_children($id) as $child) {
                    $children[] = [
                        'id' => (int)$child['id'],
                        'key' => ticket_key((int)$child['id'], current_project_id()),
                        'title' => $child['title'],
                        'bucket_id' => (int)$child['bucket_id'],
                        'bucket_name' => $child['bucket_name'],
                        'bucket_color' => $child['bucket_color'],
                        'is_done' => (int)$child['is_done'],
                        'assignee_id' => $child['assignee_id'] !== null ? (int)$child['assignee_id'] : null,
                        'assignee_name' => $child['assignee_name'],
                        'assignee_color' => $child['assignee_color'],
                        'start_date' => $child['start_date'] ?? null,
                        'due_date' => $child['due_date'],
                    ];
                }
            }

            $depMap = function (array $rows): array {
                $out = [];
                foreach ($rows as $row) {
                    $out[] = [
                        'id' => (int)$row['id'],
                        'ticket_id' => (int)$row['ticket_id'],
                        'key' => ticket_key((int)$row['ticket_id'], (int)$row['project_id']),
                        'title' => $row['title'],
                        'bucket_name' => $row['bucket_name'],
                        'bucket_color' => $row['bucket_color'],
                        'is_done' => (int)$row['is_done'],
                        'assignee_name' => $row['assignee_name'],
                        'assignee_color' => $row['assignee_color'],
                    ];
                }
                return $out;
            };
            $deps = ticket_dependencies($id);

            $allTickets = [];
            $st = db()->prepare('SELECT t.id, t.title, t.is_epic, t.epic_id, t.bucket_id,
                    b.name AS bucket_name, b.color AS bucket_color, b.is_done
                FROM tickets t JOIN buckets b ON b.id = t.bucket_id
                WHERE t.project_id = ? AND t.archived_at IS NULL
                ORDER BY t.id');
            $st->execute([current_project_id()]);
            foreach ($st->fetchAll() as $row) {
                $allTickets[] = [
                    'id' => (int)$row['id'],
                    'key' => ticket_key((int)$row['id'], current_project_id()),
                    'title' => $row['title'],
                    'is_epic' => (int)$row['is_epic'],
                    'epic_id' => $row['epic_id'] !== null ? (int)$row['epic_id'] : null,
                    'bucket_id' => (int)$row['bucket_id'],
                    'bucket_name' => $row['bucket_name'],
                    'bucket_color' => $row['bucket_color'],
                    'is_done' => (int)$row['is_done'],
                ];
            }

            // seen schickt nur die Weboberfläche: Wer die Aufgabe offen hat, hat auch die Einträge dazu gelesen
            $seen = !empty($input['seen']);
            if ($seen) {
                db()->prepare('UPDATE notifications SET is_read = 1 WHERE ticket_id = ? AND user_id = ? AND is_read = 0')->execute([$id, (int)$user['id']]);
            }

            $repeatNext = repeat_follower($id);
            if ($repeatNext !== null && !can_access_project($user, (int)$repeatNext['project_id'])) {
                $repeatNext = null;
            }

            json_out([
                'ok' => true,
                'nav' => $seen ? nav_counts($user) : null,
                'ticket' => [
                    'id' => (int)$ticket['id'],
                    'key' => ticket_key((int)$ticket['id'], (int)$ticket['project_id']),
                    'bucket_id' => (int)$ticket['bucket_id'],
                    'title' => $ticket['title'],
                    'description' => $ticket['description'],
                    'summary' => $ticket['summary'],
                    'summary_html' => markdown_render((string)$ticket['summary']),
                    'priority' => $ticket['priority'],
                    'assignee_id' => $ticket['assignee_id'] !== null ? (int)$ticket['assignee_id'] : null,
                    'start_date' => $ticket['start_date'],
                    'due_date' => $ticket['due_date'],
                    'repeat' => repeat_value((string)$ticket['repeat_rule']),
                    'repeat_bucket_id' => (int)$ticket['repeat_bucket_id'],
                    'repeat_next' => $repeatNext === null ? null : [
                        'id' => (int)$repeatNext['id'],
                        'project_id' => (int)$repeatNext['project_id'],
                        'key' => $repeatNext['key'],
                        'due_date' => $repeatNext['due_date'],
                    ],
                    'created_at' => $ticket['created_at'],
                    'creator_name' => $ticket['creator_name'],
                    'requester_name' => $ticket['requester_name'],
                    'requester_email' => $ticket['requester_email'],
                    'is_epic' => (int)$ticket['is_epic'],
                    'issue_type' => (string)($ticket['issue_type'] ?? 'task'),
                    'type_label' => issue_type_label($ticket),
                    'archived_at' => $ticket['archived_at'] ?? null,
                    'epic_id' => $ticket['epic_id'] !== null ? (int)$ticket['epic_id'] : null,
                    'epic_title' => $ticket['epic_title'],
                    'watching' => is_watching($id, (int)$user['id']),
                    'watcher_count' => count(ticket_watchers($id)),
                    'my_rating' => user_rating($id, (int)$user['id']),
                    'rating' => rating_summary($id),
                ],
                'checklist' => $checklist,
                'comments' => $comments,
                'wiki_links' => wiki_ticket_links($id),
                'folio_search' => folio_configured() && folio_project_space(current_project()) !== '',
                'files' => api_file_list($id),
                'events' => ticket_events_list($id),
                'users' => $users,
                'buckets' => $buckets,
                'labels' => $labels,
                'all_labels' => $allLabels,
                'epics' => $epics,
                'children' => $children,
                'dependencies' => [
                    'depends_on' => $depMap($deps['depends_on']),
                    'blocks' => $depMap($deps['blocks']),
                ],
                'all_tickets' => $allTickets,
                'manual_rules' => array_values(array_map(static fn($r) => ['id' => (int)$r['id'], 'name' => (string)$r['name']],
                    array_filter(automation_rules(current_project_id(), true), static fn($r) => $r['trigger']['type'] === 'manual'))),
            ]);
            break;

        case 'ticket.create':
            $bucketId = api_int($input, 'bucket_id');
            $bucket = api_bucket($bucketId);
            $title = api_text($input, 'title', 1, 200);
            $description = api_optional_text($input, 'description', 10000);
            $summary = api_optional_text($input, 'summary', 20000);
            $mentionIds = array_values(array_unique(array_merge(
                mention_user_ids($description),
                mention_user_ids($summary)
            )));
            $priority = api_priority($input);
            $assigneeId = api_optional_user($input, 'assignee_id');
            $startDate = api_date($input, 'start_date');
            $dueDate = api_date($input, 'due_date');
            if ($startDate !== null && $dueDate !== null && $startDate > $dueDate) {
                throw new InvalidArgumentException('Das Startdatum darf nicht nach dem Fälligkeitsdatum liegen.');
            }
            $isEpic = !empty($input['is_epic']) ? 1 : 0;
            $issueType = $isEpic ? 'task' : api_issue_type($input);
            $repeat = $isEpic ? '' : repeat_rule($input['repeat'] ?? '');
            $epicId = null;
            $epic = null;
            if (!$isEpic && isset($input['epic_id']) && $input['epic_id'] !== '' && $input['epic_id'] !== null) {
                $epicId = api_int($input, 'epic_id');
                $epic = api_ticket($epicId);
                if ((int)$epic['is_epic'] !== 1) {
                    throw new InvalidArgumentException('Das gewählte Epic existiert nicht.');
                }
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $ticketId = ticket_insert((int)$bucket['project_id'], $bucketId, [
                    'title' => $title, 'description' => $description, 'summary' => $summary, 'priority' => $priority,
                    'assignee_id' => $assigneeId, 'due_date' => $dueDate, 'start_date' => $startDate, 'created_by' => (int)$user['id'],
                    'is_epic' => $isEpic, 'epic_id' => $epicId, 'issue_type' => $issueType,
                    'repeat_rule' => $repeat, 'repeat_bucket_id' => $repeat !== '' ? $bucketId : null,
                ]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            add_watcher($ticketId, (int)$user['id']);
            ticket_event_log($ticketId, (int)$user['id'], 'created');
            if ($epicId !== null && $epic) {
                ticket_event_log($ticketId, (int)$user['id'], 'update', 'epic', '', (string)$epic['title']);
            }
            if ($assigneeId !== null) {
                add_watcher($ticketId, $assigneeId);
                if ($assigneeId !== (int)$user['id']) {
                    notify_ticket_event($ticketId, (int)$user['id'], 'created', $isEpic === 1 ? 'Das Epic wurde erstellt und dir zugewiesen.' : 'Die Aufgabe wurde erstellt und dir zugewiesen.');
                }
            }
            if ($mentionIds) {
                notify_mention_users(
                    $ticketId,
                    (int)$user['id'],
                    $mentionIds,
                    trim($description . "\n\n" . $summary),
                    $assigneeId !== null ? [$assigneeId] : []
                );
            }

            json_out(['ok' => true, 'id' => $ticketId, 'key' => ticket_key($ticketId, (int)$bucket['project_id'])]);
            break;

        case 'ticket.update':
            $id = api_int($input, 'id');
            $ticket = api_ticket($id);
            $sets = [];
            $params = [];
            $changes = [];
            $events = [];
            $mentionIds = [];
            $descriptionText = '';
            $descriptionChanged = false;
            $summaryText = '';
            $summaryChanged = false;
            $summaryMentionIds = [];

            $startCheck = array_key_exists('start_date', $input) ? (string)(api_date($input, 'start_date') ?? '') : (string)($ticket['start_date'] ?? '');
            $dueCheck = array_key_exists('due_date', $input) ? (string)(api_date($input, 'due_date') ?? '') : (string)($ticket['due_date'] ?? '');
            if ($startCheck !== '' && $dueCheck !== '' && $startCheck > $dueCheck) {
                throw new InvalidArgumentException('Das Startdatum darf nicht nach dem Fälligkeitsdatum liegen.');
            }

            if (array_key_exists('title', $input)) {
                $newTitle = api_text($input, 'title', 1, 200);
                if ($newTitle !== (string)$ticket['title']) {
                    $changes[] = 'Titel';
                    $events[] = ['title', (string)$ticket['title'], $newTitle];
                }
                $sets[] = 'title = ?';
                $params[] = $newTitle;
            }
            if (array_key_exists('description', $input)) {
                $newDescription = api_optional_text($input, 'description', 10000);
                if ($newDescription !== (string)$ticket['description']) {
                    $changes[] = 'Kurzbeschreibung';
                    $events[] = ['description', null, null];
                    $mentionIds = mention_user_ids($newDescription);
                    $descriptionText = $newDescription;
                    $descriptionChanged = true;
                }
                $sets[] = 'description = ?';
                $params[] = $newDescription;
            }
            if (array_key_exists('summary', $input)) {
                $newSummary = api_optional_text($input, 'summary', 20000);
                if ($newSummary !== (string)$ticket['summary']) {
                    $changes[] = 'Zusammenfassung';
                    $events[] = ['summary', null, null];
                    $summaryMentionIds = mention_user_ids($newSummary);
                    $mentionIds = array_values(array_unique(array_merge($mentionIds, $summaryMentionIds)));
                    $summaryText = $newSummary;
                    $summaryChanged = true;
                }
                $sets[] = 'summary = ?';
                $params[] = $newSummary;
            }
            if (array_key_exists('priority', $input)) {
                $newPriority = api_priority($input);
                if ($newPriority !== (string)$ticket['priority']) {
                    $changes[] = 'Priorität';
                    $labels = priorities();
                    $events[] = ['priority', $labels[$ticket['priority']] ?? $ticket['priority'], $labels[$newPriority] ?? $newPriority];
                }
                $sets[] = 'priority = ?';
                $params[] = $newPriority;
            }
            if (array_key_exists('issue_type', $input)) {
                if ((int)$ticket['is_epic'] === 1) {
                    throw new InvalidArgumentException('Ein Epic bleibt ein Epic.');
                }
                $newType = api_issue_type($input);
                $oldType = (string)($ticket['issue_type'] ?? 'task');
                if ($newType !== $oldType) {
                    $typeLabels = issue_types();
                    $changes[] = 'Typ';
                    $events[] = ['issue_type', $typeLabels[$oldType] ?? $oldType, $typeLabels[$newType] ?? $newType];
                }
                $sets[] = 'issue_type = ?';
                $params[] = $newType;
            }
            if (array_key_exists('assignee_id', $input)) {
                $oldAssignee = $ticket['assignee_id'] !== null ? (int)$ticket['assignee_id'] : null;
                $newAssignee = api_optional_user($input, 'assignee_id');
                if ($newAssignee !== $oldAssignee) {
                    $changes[] = 'Zuweisung';
                    $oldUser = $oldAssignee !== null ? get_user_by_id($oldAssignee) : null;
                    $newUser = $newAssignee !== null ? get_user_by_id($newAssignee) : null;
                    $events[] = ['assignee', $oldUser ? $oldUser['display_name'] : '', $newUser ? $newUser['display_name'] : ''];
                    if ($newAssignee !== null) {
                        add_watcher($id, $newAssignee);
                    }
                }
                $sets[] = 'assignee_id = ?';
                $params[] = $newAssignee;
            }
            if (array_key_exists('start_date', $input)) {
                $newStart = api_date($input, 'start_date');
                if ((string)($newStart ?? '') !== (string)($ticket['start_date'] ?? '')) {
                    $changes[] = 'Startdatum';
                    $events[] = ['start_date', (string)($ticket['start_date'] ?? ''), $newStart];
                }
                $sets[] = 'start_date = ?';
                $params[] = $newStart;
            }
            if (array_key_exists('due_date', $input)) {
                $newDue = api_date($input, 'due_date');
                if ((string)($newDue ?? '') !== (string)($ticket['due_date'] ?? '')) {
                    $changes[] = 'Fälligkeitsdatum';
                    $events[] = ['due_date', $ticket['due_date'], $newDue];
                }
                $sets[] = 'due_date = ?';
                $params[] = $newDue;
            }
            if (array_key_exists('repeat', $input)) {
                $newRepeat = repeat_rule($input['repeat']);
                $oldRepeat = (string)$ticket['repeat_rule'];
                if ($newRepeat !== repeat_value($oldRepeat)) {
                    if ($newRepeat !== '' && (int)$ticket['is_epic'] === 1) {
                        throw new InvalidArgumentException('Ein Epic kann sich nicht wiederholen.');
                    }
                    $follower = $newRepeat !== '' ? repeat_follower($id) : null;
                    if ($follower !== null) {
                        throw new InvalidArgumentException('Die nächste Aufgabe gibt es schon: ' . $follower['key'] . '. Dort lässt sich die Wiederholung ändern.');
                    }
                    $changes[] = 'Wiederholung';
                    $events[] = ['repeat', repeat_label($oldRepeat), repeat_label($newRepeat)];
                    $sets[] = 'repeat_rule = ?';
                    $params[] = $newRepeat;
                    if ($oldRepeat === '') {
                        // Die nächste beginnt dort, wo diese beim Einschalten steht
                        $sets[] = 'repeat_bucket_id = ?';
                        $params[] = (int)$ticket['bucket_id'];
                    }
                }
            }
            if (array_key_exists('repeat_bucket_id', $input)) {
                $sets[] = 'repeat_bucket_id = ?';
                $params[] = (int)api_bucket(api_int($input, 'repeat_bucket_id'))['id'];
            }
            if (array_key_exists('bucket_id', $input)) {
                $bucketId = api_int($input, 'bucket_id');
                $newBucket = api_bucket($bucketId);
                if ($bucketId !== (int)$ticket['bucket_id']) {
                    $changes[] = 'Status';
                    $oldBucket = api_bucket((int)$ticket['bucket_id']);
                    $events[] = ['bucket', $oldBucket['name'], $newBucket['name']];
                    $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM tickets WHERE bucket_id = ?');
                    $st->execute([$bucketId]);
                    $sets[] = 'bucket_id = ?';
                    $params[] = $bucketId;
                    $sets[] = 'position = ?';
                    $params[] = (int)$st->fetchColumn();
                }
            }
            if (array_key_exists('epic_id', $input)) {
                $oldEpicId = $ticket['epic_id'] !== null ? (int)$ticket['epic_id'] : null;
                $newEpicId = null;
                $newEpicTitle = '';
                if ($input['epic_id'] !== null && $input['epic_id'] !== '' && $input['epic_id'] !== 0) {
                    $newEpicId = api_int($input, 'epic_id');
                    if ((int)$ticket['is_epic'] === 1) {
                        throw new InvalidArgumentException('Ein Epic kann keinem Epic zugeordnet werden.');
                    }
                    $epic = api_ticket($newEpicId);
                    if ((int)$epic['is_epic'] !== 1) {
                        throw new InvalidArgumentException('Das gewählte Epic existiert nicht.');
                    }
                    $newEpicTitle = (string)$epic['title'];
                }
                if ($newEpicId !== $oldEpicId) {
                    $changes[] = 'Epic';
                    $events[] = ['epic', (string)($ticket['epic_title'] ?? ''), $newEpicTitle];
                }
                $sets[] = 'epic_id = ?';
                $params[] = $newEpicId;
            }

            if ($sets) {
                $sets[] = 'updated_at = ?';
                $params[] = date('Y-m-d H:i:s');
                $params[] = $id;
                $st = db()->prepare('UPDATE tickets SET ' . implode(', ', $sets) . ' WHERE id = ?');
                $st->execute($params);
            }

            if ($changes) {
                $notifyDetail = 'Geändert: ' . implode(', ', $changes) . '.';
                if ($summaryChanged && $summaryMentionIds) {
                    $notifyDetail = 'Zusammenfassung: ' . mb_substr($summaryText, 0, 400);
                } elseif ($descriptionText !== '' && $mentionIds) {
                    $notifyDetail = 'Kurzbeschreibung: ' . mb_substr($descriptionText, 0, 400);
                }
                notify_ticket_event($id, (int)$user['id'], 'update', $notifyDetail, $mentionIds);
            }
            foreach ($events as $ev) {
                ticket_event_log($id, (int)$user['id'], 'update', $ev[0], $ev[1], $ev[2]);
            }
            $finalSummary = $summaryChanged ? $summaryText : (string)$ticket['summary'];
            json_out(['ok' => true, 'summary_html' => markdown_render($finalSummary)]);
            break;

        case 'bulk.update':
            $ids = bulk_ticket_ids($input);
            $rawFields = $input['fields'] ?? [];
            if (!is_array($rawFields)) {
                throw new InvalidArgumentException('Ungültige Felder.');
            }
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $st = db()->prepare('SELECT t.*, b.name AS bucket_name, u.display_name AS assignee_name, ep.title AS epic_title
                FROM tickets t
                JOIN buckets b ON b.id = t.bucket_id
                LEFT JOIN users u ON u.id = t.assignee_id
                LEFT JOIN tickets ep ON ep.id = t.epic_id
                WHERE t.id IN (' . $placeholders . ')');
            $st->execute($ids);
            $ticketRows = $st->fetchAll();
            if (count($ticketRows) !== count($ids)) {
                throw new InvalidArgumentException('Mindestens eine Aufgabe wurde nicht gefunden.');
            }
            $ticketsById = [];
            foreach ($ticketRows as $ticketRow) {
                $ticketsById[(int)$ticketRow['id']] = $ticketRow;
            }

            $changes = [];
            $meta = [];
            if (array_key_exists('bucket_id', $rawFields) && $rawFields['bucket_id'] !== '' && $rawFields['bucket_id'] !== null) {
                $bucketId = (int)$rawFields['bucket_id'];
                $bucket = api_bucket($bucketId);
                $changes['bucket_id'] = $bucketId;
                $meta['bucket'] = (string)$bucket['name'];
            }
            if (array_key_exists('assignee_id', $rawFields)) {
                $rawAssignee = $rawFields['assignee_id'];
                if ($rawAssignee === null || $rawAssignee === '' || $rawAssignee === 0 || $rawAssignee === '0' || $rawAssignee === 'none') {
                    $changes['assignee_id'] = null;
                    $meta['assignee'] = null;
                } else {
                    $assigneeId = api_optional_user(['assignee_id' => $rawAssignee], 'assignee_id');
                    $changes['assignee_id'] = $assigneeId;
                    $assigneeUser = $assigneeId !== null ? get_user_by_id($assigneeId) : null;
                    $meta['assignee'] = $assigneeUser ? (string)$assigneeUser['display_name'] : null;
                }
            }
            if (array_key_exists('priority', $rawFields) && $rawFields['priority'] !== '' && $rawFields['priority'] !== null) {
                $priority = api_priority(['priority' => (string)$rawFields['priority']]);
                $changes['priority'] = $priority;
                $meta['priority'] = (string)(priorities()[$priority] ?? $priority);
            }
            if (array_key_exists('start_date', $rawFields)) {
                $changes['start_date'] = api_date(['start_date' => $rawFields['start_date']], 'start_date');
            }
            if (array_key_exists('due_date', $rawFields)) {
                $changes['due_date'] = api_date(['due_date' => $rawFields['due_date']], 'due_date');
            }
            if (array_key_exists('epic_id', $rawFields)) {
                $rawEpic = $rawFields['epic_id'];
                if ($rawEpic === null || $rawEpic === '' || $rawEpic === 0 || $rawEpic === '0' || $rawEpic === 'none') {
                    $changes['epic_id'] = null;
                    $meta['epic'] = null;
                } else {
                    $epicId = (int)$rawEpic;
                    $epic = api_ticket($epicId);
                    if ((int)$epic['is_epic'] !== 1) {
                        throw new InvalidArgumentException('Das gewählte Epic existiert nicht.');
                    }
                    $changes['epic_id'] = $epicId;
                    $meta['epic'] = (string)$epic['title'];
                }
            }

            $rawAddLabels = $input['add_label_ids'] ?? [];
            $rawRemoveLabels = $input['remove_label_ids'] ?? [];
            if (!is_array($rawAddLabels) || !is_array($rawRemoveLabels)) {
                throw new InvalidArgumentException('Ungültige Labels.');
            }
            $addLabelIds = [];
            $removeLabelIds = [];
            foreach ($rawAddLabels as $rawLabel) {
                $labelId = (int)$rawLabel;
                if ($labelId > 0) {
                    $addLabelIds[$labelId] = $labelId;
                }
            }
            foreach ($rawRemoveLabels as $rawLabel) {
                $labelId = (int)$rawLabel;
                if ($labelId > 0) {
                    $removeLabelIds[$labelId] = $labelId;
                }
            }
            $allLabelIds = array_values(array_unique(array_merge(array_values($addLabelIds), array_values($removeLabelIds))));
            if ($allLabelIds) {
                $labelPlaceholders = implode(',', array_fill(0, count($allLabelIds), '?'));
                $st = db()->prepare('SELECT id FROM labels WHERE project_id = ? AND id IN (' . $labelPlaceholders . ')');
                $st->execute(array_merge([current_project_id()], $allLabelIds));
                if (count($st->fetchAll(PDO::FETCH_COLUMN)) !== count($allLabelIds)) {
                    throw new InvalidArgumentException('Unbekanntes Label.');
                }
            }
            if (!$changes && !$addLabelIds && !$removeLabelIds) {
                throw new InvalidArgumentException('Keine Änderung angegeben.');
            }

            $now = date('Y-m-d H:i:s');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $updated = 0;
                $insertLabel = $pdo->prepare('INSERT OR IGNORE INTO ticket_labels (ticket_id, label_id) VALUES (?, ?)');
                $deleteLabel = $pdo->prepare('DELETE FROM ticket_labels WHERE ticket_id = ? AND label_id = ?');
                foreach ($ids as $id) {
                    $ticket = $ticketsById[$id];
                    $ticketChanges = $changes;
            $checkStart = array_key_exists('start_date', $ticketChanges) ? (string)$ticketChanges['start_date'] : (string)($ticket['start_date'] ?? '');
            $checkDue = array_key_exists('due_date', $ticketChanges) ? (string)$ticketChanges['due_date'] : (string)($ticket['due_date'] ?? '');
            if ($checkStart !== '' && $checkDue !== '' && $checkStart > $checkDue) {
                throw new InvalidArgumentException('Das Startdatum darf nicht nach dem Fälligkeitsdatum liegen.');
            }
                    if (array_key_exists('epic_id', $ticketChanges)
                        && ((int)$ticket['is_epic'] === 1 || (int)$ticketChanges['epic_id'] === $id)) {
                        unset($ticketChanges['epic_id']);
                    }

                    // neue Spalte: unten anhängen statt die alte Position mitzunehmen
                    if (array_key_exists('bucket_id', $ticketChanges)
                        && (int)$ticket['bucket_id'] !== (int)$ticketChanges['bucket_id']) {
                        $posSt = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM tickets WHERE bucket_id = ?');
                        $posSt->execute([(int)$ticketChanges['bucket_id']]);
                        $ticketChanges['position'] = (int)$posSt->fetchColumn();
                    } elseif (array_key_exists('bucket_id', $ticketChanges)) {
                        unset($ticketChanges['bucket_id']);
                    }

                    $sets = [];
                    $params = [];
                    foreach ($ticketChanges as $field => $value) {
                        $sets[] = $field . ' = ?';
                        $params[] = $value;
                    }

                    $labelChanged = false;
                    foreach ($removeLabelIds as $labelId) {
                        $deleteLabel->execute([$id, $labelId]);
                        if ($deleteLabel->rowCount() > 0) {
                            $labelChanged = true;
                        }
                    }
                    foreach ($addLabelIds as $labelId) {
                        $insertLabel->execute([$id, $labelId]);
                        if ($insertLabel->rowCount() > 0) {
                            $labelChanged = true;
                        }
                    }
                    if (!$sets && !$labelChanged) {
                        continue;
                    }

                    $sets[] = 'updated_at = ?';
                    $params[] = $now;
                    $params[] = $id;
                    $st = $pdo->prepare('UPDATE tickets SET ' . implode(', ', $sets) . ' WHERE id = ?');
                    $st->execute($params);
                    $updated++;

                    if (array_key_exists('bucket_id', $ticketChanges) && (int)$ticket['bucket_id'] !== (int)$ticketChanges['bucket_id']) {
                        ticket_event_log($id, (int)$user['id'], 'update', 'bucket', (string)$ticket['bucket_name'], (string)($meta['bucket'] ?? ''));
                    }
                    if (array_key_exists('assignee_id', $ticketChanges)
                        && (int)($ticket['assignee_id'] ?? 0) !== (int)($ticketChanges['assignee_id'] ?? 0)) {
                        $oldAssigneeName = (string)($ticket['assignee_name'] ?? '');
                        $newAssigneeName = (string)($meta['assignee'] ?? '');
                        ticket_event_log($id, (int)$user['id'], 'update', 'assignee', $oldAssigneeName, $newAssigneeName);
                        if (!empty($ticketChanges['assignee_id'])) {
                            $newAssigneeId = (int)$ticketChanges['assignee_id'];
                            add_watcher($id, $newAssigneeId);
                            if ($newAssigneeId !== (int)$user['id']) {
                                $isEpic = (int)$ticket['is_epic'] === 1;
                                notification_add(
                                    $newAssigneeId,
                                    $id,
                                    (int)$user['id'],
                                    'assigned',
                                    (string)$user['display_name'] . ' hat dir ' . ($isEpic ? 'das Epic' : 'die Aufgabe') . ' "' . (string)$ticket['title'] . '" zugewiesen.'
                                );
                            }
                        }
                    }
                    if (array_key_exists('priority', $ticketChanges) && (string)$ticket['priority'] !== (string)$ticketChanges['priority']) {
                        $priorityLabels = priorities();
                        ticket_event_log(
                            $id,
                            (int)$user['id'],
                            'update',
                            'priority',
                            (string)($priorityLabels[$ticket['priority']] ?? $ticket['priority']),
                            (string)($priorityLabels[$ticketChanges['priority']] ?? $ticketChanges['priority'])
                        );
                    }
                    if (array_key_exists('start_date', $ticketChanges)
                        && (string)($ticket['start_date'] ?? '') !== (string)($ticketChanges['start_date'] ?? '')) {
                        ticket_event_log($id, (int)$user['id'], 'update', 'start_date', (string)($ticket['start_date'] ?? ''), (string)($ticketChanges['start_date'] ?? ''));
                    }
                    if (array_key_exists('due_date', $ticketChanges)
                        && (string)($ticket['due_date'] ?? '') !== (string)($ticketChanges['due_date'] ?? '')) {
                        ticket_event_log($id, (int)$user['id'], 'update', 'due_date', (string)($ticket['due_date'] ?? ''), (string)($ticketChanges['due_date'] ?? ''));
                    }
                    if (array_key_exists('epic_id', $ticketChanges)
                        && (int)($ticket['epic_id'] ?? 0) !== (int)($ticketChanges['epic_id'] ?? 0)) {
                        ticket_event_log($id, (int)$user['id'], 'update', 'epic', (string)($ticket['epic_title'] ?? ''), (string)($meta['epic'] ?? ''));
                    }
                    if ($labelChanged) {
                        $newLabelNames = [];
                        foreach (ticket_labels($id) as $labelRow) {
                            $newLabelNames[] = (string)$labelRow['name'];
                        }
                        ticket_event_log($id, (int)$user['id'], 'update', 'labels', null, implode(', ', $newLabelNames));
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_out(['ok' => true, 'updated' => $updated]);
            break;

        case 'bulk.delete':
            if (!is_project_admin($user, current_project_id())) {
                throw new InvalidArgumentException('Nur Projekt-Admins können mehrere Aufgaben löschen.');
            }
            $ids = bulk_ticket_ids($input);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $st = db()->prepare('DELETE FROM tickets WHERE id IN (' . $placeholders . ')');
            $st->execute($ids);
            $deleted = $st->rowCount();
            foreach ($ids as $deletedId) {
                remove_tree(file_storage_dir((int)$deletedId));
            }
            json_out(['ok' => true, 'deleted' => $deleted]);
            break;

        case 'filter.save':
            $filterId = isset($input['id']) ? (int)$input['id'] : 0;
            $name = trim((string)($input['name'] ?? ''));
            $jqlText = api_jql_text($input);
            if ($name === '' || mb_strlen($name) > 60) {
                throw new InvalidArgumentException('Bitte einen Filternamen angeben (max. 60 Zeichen).');
            }
            if ($jqlText === '' || mb_strlen($jqlText) > 2000) {
                throw new InvalidArgumentException('Bitte eine JQL-Abfrage angeben (max. 2000 Zeichen).');
            }
            try {
                jql_parse($jqlText, board_filter_context((int)$user['id']));
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException('JQL: ' . $e->getMessage());
            }
            $now = date('Y-m-d H:i:s');
            $projectId = current_project_id();
            if ($filterId > 0) {
                $st = db()->prepare('SELECT id FROM board_filters WHERE id = ? AND project_id = ?');
                $st->execute([$filterId, $projectId]);
                if (!$st->fetchColumn()) {
                    throw new InvalidArgumentException('Filter nicht gefunden.');
                }
                $st = db()->prepare('UPDATE board_filters SET name = ?, jql = ?, updated_at = ? WHERE id = ? AND project_id = ?');
                $st->execute([$name, $jqlText, $now, $filterId, $projectId]);
                json_out(['ok' => true, 'id' => $filterId]);
            }
            $st = db()->prepare('SELECT COUNT(*) FROM board_filters WHERE project_id = ?');
            $st->execute([$projectId]);
            $filterCount = (int)$st->fetchColumn();
            if ($filterCount >= 30) {
                throw new InvalidArgumentException('Höchstens 30 Filter.');
            }
            $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM board_filters WHERE project_id = ?');
            $st->execute([$projectId]);
            $position = (int)$st->fetchColumn();
            $st = db()->prepare('INSERT INTO board_filters (project_id, name, jql, position, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$projectId, $name, $jqlText, $position, (int)$user['id'], $now, $now]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
            break;

        case 'lane.save':
            $laneId = isset($input['id']) ? (int)$input['id'] : 0;
            $name = trim((string)($input['name'] ?? ''));
            $jqlText = api_jql_text($input);
            if ($name === '' || mb_strlen($name) > 60) {
                throw new InvalidArgumentException('Bitte einen Zeilennamen angeben (max. 60 Zeichen).');
            }
            if ($jqlText === '' || mb_strlen($jqlText) > 2000) {
                throw new InvalidArgumentException('Bitte eine JQL-Abfrage angeben (max. 2000 Zeichen).');
            }
            try {
                jql_parse($jqlText, board_filter_context((int)$user['id']));
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException('JQL: ' . $e->getMessage());
            }
            $now = date('Y-m-d H:i:s');
            $projectId = current_project_id();
            if ($laneId > 0) {
                $st = db()->prepare('UPDATE board_lanes SET name = ?, jql = ?, updated_at = ? WHERE id = ? AND project_id = ?');
                $st->execute([$name, $jqlText, $now, $laneId, $projectId]);
                if ($st->rowCount() === 0) {
                    throw new InvalidArgumentException('Zeile nicht gefunden.');
                }
                json_out(['ok' => true, 'id' => $laneId]);
            }
            $st = db()->prepare('SELECT COUNT(*), COALESCE(MAX(position), 0) FROM board_lanes WHERE project_id = ?');
            $st->execute([$projectId]);
            [$laneCount, $maxPos] = $st->fetch(PDO::FETCH_NUM);
            if ((int)$laneCount >= 20) {
                throw new InvalidArgumentException('Höchstens 20 eigene Zeilen.');
            }
            $st = db()->prepare('INSERT INTO board_lanes (project_id, name, jql, position, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$projectId, $name, $jqlText, (int)$maxPos + 10, (int)$user['id'], $now, $now]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
            break;

        case 'lane.delete':
            $st = db()->prepare('DELETE FROM board_lanes WHERE id = ? AND project_id = ?');
            $st->execute([(int)($input['id'] ?? 0), current_project_id()]);
            json_out(['ok' => true]);
            break;

        case 'lane.move':
            // Reihenfolge: Zeile eine Position nach oben oder unten
            $laneId = (int)($input['id'] ?? 0);
            $dirUp = !empty($input['up']);
            $rows = board_lanes_all();
            $ids = array_map(function ($r) { return (int)$r['id']; }, $rows);
            $pos = array_search($laneId, $ids, true);
            if ($pos === false) {
                throw new InvalidArgumentException('Zeile nicht gefunden.');
            }
            $swap = $dirUp ? $pos - 1 : $pos + 1;
            if ($swap >= 0 && $swap < count($ids)) {
                [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];
                $up = db()->prepare('UPDATE board_lanes SET position = ? WHERE id = ?');
                foreach ($ids as $i => $id) {
                    $up->execute([($i + 1) * 10, $id]);
                }
            }
            json_out(['ok' => true]);
            break;

        case 'filter.delete':
            $filterId = (int)($input['id'] ?? 0);
            if ($filterId <= 0) {
                throw new InvalidArgumentException('Filter nicht gefunden.');
            }
            $st = db()->prepare('DELETE FROM board_filters WHERE id = ? AND project_id = ?');
            $st->execute([$filterId, current_project_id()]);
            if ($st->rowCount() === 0) {
                throw new InvalidArgumentException('Filter nicht gefunden.');
            }
            json_out(['ok' => true]);
            break;

        case 'saved_search.save':
            $name = trim((string)($input['name'] ?? ''));
            $jqlText = api_jql_text($input);
            if ($name === '' || mb_strlen($name) > 80) {
                throw new InvalidArgumentException('Bitte einen Namen angeben (max. 80 Zeichen).');
            }
            if ($jqlText === '' || mb_strlen($jqlText) > 2000) {
                throw new InvalidArgumentException('Bitte eine JQL-Abfrage angeben (max. 2000 Zeichen).');
            }
            try {
                jql_parse($jqlText, board_filter_context((int)$user['id']));
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException('JQL: ' . $e->getMessage());
            }
            $countStmt = db()->prepare('SELECT COUNT(*) FROM saved_searches WHERE project_id = ?');
            $countStmt->execute([current_project_id()]);
            $count = (int)$countStmt->fetchColumn();
            if ($count >= 100) {
                throw new InvalidArgumentException('Höchstens 100 gespeicherte Suchen.');
            }
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO saved_searches (project_id, name, jql, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([current_project_id(), $name, $jqlText, (int)$user['id'], $now, $now]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
            break;

        case 'saved_search.delete':
            $savedSearchId = (int)($input['id'] ?? 0);
            if ($savedSearchId <= 0) {
                throw new InvalidArgumentException('Gespeicherte Suche nicht gefunden.');
            }
            $st = db()->prepare('DELETE FROM saved_searches WHERE id = ? AND project_id = ?');
            $st->execute([$savedSearchId, current_project_id()]);
            if ($st->rowCount() === 0) {
                throw new InvalidArgumentException('Gespeicherte Suche nicht gefunden.');
            }
            json_out(['ok' => true]);
            break;

        case 'ticket.move':
            $id = api_int($input, 'id');
            $bucketId = api_int($input, 'bucket_id');
            $newBucket = api_bucket($bucketId);
            $moveTicket = api_ticket($id);
            if ((int)$moveTicket['bucket_id'] !== $bucketId) {
                $oldBucket = api_bucket((int)$moveTicket['bucket_id']);
                ticket_event_log($id, (int)$user['id'], 'update', 'bucket', $oldBucket['name'], $newBucket['name']);
            }

            $beforeId = null;
            if (isset($input['before_id']) && $input['before_id'] !== '' && $input['before_id'] !== null) {
                $beforeId = api_int($input, 'before_id');
            }

            // Alter Platz für „Rückgängig“: vor welcher Karte stand sie?
            $oldPosition = (int)$moveTicket['position'];
            $st = db()->prepare('SELECT id FROM tickets WHERE bucket_id = ? AND id <> ? AND archived_at IS NULL
                AND (position > ? OR (position = ? AND id > ?)) ORDER BY position, id LIMIT 1');
            $st->execute([(int)$moveTicket['bucket_id'], $id, $oldPosition, $oldPosition, $id]);
            $oldNext = (int)$st->fetchColumn();

            $st = db()->prepare('SELECT id, position FROM tickets WHERE bucket_id = ? AND id <> ? ORDER BY position, id');
            $st->execute([$bucketId, $id]);
            $positions = array_map('intval', $st->fetchAll(PDO::FETCH_KEY_PAIR));
            $ids = array_keys($positions);

            $index = $beforeId !== null ? array_search($beforeId, $ids, true) : false;
            if ($index === false) {
                $ids[] = $id;
            } else {
                array_splice($ids, $index, 0, [$id]);
            }

            // Geändert ist nur die verschobene Karte, die anderen rücken bloß nach
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $move = $pdo->prepare('UPDATE tickets SET bucket_id = ?, position = ?, updated_at = ? WHERE id = ?');
                $shift = $pdo->prepare('UPDATE tickets SET position = ? WHERE id = ?');
                foreach ($ids as $i => $ticketId) {
                    $position = ($i + 1) * 10;
                    if ($ticketId === $id) {
                        $move->execute([$bucketId, $position, date('Y-m-d H:i:s'), $id]);
                    } elseif ($positions[$ticketId] !== $position) {
                        $shift->execute([$position, $ticketId]);
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_out(['ok' => true, 'before' => ['bucket_id' => (int)$moveTicket['bucket_id'], 'before_id' => $oldNext ?: null]]);
            break;

        case 'ticket.watch':
            $id = api_int($input, 'id');
            api_ticket($id);
            $watch = !empty($input['watch']);
            if ($watch) {
                add_watcher($id, (int)$user['id']);
            } else {
                remove_watcher($id, (int)$user['id']);
            }
            json_out(['ok' => true, 'watching' => $watch]);
            break;

        case 'ticket.archive':
        case 'ticket.restore':
            $id = api_int($input, 'id');
            $archiveTicket = api_ticket($id);
            $archive = $action === 'ticket.archive';
            $now = date('Y-m-d H:i:s');
            if ($archive) {
                $st = db()->prepare('UPDATE tickets SET archived_at = ?, archived_by = ?, updated_at = ? WHERE id = ? AND archived_at IS NULL');
                $st->execute([$now, (int)$user['id'], $now, $id]);
            } else {
                $st = db()->prepare('UPDATE tickets SET archived_at = NULL, archived_by = NULL, updated_at = ? WHERE id = ?');
                $st->execute([$now, $id]);
            }
            if ($st->rowCount() > 0) {
                ticket_event_log($id, (int)$user['id'], $archive ? 'archived' : 'restored');
            }
            json_out(['ok' => true, 'archived' => $archive]);
            break;

        case 'bulk.move':
            $ids = bulk_ticket_ids($input);
            $targetProjectId = api_int($input, 'project_id');
            if ($targetProjectId === current_project_id()) {
                throw new InvalidArgumentException('Die Aufgaben sind schon in diesem Projekt.');
            }
            if (!can_access_project($user, $targetProjectId)) {
                throw new InvalidArgumentException('Auf das Zielprojekt hast du keinen Zugriff.');
            }
            $moved = tickets_move_to_project($ids, $targetProjectId, (int)$user['id']);
            json_out(['ok' => true, 'moved' => count($moved), 'tickets' => $moved, 'project_id' => $targetProjectId]);
            break;

        case 'bulk.archive':
            $ids = bulk_ticket_ids($input);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('SELECT id FROM tickets WHERE archived_at IS NULL AND id IN (' . $placeholders . ')');
            $st->execute($ids);
            $toArchive = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
            if ($toArchive) {
                $upd = db()->prepare('UPDATE tickets SET archived_at = ?, archived_by = ?, updated_at = ? WHERE id = ?');
                foreach ($toArchive as $archiveId) {
                    $upd->execute([$now, (int)$user['id'], $now, $archiveId]);
                    ticket_event_log($archiveId, (int)$user['id'], 'archived');
                }
            }
            json_out(['ok' => true, 'archived' => count($toArchive)]);
            break;

        case 'ticket.delete':
            $id = api_int($input, 'id');
            $deleteTicket = api_ticket($id);
            $isCreator = $deleteTicket['created_by'] !== null && (int)$deleteTicket['created_by'] === (int)$user['id'];
            if (!$isCreator && !is_project_admin($user, current_project_id())) {
                throw new InvalidArgumentException('Löschen dürfen nur die Person, die die Karte angelegt hat, und Projekt-Admins.');
            }
            $st = db()->prepare('DELETE FROM tickets WHERE id = ?');
            $st->execute([$id]);
            remove_tree(file_storage_dir($id));
            json_out(['ok' => true]);
            break;

        case 'search.quick':
            json_out(['ok' => true, 'tickets' => quick_search(api_text($input, 'q', 1, 200))]);
            break;

        case 'notification.read':
            $st = db()->prepare('UPDATE notifications SET is_read = ? WHERE id = ? AND user_id = ?');
            $st->execute([empty($input['read']) ? 0 : 1, api_int($input, 'id'), (int)$user['id']]);
            json_out(['ok' => true, 'nav' => nav_counts($user)]);
            break;

        case 'notification.read_all':
            $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
            $st->execute([(int)$user['id']]);
            json_out(['ok' => true, 'nav' => nav_counts($user)]);
            break;

        case 'label.create':
            $name = api_text($input, 'name', 1, 40);
            $color = api_color($input);
            $st = db()->prepare('SELECT 1 FROM labels WHERE name = ? COLLATE NOCASE AND project_id = ?');
            $st->execute([$name, current_project_id()]);
            if ($st->fetchColumn()) {
                throw new InvalidArgumentException('Dieses Label gibt es schon.');
            }
            $st = db()->prepare('INSERT INTO labels (project_id, name, color, created_at) VALUES (?, ?, ?, ?)');
            $st->execute([current_project_id(), $name, $color, date('Y-m-d H:i:s')]);
            json_out([
                'ok' => true,
                'label' => [
                    'id' => (int)db()->lastInsertId(),
                    'name' => $name,
                    'color' => $color,
                    'usage_count' => 0,
                ],
            ]);
            break;

        case 'label.update':
            api_require_project_admin($user);
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT * FROM labels WHERE id = ? AND project_id = ?');
            $st->execute([$id, current_project_id()]);
            $label = $st->fetch();
            if (!$label) {
                throw new InvalidArgumentException('Label nicht gefunden.');
            }
            $name = array_key_exists('name', $input) ? api_text($input, 'name', 1, 40) : (string)$label['name'];
            $color = array_key_exists('color', $input) ? api_color($input) : (string)$label['color'];
            $st = db()->prepare('SELECT 1 FROM labels WHERE name = ? COLLATE NOCASE AND id <> ? AND project_id = ?');
            $st->execute([$name, $id, current_project_id()]);
            if ($st->fetchColumn()) {
                throw new InvalidArgumentException('Dieses Label gibt es schon.');
            }
            $st = db()->prepare('UPDATE labels SET name = ?, color = ? WHERE id = ? AND project_id = ?');
            $st->execute([$name, $color, $id, current_project_id()]);
            json_out(['ok' => true]);
            break;

        case 'label.delete':
            api_require_project_admin($user);
            $id = api_int($input, 'id');
            $st = db()->prepare('DELETE FROM labels WHERE id = ? AND project_id = ?');
            $st->execute([$id, current_project_id()]);
            json_out(['ok' => true]);
            break;

        case 'ticket.labels.set':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $rawLabels = $input['label_ids'] ?? [];
            if (!is_array($rawLabels)) {
                throw new InvalidArgumentException('Ungültige Labels.');
            }
            $labelIds = [];
            foreach ($rawLabels as $rawLabel) {
                $labelId = (int)$rawLabel;
                if ($labelId > 0) {
                    $labelIds[$labelId] = $labelId;
                }
            }
            $labelIds = array_values($labelIds);
            if ($labelIds) {
                $placeholders = implode(',', array_fill(0, count($labelIds), '?'));
                $st = db()->prepare('SELECT id FROM labels WHERE project_id = ? AND id IN (' . $placeholders . ')');
                $st->execute(array_merge([current_project_id()], $labelIds));
                if (count($st->fetchAll(PDO::FETCH_COLUMN)) !== count($labelIds)) {
                    throw new InvalidArgumentException('Unbekanntes Label.');
                }
            }
            $oldIds = ticket_label_ids($ticketId);
            sort($oldIds);
            $sorted = $labelIds;
            sort($sorted);
            $st = db()->prepare('DELETE FROM ticket_labels WHERE ticket_id = ?');
            $st->execute([$ticketId]);
            if ($labelIds) {
                $ins = db()->prepare('INSERT INTO ticket_labels (ticket_id, label_id) VALUES (?, ?)');
                foreach ($labelIds as $labelId) {
                    $ins->execute([$ticketId, $labelId]);
                }
            }
            $labels = [];
            foreach (ticket_labels($ticketId) as $l) {
                $labels[] = ['id' => (int)$l['id'], 'name' => $l['name'], 'color' => $l['color']];
            }
            if ($oldIds !== $sorted) {
                $names = array_map(function (array $l): string {
                    return (string)$l['name'];
                }, $labels);
                ticket_event_log($ticketId, (int)$user['id'], 'update', 'labels', '', implode(', ', $names));
            }
            json_out(['ok' => true, 'labels' => $labels]);
            break;

        case 'epic.assign':
            $ticketId = api_int($input, 'ticket_id');
            $ticket = api_ticket($ticketId);
            if ((int)$ticket['is_epic'] === 1) {
                throw new InvalidArgumentException('Ein Epic kann keinem Epic zugeordnet werden.');
            }
            $epicId = null;
            $epicTitle = '';
            if (isset($input['epic_id']) && $input['epic_id'] !== '' && $input['epic_id'] !== null && $input['epic_id'] !== 0) {
                $epicId = api_int($input, 'epic_id');
                if ($epicId === $ticketId) {
                    throw new InvalidArgumentException('Eine Aufgabe kann nicht ihr eigenes Epic sein.');
                }
                $epic = api_ticket($epicId);
                if ((int)$epic['is_epic'] !== 1) {
                    throw new InvalidArgumentException('Das gewählte Epic existiert nicht.');
                }
                $epicTitle = (string)$epic['title'];
            }
            $oldEpicId = $ticket['epic_id'] !== null ? (int)$ticket['epic_id'] : null;
            if ($epicId !== $oldEpicId) {
                $st = db()->prepare('UPDATE tickets SET epic_id = ?, updated_at = ? WHERE id = ?');
                $st->execute([$epicId, date('Y-m-d H:i:s'), $ticketId]);
                ticket_event_log($ticketId, (int)$user['id'], 'update', 'epic', (string)($ticket['epic_title'] ?? ''), $epicTitle);
            }
            json_out(['ok' => true, 'epic_id' => $epicId]);
            break;

        case 'dependency.add':
            $ticketId = api_int($input, 'ticket_id');
            $dependsOnId = api_int($input, 'depends_on_id');
            $ticket = api_ticket($ticketId);
            $dependsOn = api_ticket($dependsOnId);
            if ($ticketId === $dependsOnId) {
                throw new InvalidArgumentException('Eine Aufgabe kann nicht von sich selbst abhängen.');
            }
            if (dependency_would_cycle($ticketId, $dependsOnId)) {
                throw new InvalidArgumentException('Das würde einen Kreislauf ergeben.');
            }
            $st = db()->prepare('INSERT OR IGNORE INTO ticket_dependencies (ticket_id, depends_on_id, created_at) VALUES (?, ?, ?)');
            $st->execute([$ticketId, $dependsOnId, date('Y-m-d H:i:s')]);
            if ($st->rowCount() > 0) {
                ticket_event_log($ticketId, (int)$user['id'], 'dependency_add', null, null, ticket_key($dependsOnId) . ' ' . $dependsOn['title']);
            }
            json_out(['ok' => true]);
            break;

        case 'dependency.remove':
            $dependencyId = api_int($input, 'id');
            $st = db()->prepare('SELECT d.*, t.title FROM ticket_dependencies d
                JOIN tickets t ON t.id = d.depends_on_id
                JOIN tickets st ON st.id = d.ticket_id
                WHERE d.id = ? AND t.project_id = ? AND st.project_id = ?');
            $st->execute([$dependencyId, current_project_id(), current_project_id()]);
            $dependency = $st->fetch();
            if (!$dependency) {
                throw new InvalidArgumentException('Abhängigkeit nicht gefunden.');
            }
            $st = db()->prepare('DELETE FROM ticket_dependencies WHERE id = ?');
            $st->execute([$dependencyId]);
            ticket_event_log((int)$dependency['ticket_id'], (int)$user['id'], 'dependency_remove', null, null, ticket_key((int)$dependency['depends_on_id']) . ' ' . $dependency['title']);
            json_out(['ok' => true]);
            break;

        case 'checklist.add':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $text = api_text($input, 'text', 1, 300);

            $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM checklist_items WHERE ticket_id = ?');
            $st->execute([$ticketId]);
            $position = (int)$st->fetchColumn();

            $st = db()->prepare('INSERT INTO checklist_items (ticket_id, text, done, position, created_at) VALUES (?, ?, 0, ?, ?)');
            $st->execute([$ticketId, $text, $position, date('Y-m-d H:i:s')]);
            $itemId = (int)db()->lastInsertId(); // vor dem Verlaufseintrag, sonst käme dessen ID
            ticket_event_log($ticketId, (int)$user['id'], 'checklist_add', null, null, $text);
            json_out([
                'ok' => true,
                'item' => [
                    'id' => $itemId,
                    'text' => $text,
                    'done' => 0,
                ],
            ]);
            break;

        case 'checklist.toggle':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT ci.* FROM checklist_items ci
                JOIN tickets t ON t.id = ci.ticket_id
                WHERE ci.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $item = $st->fetch();
            if (!$item) {
                throw new InvalidArgumentException('Punkt nicht gefunden.');
            }
            if (array_key_exists('done', $input)) {
                $done = !empty($input['done']) ? 1 : 0;
            } else {
                $done = (int)$item['done'] === 1 ? 0 : 1;
            }
            $now = date('Y-m-d H:i:s');
            if ($done === 1) {
                $st = db()->prepare('UPDATE checklist_items SET done = 1, done_by = ?, done_at = ? WHERE id = ?');
                $st->execute([(int)$user['id'], $now, $id]);
            } else {
                $st = db()->prepare('UPDATE checklist_items SET done = 0, done_by = NULL, done_at = NULL WHERE id = ?');
                $st->execute([$id]);
            }
            ticket_event_log((int)$item['ticket_id'], (int)$user['id'], $done ? 'checklist_done' : 'checklist_open', null, null, $item['text']);
            json_out([
                'ok' => true,
                'done' => $done,
                'item' => [
                    'id' => $id,
                    'text' => $item['text'],
                    'done' => $done,
                    'done_by' => $done ? (int)$user['id'] : null,
                    'done_by_name' => $done ? $user['display_name'] : null,
                    'done_at' => $done ? $now : null,
                    'done_at_label' => $done ? fmt_datetime($now) : null,
                ],
            ]);
            break;

        case 'checklist.update':
            $id = api_int($input, 'id');
            $text = api_text($input, 'text', 1, 300);
            $st = db()->prepare('SELECT ci.* FROM checklist_items ci
                JOIN tickets t ON t.id = ci.ticket_id
                WHERE ci.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $item = $st->fetch();
            if (!$item) {
                throw new InvalidArgumentException('Punkt nicht gefunden.');
            }
            $st = db()->prepare('UPDATE checklist_items SET text = ? WHERE id = ?');
            $st->execute([$text, $id]);
            if ($text !== (string)$item['text']) {
                ticket_event_log((int)$item['ticket_id'], (int)$user['id'], 'checklist_edit', null, $item['text'], $text);
            }
            json_out(['ok' => true]);
            break;

        case 'checklist.delete':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT ci.* FROM checklist_items ci
                JOIN tickets t ON t.id = ci.ticket_id
                WHERE ci.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $item = $st->fetch();
            if (!$item) {
                throw new InvalidArgumentException('Punkt nicht gefunden.');
            }
            $st = db()->prepare('DELETE FROM checklist_items WHERE id = ?');
            $st->execute([$id]);
            ticket_event_log((int)$item['ticket_id'], (int)$user['id'], 'checklist_delete', null, null, $item['text']);
            json_out(['ok' => true]);
            break;

        case 'checklist.to_ticket':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT ci.* FROM checklist_items ci
                JOIN tickets t ON t.id = ci.ticket_id
                WHERE ci.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $item = $st->fetch();
            if (!$item) {
                throw new InvalidArgumentException('Punkt nicht gefunden.');
            }

            $parentId = (int)$item['ticket_id'];
            $parent = api_ticket($parentId);
            if (!empty($parent['archived_at'])) {
                throw new InvalidArgumentException('Aus einer archivierten Aufgabe kann keine neue Aufgabe entstehen.');
            }

            $text = trim((string)$item['text']);
            if ($text === '') {
                throw new InvalidArgumentException('Der Punkt ist leer.');
            }
            $title = mb_substr($text, 0, 200);
            $summary = '';
            if (mb_strlen($text) > 200) {
                $title = mb_substr($text, 0, 197) . '…';
                $summary = $text;
            }

            $projectId = (int)$parent['project_id'];
            $bucket = api_bucket((int)$parent['bucket_id']);
            if ((int)$bucket['is_done'] === 1) {
                $st = db()->prepare('SELECT * FROM buckets WHERE project_id = ? AND is_done = 0 ORDER BY position, id LIMIT 1');
                $st->execute([$projectId]);
                $openBucket = $st->fetch();
                if ($openBucket) {
                    $bucket = $openBucket;
                }
            }
            $bucketId = (int)$bucket['id'];

            $epicId = null;
            $epicTitle = '';
            if ((int)$parent['is_epic'] === 1) {
                $epicId = $parentId;
                $epicTitle = (string)$parent['title'];
            } elseif ($parent['epic_id'] !== null) {
                $epicId = (int)$parent['epic_id'];
                $epicTitle = (string)($parent['epic_title'] ?? '');
            }

            $assigneeId = $parent['assignee_id'] !== null ? (int)$parent['assignee_id'] : null;
            $assigneeName = $parent['assignee_name'];
            $assigneeColor = $parent['assignee_color'];
            if ($assigneeId !== null) {
                $st = db()->prepare('SELECT * FROM users WHERE id = ?');
                $st->execute([$assigneeId]);
                $assignee = $st->fetch();
                if (!$assignee || (int)$assignee['is_active'] !== 1 || !can_access_project($assignee, $projectId)) {
                    $assigneeId = null;
                    $assigneeName = null;
                    $assigneeColor = null;
                } else {
                    $assigneeName = $assignee['display_name'];
                    $assigneeColor = $assignee['color'];
                }
            }

            $now = date('Y-m-d H:i:s');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $newId = ticket_insert($projectId, $bucketId, [
                    'title' => $title, 'summary' => $summary, 'assignee_id' => $assigneeId, 'created_by' => (int)$user['id'], 'epic_id' => $epicId,
                ]);

                $st = $pdo->prepare('INSERT INTO ticket_dependencies (ticket_id, depends_on_id, created_at) VALUES (?, ?, ?)');
                $st->execute([$parentId, $newId, $now]);
                $dependencyId = (int)$pdo->lastInsertId();

                $st = $pdo->prepare('DELETE FROM checklist_items WHERE id = ?');
                $st->execute([$id]);
                if ($st->rowCount() === 0) {
                    throw new InvalidArgumentException('Der Punkt wurde bereits umgewandelt.');
                }

                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            add_watcher($newId, (int)$user['id']);
            if ($assigneeId !== null) {
                add_watcher($newId, $assigneeId);
                if ($assigneeId !== (int)$user['id']) {
                    notify_ticket_event($newId, (int)$user['id'], 'created', 'Die Aufgabe wurde aus einer Checkliste erstellt und dir zugewiesen.');
                }
            }
            ticket_event_log($newId, (int)$user['id'], 'created');
            if ($epicId !== null) {
                ticket_event_log($newId, (int)$user['id'], 'update', 'epic', '', $epicTitle);
            }
            ticket_event_log($parentId, (int)$user['id'], 'checklist_delete', null, null, $text);
            $newKey = ticket_key($newId, $projectId);
            ticket_event_log($parentId, (int)$user['id'], 'dependency_add', null, null, $newKey . ' ' . $title);

            json_out([
                'ok' => true,
                'ticket' => [
                    'id' => $newId,
                    'key' => $newKey,
                    'title' => $title,
                    'bucket_name' => $bucket['name'],
                    'bucket_color' => $bucket['color'],
                ],
                'dependency' => [
                    'id' => $dependencyId,
                    'ticket_id' => $newId,
                    'key' => $newKey,
                    'title' => $title,
                    'bucket_name' => $bucket['name'],
                    'bucket_color' => $bucket['color'],
                    'is_done' => (int)$bucket['is_done'],
                    'assignee_name' => $assigneeName,
                    'assignee_color' => $assigneeColor,
                ],
            ]);
            break;

        case 'comment.add':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $text = api_text($input, 'text', 1, 5000);
            $parentId = isset($input['parent_id']) && $input['parent_id'] !== null && $input['parent_id'] !== ''
                ? api_int($input, 'parent_id') : null;
            $parent = null;
            if ($parentId !== null) {
                $st = db()->prepare('SELECT id, parent_id, user_id, deleted_at FROM comments WHERE id = ? AND ticket_id = ?');
                $st->execute([$parentId, $ticketId]);
                $parent = $st->fetch();
                if (!$parent) {
                    throw new InvalidArgumentException('Elternkommentar nicht gefunden.');
                }
                // Antworten auf Antworten landen bei der obersten Ebene (eine Ebene tief)
                if ($parent['parent_id'] !== null) {
                    $parentId = (int)$parent['parent_id'];
                }
            }
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO comments (ticket_id, user_id, text, parent_id, created_at) VALUES (?, ?, ?, ?, ?)');
            $st->execute([$ticketId, (int)$user['id'], $text, $parentId, $now]);
            $commentId = (int)db()->lastInsertId();
            add_watcher($ticketId, (int)$user['id']);
            ticket_event_log($ticketId, (int)$user['id'], 'comment', null, null, $text);
            $mentionIds = mention_user_ids($text);
            if ($parent && $parent['deleted_at'] === null && $parent['user_id'] !== null && (int)$parent['user_id'] !== (int)$user['id']) {
                $mentionIds[] = (int)$parent['user_id'];
            }
            $mentionIds = array_values(array_unique($mentionIds));
            notify_ticket_event($ticketId, (int)$user['id'], 'comment', $text, $mentionIds);
            json_out([
                'ok' => true,
                'comment' => [
                    'id' => $commentId,
                    'text' => $text,
                    'html' => markdown_render($text),
                    'edited_at' => null,
                    'created_at' => $now,
                    'user_id' => (int)$user['id'],
                    'display_name' => $user['display_name'],
                    'color' => $user['color'],
                    'ago' => 'gerade eben',
                    'parent_id' => $parentId,
                    'reactions' => [],
                ],
            ]);
            break;

        case 'comment.update':
            $id = api_int($input, 'id');
            $text = api_text($input, 'text', 1, 5000);
            $st = db()->prepare('SELECT c.* FROM comments c
                JOIN tickets t ON t.id = c.ticket_id
                WHERE c.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $comment = $st->fetch();
            if (!$comment) {
                throw new InvalidArgumentException('Kommentar nicht gefunden.');
            }
            if (!empty($comment['deleted_at'])) {
                throw new InvalidArgumentException('Dieser Kommentar wurde gelöscht.');
            }
            if ($comment['user_id'] === null || (int)$comment['user_id'] !== (int)$user['id']) {
                throw new InvalidArgumentException('Bearbeiten kann nur, wer den Kommentar geschrieben hat.');
            }
            $now = date('Y-m-d H:i:s');
            if ($text !== (string)$comment['text']) {
                $st = db()->prepare('UPDATE comments SET text = ?, edited_at = ? WHERE id = ?');
                $st->execute([$text, $now, $id]);
                ticket_event_log((int)$comment['ticket_id'], (int)$user['id'], 'comment_edit', null, null, $text);
                // Nur neu erwähnte Personen benachrichtigen
                $newMentions = array_values(array_diff(mention_user_ids($text), mention_user_ids((string)$comment['text'])));
                if ($newMentions) {
                    notify_mention_users((int)$comment['ticket_id'], (int)$user['id'], $newMentions, $text);
                }
            }
            json_out(['ok' => true, 'comment' => [
                'id' => $id,
                'text' => $text,
                'html' => markdown_render($text),
                'edited_at' => $text !== (string)$comment['text'] ? $now : ($comment['edited_at'] ?? null),
            ]]);
            break;

        case 'comment.delete':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT c.* FROM comments c
                JOIN tickets t ON t.id = c.ticket_id
                WHERE c.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $comment = $st->fetch();
            if (!$comment) {
                throw new InvalidArgumentException('Kommentar nicht gefunden.');
            }
            $own = $comment['user_id'] !== null && (int)$comment['user_id'] === (int)$user['id'];
            if (!$own && !is_project_admin($user, current_project_id())) {
                throw new InvalidArgumentException('Du darfst nur eigene Kommentare löschen.');
            }
            if (!empty($comment['deleted_at'])) {
                throw new InvalidArgumentException('Dieser Kommentar ist schon gelöscht.');
            }
            // Hat der Kommentar Antworten, bleibt ein leerer Platzhalter: fremde Antworten nie mitlöschen
            $pdo = db();
            $placeholder = false;
            $removedParent = null;
            $pdo->beginTransaction();
            try {
                $st = $pdo->prepare('SELECT COUNT(*) FROM comments WHERE parent_id = ?');
                $st->execute([$id]);
                $placeholder = (int)$st->fetchColumn() > 0;
                if ($placeholder) {
                    $pdo->prepare("UPDATE comments SET text = '', edited_at = NULL, deleted_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
                    $pdo->prepare('DELETE FROM comment_reactions WHERE comment_id = ?')->execute([$id]);
                } else {
                    $pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
                    // war es die letzte Antwort unter einem Platzhalter, verschwindet auch der
                    if ($comment['parent_id'] !== null) {
                        $st = $pdo->prepare('DELETE FROM comments WHERE id = ? AND deleted_at IS NOT NULL AND NOT EXISTS (SELECT 1 FROM comments r WHERE r.parent_id = comments.id)');
                        $st->execute([(int)$comment['parent_id']]);
                        $removedParent = $st->rowCount() > 0 ? (int)$comment['parent_id'] : null;
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            ticket_event_log((int)$comment['ticket_id'], (int)$user['id'], 'comment_delete');
            json_out(['ok' => true, 'placeholder' => $placeholder, 'removed_parent' => $removedParent]);
            break;

        case 'comment.react':
            $id = api_int($input, 'id');
            $emoji = trim((string)($input['emoji'] ?? ''));
            $allowedEmoji = ['👍', '❤️', '😄', '🎉', '😮', '😢', '🚀', '👀', '✅', '🔥'];
            if (!in_array($emoji, $allowedEmoji, true)) {
                throw new InvalidArgumentException('Unbekanntes Emoji.');
            }
            $st = db()->prepare('SELECT c.id FROM comments c JOIN tickets t ON t.id = c.ticket_id WHERE c.id = ? AND t.project_id = ? AND c.deleted_at IS NULL');
            $st->execute([$id, current_project_id()]);
            if (!$st->fetch()) {
                throw new InvalidArgumentException('Kommentar nicht gefunden.');
            }
            $del = db()->prepare('DELETE FROM comment_reactions WHERE comment_id = ? AND user_id = ? AND emoji = ?');
            $del->execute([$id, (int)$user['id'], $emoji]);
            if ($del->rowCount() === 0) {
                db()->prepare('INSERT OR IGNORE INTO comment_reactions (comment_id, user_id, emoji, created_at) VALUES (?, ?, ?, ?)')
                    ->execute([$id, (int)$user['id'], $emoji, date('Y-m-d H:i:s')]);
            }
            json_out(['ok' => true, 'comment_id' => $id, 'reactions' => comment_reactions_list($id, (int)$user['id'])]);
            break;

        case 'wiki.search':
            $query = trim((string)($input['q'] ?? ''));
            if ($query === '') {
                json_out(['ok' => true, 'hits' => []]);
            }
            $res = folio_search(mb_substr($query, 0, 200), folio_project_space(current_project()), 15);
            if (empty($res['ok'])) {
                throw new InvalidArgumentException((string)($res['error'] ?? 'Wiki-Suche fehlgeschlagen.'));
            }
            json_out(['ok' => true, 'hits' => $res['hits']]);
            break;

        case 'wiki.link.add':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $url = trim((string)($input['url'] ?? ''));
            $title = trim((string)($input['title'] ?? ''));
            if ($url === '' || strlen($url) > 500 || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
                throw new InvalidArgumentException('Ungültige Wiki-Adresse.');
            }
            if (FOLIO_URL !== '' && strcasecmp((string)parse_url($url, PHP_URL_HOST), (string)parse_url(FOLIO_URL, PHP_URL_HOST)) !== 0) {
                throw new InvalidArgumentException('Wiki-Adresse muss zur verbundenen Folio-Instanz gehören.');
            }
            $st = db()->prepare('SELECT 1 FROM ticket_wiki_links WHERE ticket_id = ? AND url = ?');
            $st->execute([$ticketId, $url]);
            if ($st->fetchColumn()) {
                throw new InvalidArgumentException('Diese Seite ist schon verknüpft.');
            }
            $now = date('Y-m-d H:i:s');
            db()->prepare('INSERT INTO ticket_wiki_links (ticket_id, url, title, created_by, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$ticketId, $url, mb_substr($title, 0, 200), (int)$user['id'], $now]);
            json_out(['ok' => true, 'link' => ['id' => (int)db()->lastInsertId(), 'url' => $url, 'title' => mb_substr($title, 0, 200), 'created_at' => $now]]);
            break;

        case 'wiki.link.remove':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT l.id FROM ticket_wiki_links l JOIN tickets t ON t.id = l.ticket_id WHERE l.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            if (!$st->fetch()) {
                throw new InvalidArgumentException('Wiki-Verknüpfung nicht gefunden.');
            }
            db()->prepare('DELETE FROM ticket_wiki_links WHERE id = ?')->execute([$id]);
            json_out(['ok' => true]);
            break;

        case 'sketch.list':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $st = db()->prepare('SELECT id, name, updated_at, png FROM sketches WHERE ticket_id = ? ORDER BY updated_at DESC, id DESC LIMIT 60');
            $st->execute([$ticketId]);
            $sketches = [];
            foreach ($st->fetchAll() as $row) {
                $thumb = null;
                if (!empty($row['png'])) {
                    $thumb = 'data:image/png;base64,' . base64_encode($row['png']);
                }
                $sketches[] = [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'updated_at' => $row['updated_at'],
                    'updated_ago' => time_ago($row['updated_at']),
                    'thumb' => $thumb,
                ];
            }
            json_out(['ok' => true, 'sketches' => $sketches]);
            break;

        case 'sketch.get':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT s.* FROM sketches s
                JOIN tickets t ON t.id = s.ticket_id
                WHERE s.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $sketch = $st->fetch();
            if (!$sketch) {
                throw new InvalidArgumentException('Zeichnung nicht gefunden.');
            }
            json_out([
                'ok' => true,
                'sketch' => [
                    'id' => (int)$sketch['id'],
                    'ticket_id' => (int)$sketch['ticket_id'],
                    'name' => $sketch['name'],
                    'data' => $sketch['data'],
                    'updated_at' => $sketch['updated_at'],
                ],
            ]);
            break;

        case 'sketch.save':
            $ticketId = api_int($input, 'ticket_id');
            api_sketch_ticket($ticketId);
            $name = array_key_exists('name', $input) ? api_text($input, 'name', 1, 80) : 'Zeichnung';

            $data = $input['data'] ?? '';
            if (!is_string($data) || strlen($data) < 2 || strlen($data) > 4000000 || $data[0] !== '{') {
                throw new InvalidArgumentException('Ungültige Zeichnungsdaten.');
            }

            $hasPng = array_key_exists('png', $input);
            $png = $hasPng ? api_png($input['png']) : null;
            $now = date('Y-m-d H:i:s');

            $sketchId = 0;
            if (!empty($input['id'])) {
                $sketchId = api_int($input, 'id');
                $st = db()->prepare('SELECT * FROM sketches WHERE id = ?');
                $st->execute([$sketchId]);
                $existing = $st->fetch();
                if (!$existing || (int)$existing['ticket_id'] !== $ticketId) {
                    throw new InvalidArgumentException('Zeichnung nicht gefunden.');
                }
                $sets = ['name = ?', 'data = ?', 'updated_at = ?'];
                $params = [$name, $data, $now];
                if ($png !== null) {
                    $sets[] = 'png = ?';
                    $params[] = $png;
                }
                $params[] = $sketchId;
                $st = db()->prepare('UPDATE sketches SET ' . implode(', ', $sets) . ' WHERE id = ?');
                $st->execute($params);
            } else {
                $st = db()->prepare('INSERT INTO sketches (ticket_id, name, data, png, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$ticketId, $name, $data, $png, (int)$user['id'], $now, $now]);
                $sketchId = (int)db()->lastInsertId();
                ticket_event_log($ticketId, (int)$user['id'], 'sketch_add', null, null, $name);
            }

            json_out(['ok' => true, 'id' => $sketchId, 'updated_at' => $now]);
            break;

        case 'sketch.delete':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT ticket_id FROM sketches WHERE id = ?');
            $st->execute([$id]);
            api_sketch_ticket((int)$st->fetchColumn());
            $st = db()->prepare('DELETE FROM sketches WHERE id = ?');
            $st->execute([$id]);
            json_out(['ok' => true]);
            break;

        case 'file.upload':
            $ticketId = (int)($_POST['ticket_id'] ?? 0);
            if ($ticketId <= 0) {
                throw new InvalidArgumentException('Karte fehlt.');
            }
            api_ticket($ticketId);
            if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
                throw new InvalidArgumentException('Keine Datei erhalten.');
            }
            $file = $_FILES['file'];
            $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('Die Datei ist zu groß (max. 5 MB).');
            }
            if ($error === UPLOAD_ERR_NO_FILE) {
                throw new InvalidArgumentException('Keine Datei ausgewählt.');
            }
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Upload fehlgeschlagen (Code ' . $error . ').');
            }
            $tmp = (string)$file['tmp_name'];
            if (!is_uploaded_file($tmp)) {
                throw new InvalidArgumentException('Upload ungültig.');
            }
            $size = (int)$file['size'];
            $isPhoto = preg_match('#^image/(jpeg|png|webp)$#', (string)(new finfo(FILEINFO_MIME_TYPE))->file($tmp)) === 1;
            // Fotos werden danach verkleinert, deshalb dürfen sie größer sein
            $maxBytes = ($isPhoto ? 15 : 5) * 1024 * 1024;
            if ($size <= 0 || $size > $maxBytes) {
                throw new InvalidArgumentException('Die Datei ist zu groß (max. ' . ($isPhoto ? 15 : 5) . ' MB).');
            }
            $name = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$file['name']);
            $name = basename(str_replace('\\', '/', (string)$name));
            if ($name === '') {
                $name = 'Datei';
            }
            $name = mb_substr($name, 0, 120);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($tmp);
            if ($mime === '') {
                $mime = 'application/octet-stream';
            }
            // Ohne Endung speichern, damit der Webserver hochgeladene Dateien nie als Skript ausführt.
            // Der Originalname steht in ticket_files.name, file.php liefert ihn beim Download aus.
            $stored = bin2hex(random_bytes(16)) . '.bin';
            $dir = file_storage_dir($ticketId);
            if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                throw new InvalidArgumentException('Der Speicherordner konnte nicht angelegt werden.');
            }
            $dest = $dir . '/' . $stored;
            if (!@move_uploaded_file($tmp, $dest)) {
                throw new InvalidArgumentException('Die Datei konnte nicht gespeichert werden.');
            }
            // Fotos: richtig drehen, verkleinern, WebP, Vorschaubild
            $optimized = image_optimize($dest, $mime);
            if ($optimized['converted']) {
                $mime = $optimized['mime'];
                $size = $optimized['size'];
                $name = preg_replace('/\.(jpe?g|png|webp)$/i', '', $name) . '.webp';
            }
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO ticket_files (ticket_id, user_id, name, stored_name, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            try {
                $st->execute([$ticketId, (int)$user['id'], $name, $stored, $mime, $size, $now]);
            } catch (Throwable $e) {
                @unlink($dest);
                throw $e;
            }
            $fileId = (int)db()->lastInsertId();
            ticket_event_log($ticketId, (int)$user['id'], 'file_add', null, null, $name);
            json_out([
                'ok' => true,
                'file' => [
                    'id' => $fileId,
                    'name' => $name,
                    'size' => $size,
                    'mime' => $mime,
                    'is_image' => in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true),
                    'url' => 'file.php?id=' . $fileId,
                    'thumb' => $optimized['thumb'] ? 'file.php?id=' . $fileId . '&thumb=1' : null,
                    'user_id' => (int)$user['id'],
                    'display_name' => $user['display_name'],
                    'color' => $user['color'],
                    'created_at' => $now,
                    'ago' => 'gerade eben',
                ],
            ]);
            break;

        case 'file.delete':
            $id = api_int($input, 'id');
            $st = db()->prepare('SELECT f.* FROM ticket_files f
                JOIN tickets t ON t.id = f.ticket_id
                WHERE f.id = ? AND t.project_id = ?');
            $st->execute([$id, current_project_id()]);
            $file = $st->fetch();
            if (!$file) {
                throw new InvalidArgumentException('Datei nicht gefunden.');
            }
            $own = $file['user_id'] !== null && (int)$file['user_id'] === (int)$user['id'];
            if (!$own && !is_project_admin($user, current_project_id())) {
                throw new InvalidArgumentException('Du darfst nur eigene Dateien löschen.');
            }
            $st = db()->prepare('DELETE FROM ticket_files WHERE id = ?');
            $st->execute([$id]);
            $path = file_storage_dir((int)$file['ticket_id']) . '/' . $file['stored_name'];
            if (is_file($path)) {
                @unlink($path);
            }
            @unlink(image_thumb_path($path));
            ticket_event_log((int)$file['ticket_id'], (int)$user['id'], 'file_delete', null, null, $file['name']);
            json_out(['ok' => true]);
            break;

        case 'calendar.token':
            $regenerate = !empty($input['regenerate']);
            $token = calendar_token_ensure($user, $regenerate);
            $calendarProject = current_project();
            $calendarCode = (string)($calendarProject['short_code'] ?? '');
            $calendarUrl = notify_app_url() . '/calendar.php?token=' . $token;
            $calendarMineUrl = $calendarUrl . '&assignee=me';
            if ($calendarCode !== '') {
                $calendarUrl .= '&project=' . rawurlencode($calendarCode);
                $calendarMineUrl .= '&project=' . rawurlencode($calendarCode);
            }
            json_out([
                'ok' => true,
                'token' => $token,
                'url' => $calendarUrl,
                'url_mine' => $calendarMineUrl,
            ]);
            break;

        case 'bucket.create':
            api_require_project_admin($user);
            $name = api_text($input, 'name', 1, 40);
            $color = api_color($input);
            $isDone = !empty($input['is_done']) ? 1 : 0;
            $wipLimit = array_key_exists('wip_limit', $input) ? api_int($input, 'wip_limit', 0, 999) : 0;
            $st = db()->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM buckets WHERE project_id = ?');
            $st->execute([current_project_id()]);
            $position = (int)$st->fetchColumn();
            $st = db()->prepare('INSERT INTO buckets (project_id, name, color, position, is_done, wip_limit) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([current_project_id(), $name, $color, $position, $isDone, $wipLimit]);
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
            break;

        case 'bucket.update':
            api_require_project_admin($user);
            $id = api_int($input, 'id');
            api_bucket($id);
            $sets = [];
            $params = [];
            if (array_key_exists('name', $input)) {
                $sets[] = 'name = ?';
                $params[] = api_text($input, 'name', 1, 40);
            }
            if (array_key_exists('color', $input)) {
                $sets[] = 'color = ?';
                $params[] = api_color($input);
            }
            if (array_key_exists('is_done', $input)) {
                $sets[] = 'is_done = ?';
                $params[] = !empty($input['is_done']) ? 1 : 0;
            }
            if (array_key_exists('wip_limit', $input)) {
                $sets[] = 'wip_limit = ?';
                $params[] = api_int($input, 'wip_limit', 0, 999);
            }
            if ($sets) {
                $params[] = $id;
                $st = db()->prepare('UPDATE buckets SET ' . implode(', ', $sets) . ' WHERE id = ?');
                $st->execute($params);
            }
            json_out(['ok' => true]);
            break;

        case 'bucket.reorder':
            // Neue Reihenfolge von links nach rechts; Spalten, die in der Liste fehlen, bleiben hinten
            api_require_project_admin($user);
            $known = array_map('intval', array_column(get_buckets(), 'id'));
            $wanted = is_array($input['ids'] ?? null) ? array_filter($input['ids'], 'is_numeric') : [];
            $order = array_values(array_intersect(array_unique(array_map('intval', $wanted)), $known));
            if (!$order) {
                throw new InvalidArgumentException('Ungültige Reihenfolge.');
            }
            $order = array_merge($order, array_values(array_diff($known, $order)));
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $st = $pdo->prepare('UPDATE buckets SET position = ? WHERE id = ?');
                foreach ($order as $index => $id) {
                    $st->execute([($index + 1) * 10, $id]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_out(['ok' => true, 'ids' => $order]);
            break;

        case 'bucket.delete':
            api_require_project_admin($user);
            $id = api_int($input, 'id');
            api_bucket($id);

            $st = db()->prepare('SELECT COUNT(*) FROM buckets WHERE project_id = ?');
            $st->execute([current_project_id()]);
            $total = (int)$st->fetchColumn();
            if ($total <= 1) {
                throw new InvalidArgumentException('Die letzte Spalte kann nicht gelöscht werden.');
            }

            $st = db()->prepare('SELECT COUNT(*) FROM tickets WHERE bucket_id = ?');
            $st->execute([$id]);
            $count = (int)$st->fetchColumn();

            if ($count > 0) {
                if (!isset($input['move_to']) || $input['move_to'] === '' || $input['move_to'] === null) {
                    json_out([
                        'ok' => false,
                        'error' => 'In dieser Spalte liegen noch Aufgaben.',
                        'code' => 'tickets_exist',
                        'count' => $count,
                    ], 409);
                }
                $target = api_int($input, 'move_to');
                if ($target === $id) {
                    throw new InvalidArgumentException('Die Ziel-Spalte ist ungültig.');
                }
                api_bucket($target);

                $st = db()->prepare('UPDATE tickets SET bucket_id = ? WHERE bucket_id = ?');
                $st->execute([$target, $id]);
                api_renumber_bucket($target);
            }

            $st = db()->prepare('DELETE FROM buckets WHERE id = ?');
            $st->execute([$id]);
            json_out(['ok' => true]);
            break;

        case 'rating.save':
            $ticketId = api_int($input, 'ticket_id');
            $ratingTicket = api_ticket($ticketId);
            if (!is_project_member((int)$ratingTicket['project_id'], (int)$user['id'])) {
                throw new InvalidArgumentException('Du bist kein Mitglied dieses Projekts. Tritt dem Projekt zuerst bei.');
            }
            $abstain = !empty($input['abstain']) ? 1 : 0;
            if ($abstain === 1) {
                $value = 3;
                $impact = 3;
                $criticality = 3;
                $risk = 3;
            } else {
                $value = api_int($input, 'value', 1, 5);
                $impact = api_int($input, 'impact', 1, 5);
                $criticality = api_int($input, 'criticality', 1, 5);
                $risk = api_int($input, 'risk', 1, 5);
            }
            $st = db()->prepare('INSERT OR REPLACE INTO ticket_ratings (ticket_id, user_id, value, impact, criticality, risk, abstained, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$ticketId, (int)$user['id'], $value, $impact, $criticality, $risk, $abstain, date('Y-m-d H:i:s')]);
            if ($abstain === 1) {
                ticket_event_log($ticketId, (int)$user['id'], 'rating', null, null, 'Enthaltung');
            } else {
                ticket_event_log($ticketId, (int)$user['id'], 'rating', null, null, 'Impact ' . $impact . ' · Nutzen ' . $value . ' · Krit. ' . $criticality . ' · Risiko ' . $risk);
            }
            $summary = rating_summary($ticketId);
            json_out(array_merge(['ok' => true, 'abstained' => $abstain], $summary));
            break;

        case 'rating.clear':
            $ticketId = api_int($input, 'ticket_id');
            api_ticket($ticketId);
            $st = db()->prepare('DELETE FROM ticket_ratings WHERE ticket_id = ? AND user_id = ?');
            $st->execute([$ticketId, (int)$user['id']]);
            if ($st->rowCount() > 0) {
                ticket_event_log($ticketId, (int)$user['id'], 'rating', null, null, 'Enthaltung aufgehoben');
            }
            json_out(array_merge(['ok' => true, 'abstained' => 0], rating_summary($ticketId)));
            break;

        case 'diag.log':
            $event = trim((string)($input['event'] ?? ''));
            $detail = trim((string)($input['detail'] ?? ''));
            if ($event === '' || strlen($event) > 60) {
                throw new InvalidArgumentException('Ungültiges Ereignis.');
            }
            $file = DATA_DIR . '/diag.log';
            if (!is_file($file) || filesize($file) < 524288) {
                $line = json_encode([
                    'time' => date('c'),
                    'user' => $user['username'],
                    'event' => $event,
                    'detail' => mb_substr($detail, 0, 1200),
                    'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                ], JSON_UNESCAPED_UNICODE) . "\n";
                @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
            }
            json_out(['ok' => true]);
            break;

        case 'project.meta':
            json_out(['ok' => true, 'project' => project_context()]);
            break;

        case 'live.poll':
            // Kleiner Fingerabdruck: ändert sich bei jeder Änderung an Karten oder Spalten des Projekts.
            // „Mein Tag“ und Briefkasten fragen mit scope = all nach allen Projekten.
            $liveProject = current_project_id();
            $liveAll = ($input['scope'] ?? '') === 'all';
            $scope = $liveAll ? visible_projects_sql() : (string)$liveProject;
            $row = static fn(string $sql): string => implode('|', db()->query($sql)->fetch(PDO::FETCH_NUM));
            $st = db()->prepare('SELECT COUNT(*) AS total, COALESCE(MAX(id), 0) AS last_id FROM notifications WHERE user_id = ?');
            $st->execute([(int)$user['id']]);
            $notes = $st->fetch();
            $signature = [
                $scope,
                $liveAll ? $notes['total'] . '|' . $notes['last_id'] . '|' . date('Y-m-d') : '',
                $row("SELECT COALESCE(MAX(e.id), 0) FROM ticket_events e JOIN tickets t ON t.id = e.ticket_id WHERE t.project_id IN ($scope)"),
                $row("SELECT COUNT(*), COALESCE(MAX(updated_at), ''), COALESCE(SUM(position), 0) FROM tickets WHERE project_id IN ($scope)"),
                $row("SELECT group_concat(id || ':' || name || ':' || color || ':' || position || ':' || wip_limit || ':' || is_done, ';') FROM buckets WHERE project_id IN ($scope)"),
                $row("SELECT COUNT(*) FROM checklist_items ci JOIN tickets t ON t.id = ci.ticket_id WHERE t.project_id IN ($scope)"),
            ];
            try {
                automation_run_scheduled($liveProject); // höchstens alle 10 Minuten je Projekt
            } catch (Throwable $e) {
                // Zeitregeln dürfen die Live-Abfrage nie stören
            }
            $result = [
                'ok' => true,
                'version' => md5(implode('#', $signature)),
                'nav' => nav_counts($user),
                'last_note' => (int)$notes['last_id'],
            ];
            $liveTicket = isset($input['ticket_id']) ? (int)$input['ticket_id'] : 0;
            if ($liveTicket > 0) {
                $st = db()->prepare('SELECT e.id, e.user_id, u.display_name FROM ticket_events e
                    JOIN tickets t ON t.id = e.ticket_id
                    LEFT JOIN users u ON u.id = e.user_id
                    WHERE e.ticket_id = ? AND t.project_id = ?
                    ORDER BY e.id DESC LIMIT 1');
                $st->execute([$liveTicket, $liveProject]);
                $row = $st->fetch();
                $result['ticket'] = $row ? [
                    'last_event_id' => (int)$row['id'],
                    'by_user_id' => $row['user_id'] !== null ? (int)$row['user_id'] : null,
                    'by_name' => $row['display_name'],
                ] : null;
            }
            json_out($result);
            break;

        case 'push.key':
            json_out(['ok' => true, 'key' => push_vapid()['public']]);
            break;

        case 'push.subscribe':
            $endpoint = (string)($input['endpoint'] ?? '');
            $keys = is_array($input['keys'] ?? null) ? $input['keys'] : [];
            $p256dh = (string)($keys['p256dh'] ?? '');
            $auth = (string)($keys['auth'] ?? '');
            if (!push_endpoint_allowed($endpoint) || strlen($endpoint) > 1000) {
                throw new InvalidArgumentException('Dieser Push-Dienst wird nicht unterstützt.');
            }
            if (strlen(push_b64u_decode($p256dh)) !== 65 || strlen(push_b64u_decode($auth)) !== 16) {
                throw new InvalidArgumentException('Ungültige Geräteschlüssel.');
            }
            $st = db()->prepare('INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?)
                ON CONFLICT(endpoint) DO UPDATE SET user_id = excluded.user_id, p256dh = excluded.p256dh, auth = excluded.auth, user_agent = excluded.user_agent');
            $st->execute([(int)$user['id'], $endpoint, $p256dh, $auth, mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200), date('Y-m-d H:i:s')]);
            json_out(['ok' => true]);
            break;

        case 'push.unsubscribe':
            $st = db()->prepare('DELETE FROM push_subscriptions WHERE endpoint = ? AND user_id = ?');
            $st->execute([(string)($input['endpoint'] ?? ''), (int)$user['id']]);
            json_out(['ok' => true]);
            break;

        case 'push.test':
            $codes = push_notify_user((int)$user['id'], 'Kanban', 'Test: Push-Benachrichtigungen funktionieren auf diesem Gerät.', 'index.php?view=profile', 'push-test');
            if (!$codes) {
                throw new InvalidArgumentException('Auf keinem Gerät eingeschaltet.');
            }
            $sent = count(array_filter($codes, function ($code) { return $code >= 200 && $code < 300; }));
            json_out(['ok' => $sent > 0, 'sent' => $sent, 'codes' => $codes, 'error' => $sent > 0 ? null : 'Der Push-Dienst hat abgelehnt (Code ' . implode(', ', $codes) . ').']);
            break;

        case 'push.selftest':
            // Nur für System-Admins: verschlüsselt ohne zu senden, zum Prüfen der Kryptografie
            api_require_admin($user);
            $body = push_encrypt((string)($input['message'] ?? 'Hallo'), (string)($input['p256dh'] ?? ''), (string)($input['auth'] ?? ''));
            json_out([
                'ok' => true,
                'body' => push_b64u_encode($body),
                'jwt' => push_vapid_jwt('https://fcm.googleapis.com/fcm/send/test'),
                'key' => push_vapid()['public'],
                'php' => PHP_VERSION,
                'curl' => function_exists('curl_init'),
                'openssl' => OPENSSL_VERSION_TEXT,
                'uri_parser' => class_exists('Uri\\Rfc3986\\Uri'),
                'secrets' => (function (): array {
                    $rows = db()->query("SELECT totp_secret FROM users WHERE totp_secret <> ''")->fetchAll(PDO::FETCH_COLUMN);
                    $enc = 0;
                    $plain = 0;
                    $openOk = 0;
                    foreach ($rows as $value) {
                        if (strncmp((string)$value, 'enc:v1:', 7) === 0) {
                            $enc++;
                            if (strlen(secret_open((string)$value)) >= 16) {
                                $openOk++;
                            }
                        } else {
                            $plain++;
                        }
                    }
                    return ['verschluesselt' => $enc, 'klartext' => $plain, 'entschluesselbar' => $openOk, 'schema' => (int)db()->query('PRAGMA user_version')->fetchColumn()];
                })(),
                'sqlite' => (string)db()->query('SELECT sqlite_version()')->fetchColumn(),
                'fts5' => (function (): bool {
                    try {
                        db()->exec('CREATE VIRTUAL TABLE IF NOT EXISTS temp.fts_probe USING fts5(x)');
                        db()->exec('DROP TABLE IF EXISTS temp.fts_probe');
                        return true;
                    } catch (Throwable $e) {
                        return false;
                    }
                })(),
                'intl' => extension_loaded('intl'),
                'gd' => function_exists('gd_info') ? array_keys(array_filter(gd_info(), function ($v) { return $v === true; })) : false,
                'imagick' => extension_loaded('imagick'),
                'opcache' => function_exists('opcache_get_status') && is_array(@opcache_get_status(false)) ? (bool)(@opcache_get_status(false)['opcache_enabled'] ?? false) : false,
                'extensions' => get_loaded_extensions(),
                'curl_share' => function_exists('curl_share_init_persistent'),
                'endpoint_checks' => [
                    'fcm' => push_endpoint_allowed('https://fcm.googleapis.com/fcm/send/abc'),
                    'apple' => push_endpoint_allowed('https://web.push.apple.com/QGx'),
                    'http' => push_endpoint_allowed('http://fcm.googleapis.com/x'),
                    'fremd' => push_endpoint_allowed('https://evil.example/x'),
                    'userinfo' => push_endpoint_allowed('https://fcm.googleapis.com@evil.example/x'),
                    'port' => push_endpoint_allowed('https://fcm.googleapis.com:8443/x'),
                ],
            ]);
            break;

        case 'notify.test':
            $email = trim((string)($user['email'] ?? ''));
            if (!notify_email_valid($email)) {
                throw new InvalidArgumentException('Bitte zuerst eine gültige E-Mail-Adresse im Profil speichern.');
            }
            $ok = notify_mail($email, 'Kanban Testmail', "Hallo " . $user['display_name'] . ",\n\ndiese Testmail bestätigt, dass der Versand aus dem Kanban funktioniert.\n\nViele Grüße\nKanban");
            if (!$ok) {
                json_out(['ok' => false, 'error' => 'Die Testmail konnte nicht versendet werden. Bitte den Mailversand prüfen.'], 500);
            }
            json_out(['ok' => true, 'email' => $email]);
            break;

        case 'user.get':
            api_require_admin($user);
            $id = api_int($input, 'id');
            $row = api_user_row($id);
            json_out([
                'ok' => true,
                'user' => [
                    'id' => (int)$row['id'],
                    'username' => $row['username'],
                    'display_name' => $row['display_name'],
                    'color' => $row['color'],
                    'email' => $row['email'],
                    'notify_email' => (int)$row['notify_email'],
                    'is_admin' => (int)$row['is_admin'],
                    'is_active' => (int)$row['is_active'],
                ],
            ]);
            break;

        case 'user.create':
            api_require_admin($user);
            $display = api_text($input, 'display_name', 1, 80);
            $username = api_text($input, 'username', 3, 40);
            if (!valid_username($username)) {
                throw new InvalidArgumentException('Benutzername: 3-40 Zeichen, nur Buchstaben, Zahlen, Punkt, Bindestrich und Unterstrich.');
            }
            $password = $input['password'] ?? '';
            if (!is_string($password) || mb_strlen($password) < 8) {
                throw new InvalidArgumentException('Das Passwort muss mindestens 8 Zeichen haben.');
            }
            $color = api_color($input);
            $email = api_optional_email($input);
            $notifyEmail = (array_key_exists('notify_email', $input) && empty($input['notify_email'])) ? 0 : 1;
            $isAdmin = empty($input['is_admin']) ? 0 : 1;

            $st = db()->prepare('INSERT INTO users (username, display_name, password_hash, color, email, notify_email, is_admin, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)');
            try {
                $st->execute([$username, $display, password_hash($password, PASSWORD_DEFAULT), $color, $email, $notifyEmail, $isAdmin, date('Y-m-d H:i:s')]);
            } catch (PDOException $e) {
                throw new InvalidArgumentException('Der Benutzername ist schon vergeben.');
            }
            json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
            break;

        case 'user.update':
            api_require_admin($user);
            $id = api_int($input, 'id');
            $target = api_user_row($id);
            $sets = [];
            $params = [];

            if (array_key_exists('display_name', $input)) {
                $sets[] = 'display_name = ?';
                $params[] = api_text($input, 'display_name', 1, 80);
            }
            if (array_key_exists('username', $input)) {
                $username = api_text($input, 'username', 3, 40);
                if (!valid_username($username)) {
                    throw new InvalidArgumentException('Benutzername: 3–40 Zeichen, nur Buchstaben, Zahlen, Punkt, Bindestrich und Unterstrich.');
                }
                $sets[] = 'username = ?';
                $params[] = $username;
            }
            if (array_key_exists('color', $input)) {
                $sets[] = 'color = ?';
                $params[] = api_color($input);
            }
            if (array_key_exists('email', $input)) {
                $sets[] = 'email = ?';
                $params[] = api_optional_email($input);
            }
            if (array_key_exists('notify_email', $input)) {
                $sets[] = 'notify_email = ?';
                $params[] = empty($input['notify_email']) ? 0 : 1;
            }

            $newAdmin = (int)$target['is_admin'];
            if (array_key_exists('is_admin', $input)) {
                $newAdmin = empty($input['is_admin']) ? 0 : 1;
                $sets[] = 'is_admin = ?';
                $params[] = $newAdmin;
            }
            $newActive = (int)$target['is_active'];
            if (array_key_exists('is_active', $input)) {
                $newActive = empty($input['is_active']) ? 0 : 1;
                $sets[] = 'is_active = ?';
                $params[] = $newActive;
            }

            if ($id === (int)$user['id'] && ($newAdmin === 0 || $newActive === 0)) {
                throw new InvalidArgumentException('Du kannst dich nicht selbst herabstufen oder deaktivieren.');
            }
            if ((int)$target['is_admin'] === 1 && (int)$target['is_active'] === 1 && ($newAdmin === 0 || $newActive === 0)) {
                $st = db()->prepare('SELECT COUNT(*) FROM users WHERE is_admin = 1 AND is_active = 1 AND id <> ?');
                $st->execute([$id]);
                if ((int)$st->fetchColumn() === 0) {
                    throw new InvalidArgumentException('Mindestens ein aktiver Admin muss bleiben.');
                }
            }

            if (array_key_exists('password', $input) && $input['password'] !== '' && $input['password'] !== null) {
                $password = $input['password'];
                if (!is_string($password) || mb_strlen($password) < 8) {
                    throw new InvalidArgumentException('Das Passwort muss mindestens 8 Zeichen haben.');
                }
                $sets[] = 'password_hash = ?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            if ($sets) {
                $params[] = $id;
                $st = db()->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?');
                try {
                    $st->execute($params);
                } catch (PDOException $e) {
                    throw new InvalidArgumentException('Der Benutzername ist schon vergeben.');
                }
            }

            if ((int)$target['is_active'] === 0 && $newActive === 1) {
                $fresh = api_user_row($id);
                $activationEmail = trim((string)($fresh['email'] ?? ''));
                if (notify_email_valid($activationEmail)) {
                    $body = 'Hallo ' . $fresh['display_name'] . ",\n\n";
                    $body .= "dein Kanban-Konto wurde freigeschaltet.\n\n";
                    $body .= 'Anmelden: ' . notify_app_url() . '/index.php?view=login' . "\n";
                    notify_mail($activationEmail, 'Kanban-Konto freigeschaltet', $body);
                }
            }

            json_out(['ok' => true]);
            break;

        case 'automation.save':
            api_require_project_admin($user);
            $projectId = current_project_id();
            // Webhook-Schlüssel einer bestehenden Regel behalten
            if ((int)($input['id'] ?? 0) > 0) {
                foreach (automation_rules($projectId) as $existing) {
                    if ((int)$existing['id'] === (int)$input['id']) {
                        $input['old_token'] = (string)($existing['trigger']['token'] ?? '');
                    }
                }
            }
            $clean = automation_validate($projectId, $input);
            $now = date('Y-m-d H:i:s');
            $ruleId = (int)($input['id'] ?? 0);
            $json = static fn($v) => json_encode($v, JSON_UNESCAPED_UNICODE);
            if ($ruleId > 0) {
                $st = db()->prepare('UPDATE automation_rules SET name = ?, match_mode = ?, trigger_json = ?, conditions_json = ?, actions_json = ?, updated_at = ?, last_error = NULL, last_scheduled = NULL WHERE id = ? AND project_id = ?');
                $st->execute([$clean['name'], $clean['match'], $json($clean['trigger']), $json($clean['conditions']), $json($clean['actions']), $now, $ruleId, $projectId]);
                if ($st->rowCount() === 0) {
                    throw new InvalidArgumentException('Regel nicht gefunden.');
                }
            } else {
                $st = db()->prepare('SELECT COUNT(*), COALESCE(MAX(position), 0) FROM automation_rules WHERE project_id = ?');
                $st->execute([$projectId]);
                [$count, $maxPos] = array_map('intval', $st->fetch(PDO::FETCH_NUM));
                if ($count >= 50) {
                    throw new InvalidArgumentException('Höchstens 50 Regeln je Projekt.');
                }
                $st = db()->prepare('INSERT INTO automation_rules (project_id, name, match_mode, enabled, position, trigger_json, conditions_json, actions_json, created_by, created_at, updated_at) VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$projectId, $clean['name'], $clean['match'], $maxPos + 10, $json($clean['trigger']), $json($clean['conditions']), $json($clean['actions']), (int)$user['id'], $now, $now]);
                $ruleId = (int)db()->lastInsertId();
            }
            unset($GLOBALS['KANBAN_AUTOMATION_RULES']);
            json_out(['ok' => true, 'id' => $ruleId]);
            break;

        case 'automation.run':
            // Knopf-Regel an einer Karte: jedes Projektmitglied darf sie auslösen
            $ticket = api_ticket(api_int($input, 'ticket_id'));
            $rule = null;
            foreach (automation_rules(current_project_id(), true) as $candidate) {
                if ((int)$candidate['id'] === api_int($input, 'rule_id') && $candidate['trigger']['type'] === 'manual') {
                    $rule = $candidate;
                }
            }
            if (!$rule) {
                throw new InvalidArgumentException('Diese Knopf-Regel gibt es nicht (mehr).');
            }
            $result = automation_run_direct($rule, [(int)$ticket['id']], (int)$user['id']);
            json_out(['ok' => true, 'result' => $result[0] ?? '']);
            break;

        case 'automation.test':
            api_require_project_admin($user);
            $projectId = current_project_id();
            $clean = automation_validate($projectId, $input);
            $parsed = ticket_parse_key((string)($input['key'] ?? ''));
            if ($parsed === null || (int)$parsed['project_id'] !== $projectId) {
                throw new InvalidArgumentException('Bitte den Schlüssel einer Aufgabe aus diesem Projekt angeben, z. B. ' . project_code($projectId) . '-1.');
            }
            $rule = ['id' => 0, 'project_id' => $projectId, 'name' => $clean['name'], 'match_mode' => $clean['match'], 'trigger' => $clean['trigger'],
                'conditions' => $clean['conditions'], 'actions' => $clean['actions'], 'created_by' => (int)$user['id']];
            json_out(['ok' => true] + automation_test($rule, (int)$parsed['id'], (int)$user['id']));
            break;

        case 'automation.toggle':
            api_require_project_admin($user);
            $st = db()->prepare('UPDATE automation_rules SET enabled = ?, updated_at = ?, last_scheduled = NULL WHERE id = ? AND project_id = ?');
            $st->execute([!empty($input['enabled']) ? 1 : 0, date('Y-m-d H:i:s'), api_int($input, 'id'), current_project_id()]);
            unset($GLOBALS['KANBAN_AUTOMATION_RULES']);
            json_out(['ok' => true]);
            break;

        case 'automation.delete':
            api_require_project_admin($user);
            $st = db()->prepare('DELETE FROM automation_rules WHERE id = ? AND project_id = ?');
            $st->execute([api_int($input, 'id'), current_project_id()]);
            unset($GLOBALS['KANBAN_AUTOMATION_RULES']);
            json_out(['ok' => true]);
            break;

        case 'token.create':
            // nur mit Anmeldung im Browser, nie über einen Schlüssel selbst
            if (defined('KANBAN_API_EMBED')) {
                json_out(['ok' => false, 'error' => 'Nicht erlaubt.'], 403);
            }
            $password = (string)($input['password'] ?? '');
            $fresh = get_user_by_id((int)$user['id']);
            if (!$fresh || !password_verify($password, (string)$fresh['password_hash'])) {
                throw new InvalidArgumentException('Das Passwort stimmt nicht.');
            }
            $name = api_text($input, 'name', 1, 60);
            $scope = ($input['scope'] ?? '') === 'write' ? 'write' : 'read';
            $days = (int)($input['days'] ?? 90);
            if (!in_array($days, [7, 30, 90, 365], true)) {
                $days = 90;
            }
            $st = db()->prepare('SELECT COUNT(*) FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?)');
            $st->execute([(int)$user['id'], date('Y-m-d H:i:s')]);
            if ((int)$st->fetchColumn() >= 10) {
                throw new InvalidArgumentException('Höchstens 10 aktive Schlüssel. Widerrufe zuerst einen alten.');
            }
            $token = 'kbn_' . bin2hex(random_bytes(24));
            $now = date('Y-m-d H:i:s');
            $st = db()->prepare('INSERT INTO api_tokens (user_id, name, token_hash, prefix, scope, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([(int)$user['id'], $name, hash('sha256', $token), substr($token, 0, 10), $scope, $now, date('Y-m-d H:i:s', time() + $days * 86400)]);
            $tokenId = (int)db()->lastInsertId();
            notification_add((int)$user['id'], null, null, 'security',
                'Neuer API-Schlüssel „' . $name . '“ (' . ($scope === 'write' ? 'lesen und schreiben' : 'nur lesen') . ') wurde erstellt. Warst du das nicht, widerrufe ihn sofort im Profil.');
            json_out(['ok' => true, 'token' => $token, 'id' => $tokenId]);
            break;

        case 'token.revoke':
            if (defined('KANBAN_API_EMBED')) {
                json_out(['ok' => false, 'error' => 'Nicht erlaubt.'], 403);
            }
            $id = api_int($input, 'id');
            $st = db()->prepare('UPDATE api_tokens SET revoked_at = ? WHERE id = ? AND user_id = ? AND revoked_at IS NULL');
            $st->execute([date('Y-m-d H:i:s'), $id, (int)$user['id']]);
            json_out(['ok' => true, 'revoked' => $st->rowCount()]);
            break;

        case 'user.delete':
            api_require_admin($user);
            $id = api_int($input, 'id');
            $target = api_user_row($id);
            if ($id === (int)$user['id']) {
                throw new InvalidArgumentException('Du kannst dein eigenes Konto nicht löschen.');
            }
            if ((int)$target['is_admin'] === 1 && (int)$target['is_active'] === 1) {
                $st = db()->prepare('SELECT COUNT(*) FROM users WHERE is_admin = 1 AND is_active = 1 AND id <> ?');
                $st->execute([$id]);
                if ((int)$st->fetchColumn() === 0) {
                    throw new InvalidArgumentException('Mindestens ein aktiver Admin muss bleiben.');
                }
            }
            $st = db()->prepare('DELETE FROM users WHERE id = ?');
            $st->execute([$id]);
            json_out(['ok' => true]);
            break;

        default:
            json_out(['ok' => false, 'error' => 'Unbekannte Aktion.'], 404);
    }
}
