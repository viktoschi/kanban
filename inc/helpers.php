<?php
declare(strict_types=1);

require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/push.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/automation.php';
require_once __DIR__ . '/repeat.php';
require_once __DIR__ . '/copy.php';
require_once __DIR__ . '/trash.php';
require_once __DIR__ . '/request.php';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Ergebnis einer API-Aktion, wenn sie von mcp.php aufgerufen wird (statt Ausgabe + exit). */
final class ApiOutput extends RuntimeException
{
    public function __construct(public readonly array $data, public readonly int $status)
    {
        parent::__construct('api-output');
    }
}

function json_out(array $data, int $code = 200): void
{
    if (defined('KANBAN_API_CAPTURE')) {
        throw new ApiOutput($data, $code);
    }
    if (!empty($data['ok'])) {
        $data += run_follow_ups(); // vor der Antwort, damit die Oberfläche den neuen Stand sieht
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Was eine Änderung nach sich zieht: Wiederholungen, dann die Regeln, die wieder etwas erledigen können */
function run_follow_ups(): array
{
    repeat_flush();
    automation_flush();
    repeat_flush();
    $repeated = $GLOBALS['KANBAN_REPEATED'] ?? [];
    $GLOBALS['KANBAN_REPEATED'] = [];
    return $repeated ? ['repeated' => $repeated] : [];
}

/**
 * Erst antworten, dann erledigen: Push und E-Mails halten so weder die Person auf noch eine offene Transaktion,
 * auf die alle anderen warten.
 */
function after_response(callable $job): void
{
    if (empty($GLOBALS['KANBAN_LATER'])) {
        register_shutdown_function('run_later');
    }
    $GLOBALS['KANBAN_LATER'][] = $job;
}

function run_later(): void
{
    if (empty($GLOBALS['KANBAN_LATER'])) {
        return;
    }
    if (db()->inTransaction()) {
        db()->rollBack(); // mittendrin abgebrochen: Davon gilt nichts
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close(); // sonst wartet der nächste Aufruf derselben Person
    }
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }
    while ($job = array_shift($GLOBALS['KANBAN_LATER'])) {
        try {
            $job();
        } catch (Throwable $e) {
            server_error($e, 'nach der Antwort');
        }
    }
}

/**
 * Fehler ins Protokoll schreiben. Zurück kommen der Satz für die Person und der HTTP-Status.
 * @return array{0: string, 1: int}
 */
function server_error(Throwable $e, string $where): array
{
    [$file, $line] = [$e->getFile(), $e->getLine()];
    foreach ($e->getTrace() as $frame) {
        if (basename($file) !== 'connection.php') {
            break; // gesucht ist die Stelle, die abfragt, nicht die Verbindung
        }
        [$file, $line] = [$frame['file'] ?? $file, $frame['line'] ?? $line];
    }
    error_log('Kanban, ' . preg_replace('/[^\w.: „“-]+/u', '', $where) . ': ' . $e->getMessage() . ' (' . basename($file) . ':' . $line . ')');
    return $e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 5 // SQLITE_BUSY
        ? ['Gerade speichern zu viele gleichzeitig. Bitte versuche es gleich noch einmal.', 503]
        : ['Das hat auf dem Server nicht geklappt. Bitte versuche es noch einmal.', 500];
}

/**
 * Der wievielte Aufruf in dieser Minute? Gezählt wird in einer kleinen Datei: In der Datenbank würden sich viele
 * Aufrufe zugleich beim Speichern aufhalten.
 */
function calls_this_minute(string $name): int
{
    $dir = DATA_DIR . '/rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = @fopen($dir . '/' . $name, 'c+');
    if (!$file) {
        return 1;
    }
    flock($file, LOCK_EX);
    [$minute, $count] = explode(' ', (string)fgets($file)) + ['', '0'];
    $now = (string)intdiv(time(), 60);
    $count = $minute === $now ? (int)$count + 1 : 1;
    rewind($file);
    ftruncate($file, 0);
    fwrite($file, $now . ' ' . $count);
    fclose($file); // gibt auch die Sperre frei
    return $count;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function palette(): array
{
    return ['#6264a7', '#0f6cbd', '#107c10', '#d13438', '#ca5010', '#8764b8', '#038387', '#e3008c', '#605e5c', '#c19c00'];
}

function is_hex_color($color): bool
{
    return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1;
}

function initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '?';
    }
    $parts = preg_split('/\s+/u', $name) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out !== '' ? $out : mb_strtoupper(mb_substr($name, 0, 1));
}

function avatar(?array $user, string $class = ''): string
{
    if (!$user || empty($user['display_name'])) {
        return '<span class="avatar ' . $class . ' empty" title="Niemand">&ndash;</span>';
    }
    $color = is_hex_color($user['color'] ?? null) ? $user['color'] : '#8a8886';
    return '<span class="avatar ' . $class . '" style="--c:' . h($color) . '" title="' . h($user['display_name']) . '">' . h(initials((string)$user['display_name'])) . '</span>';
}

function priorities(): array
{
    return ['low' => 'Niedrig', 'normal' => 'Normal', 'high' => 'Hoch', 'urgent' => 'Dringend'];
}

/** Aufgabentypen ohne Epic (Epic ist ein eigener Kartentyp über is_epic). */
function issue_types(): array
{
    return ['task' => 'Aufgabe', 'story' => 'Story'];
}

/** Bezeichnung für eine Karte: Epic, Aufgabe oder Story. */
function issue_type_label(array $ticket): string
{
    if ((int)($ticket['is_epic'] ?? 0) === 1) {
        return 'Epic';
    }
    $types = issue_types();
    return $types[(string)($ticket['issue_type'] ?? 'task')] ?? 'Aufgabe';
}

/**
 * Suchbegriffe in eine FTS5-Abfrage übersetzen: jedes Wort als Wortanfang, alle Wörter müssen vorkommen.
 * Gibt null zurück, wenn nichts Suchbares übrig bleibt.
 */
function fts_query(string $text): ?string
{
    $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $terms = [];
    foreach (array_slice($words, 0, 8) as $word) {
        $terms[] = '"' . str_replace('"', '""', $word) . '"*';
    }
    return $terms ? implode(' ', $terms) : null;
}

/**
 * Personen mit Karten auf dem Board für den Filter: man selbst zuerst, dann nach Namen.
 *
 * @param array<int, int> $cardsByPerson Benutzer-ID (0 = niemand) => Anzahl Karten
 */
function board_people(array $cardsByPerson, int $userId): array
{
    $ids = array_values(array_filter(array_keys($cardsByPerson)));
    if (!$ids) {
        return [];
    }
    $st = db()->prepare('SELECT id, display_name, color FROM users WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
        ORDER BY CASE WHEN id = ? THEN 0 ELSE 1 END, display_name COLLATE DE');
    $st->execute([...$ids, $userId]);
    $people = [];
    foreach ($st->fetchAll() as $row) {
        $people[] = $row + ['cards' => $cardsByPerson[(int)$row['id']]];
    }
    return $people;
}

/** Eigene Zeilen (Swimlanes) des aktuellen Projekts. */
function board_lanes_all(): array
{
    $st = db()->prepare('SELECT * FROM board_lanes WHERE project_id = ? ORDER BY position, id');
    $st->execute([current_project_id()]);
    return $st->fetchAll();
}

/** IDs der Aufgaben im aktuellen Projekt, auf die eine JQL-Abfrage passt (ohne Sortierung). */
function jql_matching_ids(string $jql, int $userId): array
{
    $built = jql_parse($jql, board_filter_context($userId));
    $st = db()->prepare('SELECT t.id FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        LEFT JOIN tickets ep ON ep.id = t.epic_id
        WHERE t.project_id = ? AND t.archived_at IS NULL AND (' . $built['where'] . ')');
    $st->execute(array_merge([current_project_id()], $built['params']));
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function priority_meta(string $priority): array
{
    $map = [
        'low' => ['label' => 'Niedrig', 'color' => '#6b778c', 'icon' => '↓'],
        'normal' => ['label' => 'Normal', 'color' => '#0f6cbd', 'icon' => '→'],
        'high' => ['label' => 'Hoch', 'color' => '#ca5010', 'icon' => '↑'],
        'urgent' => ['label' => 'Dringend', 'color' => '#d13438', 'icon' => '⇈'],
    ];
    return $map[$priority] ?? $map['normal'];
}

function due_info(?string $due): ?array
{
    if (!$due) {
        return null;
    }
    $ts = strtotime($due . ' 12:00:00');
    if ($ts === false) {
        return null;
    }
    $today = strtotime(date('Y-m-d'));
    $day = strtotime(date('Y-m-d', $ts));
    $diff = (int)round(($day - $today) / 86400);
    $label = date('d.m.', $ts);
    $class = '';
    if ($diff < 0) {
        $class = 'overdue';
    } elseif ($diff === 0) {
        $label = 'Heute';
        $class = 'today';
    } elseif ($diff === 1) {
        $label = 'Morgen';
        $class = 'soon';
    }
    return [
        'label' => $label,
        'class' => $class,
        'title' => date('d.m.Y', $ts),
        'date' => date('Y-m-d', $ts),
    ];
}

function fmt_date(?string $value, string $format = 'd.m.Y'): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '';
}

function fmt_datetime(?string $value): string
{
    if (!$value) {
        return '';
    }
    $ts = strtotime($value);
    return $ts ? date('d.m.Y, H:i', $ts) : '';
}

function time_ago(string $value): string
{
    $ts = strtotime($value);
    if (!$ts) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'gerade eben';
    }
    if ($diff < 3600) {
        return 'vor ' . (int)floor($diff / 60) . ' Min.';
    }
    if ($diff < 86400) {
        return 'vor ' . (int)floor($diff / 3600) . ' Std.';
    }
    if ($diff < 172800) {
        return 'gestern, ' . date('H:i', $ts);
    }
    if ($diff < 604800) {
        return 'vor ' . (int)floor($diff / 86400) . ' Tagen';
    }
    return date('d.m.Y', $ts);
}

function de_month(int $month): string
{
    $names = ['', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
    return $names[$month] ?? '';
}

function de_weekday(int $ts, bool $long = false): string
{
    $name = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'][(int)date('w', $ts)];
    return $long ? $name : substr($name, 0, 2);
}

function get_users(bool $onlyActive = false): array
{
    $sql = 'SELECT * FROM users' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY display_name COLLATE DE';
    return db()->query($sql)->fetchAll();
}

/**
 * Projekte, die der angemeldete Benutzer sehen darf:
 * System-Admins alle, alle anderen nur die, in denen sie Mitglied sind.
 */
function projects_all(): array
{
    static $cache = [];
    $viewer = current_user();
    $viewerId = (int)($viewer['id'] ?? 0);
    if (isset($cache[$viewerId])) {
        return $cache[$viewerId];
    }
    $sql = 'SELECT p.*,
            (SELECT COUNT(*) FROM tickets t WHERE t.project_id = p.id AND t.archived_at IS NULL) AS ticket_count,
            (SELECT COUNT(*) FROM buckets b WHERE b.project_id = p.id) AS bucket_count,
            (SELECT COUNT(*) FROM board_filters f WHERE f.project_id = p.id) AS filter_count,
            (SELECT COUNT(*) FROM saved_searches s WHERE s.project_id = p.id) AS search_count,
            (SELECT pm.role FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = ?) AS my_role
        FROM projects p';
    $params = [$viewerId];
    if (!is_admin($viewer)) {
        $sql .= ' WHERE EXISTS (SELECT 1 FROM project_members pm2 WHERE pm2.project_id = p.id AND pm2.user_id = ?)';
        $params[] = $viewerId;
    }
    $sql .= ' ORDER BY p.position, p.id';
    $st = db()->prepare($sql);
    $st->execute($params);
    return $cache[$viewerId] = $st->fetchAll();
}

/** Rolle eines Benutzers im Projekt: 'admin', 'member' oder null (kein Mitglied). */
function project_role(int $projectId, int $userId): ?string
{
    static $cache = [];
    $key = $projectId . ':' . $userId;
    if (!array_key_exists($key, $cache)) {
        $st = db()->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
        $st->execute([$projectId, $userId]);
        $role = $st->fetchColumn();
        $cache[$key] = $role === false ? null : ((string)$role === 'admin' ? 'admin' : 'member');
    }
    return $cache[$key];
}

/** Darf der Benutzer das Projekt sehen und darin arbeiten? */
function can_access_project(?array $user, int $projectId): bool
{
    if (!$user || $projectId <= 0) {
        return false;
    }
    return is_admin($user) || project_role($projectId, (int)$user['id']) !== null;
}

/** Projekt-Admin: Spalten, Labels, Mitglieder, Projekt selbst. System-Admins zählen immer. */
function is_project_admin(?array $user, int $projectId): bool
{
    if (!$user || $projectId <= 0) {
        return false;
    }
    return is_admin($user) || project_role($projectId, (int)$user['id']) === 'admin';
}

/** Benutzer, die im Projekt arbeiten dürfen (Mitglieder und aktive System-Admins). */
function project_users(int $projectId): array
{
    $st = db()->prepare('SELECT u.* FROM users u
        WHERE u.is_admin = 1 AND u.is_active = 1
           OR EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = ? AND pm.user_id = u.id)
        ORDER BY u.display_name COLLATE DE');
    $st->execute([$projectId]);
    return $st->fetchAll();
}

/** Anzahl aller Projekte, unabhängig von der Sichtbarkeit. */
function projects_total_count(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM projects')->fetchColumn();
}

function project_exists(int $projectId): bool
{
    foreach (projects_all() as $project) {
        if ((int)$project['id'] === $projectId) {
            return true;
        }
    }
    return false;
}

/** Projekt aus einer Adresse, als Kürzel (WEB) oder Nummer; 0, wenn es fehlt oder nicht sichtbar ist. */
function project_id_from(string $value): int
{
    foreach (projects_all() as $project) {
        if (ctype_digit($value) ? (int)$project['id'] === (int)$value : strcasecmp((string)$project['short_code'], $value) === 0) {
            return (int)$project['id'];
        }
    }
    return 0;
}

/** Adresse einer Projektseite, ohne Angabe im aktuellen Projekt. */
function project_url(string $view, array $params = [], ?int $projectId = null): string
{
    $code = project_code($projectId ?? current_project_id());
    return 'index.php?' . http_build_query(['view' => $view] + ($code !== '' ? ['project' => $code] : []) + $params);
}

/** Zahlen der Navigation: offene Aufgaben je Projekt (ohne Epics), eigene bis heute, Ungelesenes. */
function nav_counts(array $user): array
{
    $st = db()->prepare('SELECT t.project_id, SUM(t.is_epic = 0) AS open_count,
            SUM(t.assignee_id = ? AND t.due_date <> \'\' AND t.due_date <= ?) AS mine_due
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id
        WHERE t.archived_at IS NULL AND b.is_done = 0
        GROUP BY t.project_id');
    $st->execute([(int)$user['id'], date('Y-m-d')]);
    $byProject = array_column($st->fetchAll(), null, 'project_id');
    $counts = ['today' => 0, 'unread' => notifications_unread_count((int)$user['id']), 'projects' => []];
    foreach (projects_all() as $project) {
        $row = $byProject[$project['id']] ?? [];
        $counts['projects'][(int)$project['id']] = (int)($row['open_count'] ?? 0);
        $counts['today'] += (int)($row['mine_due'] ?? 0);
    }
    return $counts;
}

function project_members(int $projectId): array
{
    static $cache = [];
    if (isset($cache[$projectId])) {
        return $cache[$projectId];
    }
    $st = db()->prepare('SELECT u.id, u.username, u.display_name, u.color, u.is_active, u.is_admin, pm.created_at AS joined_at, pm.role
        FROM project_members pm
        JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ?
        ORDER BY u.display_name COLLATE DE');
    $st->execute([$projectId]);
    $cache[$projectId] = $st->fetchAll();
    return $cache[$projectId];
}

function project_member_ids(int $projectId): array
{
    $ids = [];
    foreach (project_members($projectId) as $member) {
        $ids[(int)$member['id']] = true;
    }
    return $ids;
}

function is_project_member(int $projectId, int $userId): bool
{
    return isset(project_member_ids($projectId)[$userId]);
}

function project_member_add(int $projectId, int $userId, string $role = 'member'): void
{
    $st = db()->prepare('SELECT 1 FROM projects WHERE id = ?');
    $st->execute([$projectId]);
    if (!$st->fetchColumn()) {
        throw new InvalidArgumentException('Projekt nicht gefunden.');
    }
    $st = db()->prepare('SELECT 1 FROM users WHERE id = ? AND is_active = 1');
    $st->execute([$userId]);
    if (!$st->fetchColumn()) {
        throw new InvalidArgumentException('Benutzer nicht gefunden.');
    }
    $st = db()->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, created_at, role) VALUES (?, ?, ?, ?)');
    $st->execute([$projectId, $userId, date('Y-m-d H:i:s'), $role === 'admin' ? 'admin' : 'member']);
}

function project_member_set_role(int $projectId, int $userId, string $role): void
{
    $st = db()->prepare('UPDATE project_members SET role = ? WHERE project_id = ? AND user_id = ?');
    $st->execute([$role === 'admin' ? 'admin' : 'member', $projectId, $userId]);
    if ($st->rowCount() === 0) {
        throw new InvalidArgumentException('Dieser Benutzer ist kein Mitglied des Projekts.');
    }
}

function project_member_remove(int $projectId, int $userId): void
{
    $st = db()->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
    $st->execute([$projectId, $userId]);
}

function project_members_set(int $projectId, array $userIds): void
{
    if (!project_exists($projectId)) {
        throw new InvalidArgumentException('Projekt nicht gefunden.');
    }
    $valid = [];
    foreach (get_users(true) as $candidate) {
        $valid[(int)$candidate['id']] = true;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]);
        $st = $pdo->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, created_at) VALUES (?, ?, ?)');
        $now = date('Y-m-d H:i:s');
        foreach ($userIds as $userId) {
            $userId = (int)$userId;
            if ($userId > 0 && isset($valid[$userId])) {
                $st->execute([$projectId, $userId, $now]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function project_code(int $projectId): string
{
    static $cache = [];
    if (array_key_exists($projectId, $cache)) {
        return $cache[$projectId];
    }
    $st = db()->prepare('SELECT short_code FROM projects WHERE id = ?');
    $st->execute([$projectId]);
    $cache[$projectId] = (string)($st->fetchColumn() ?: '');
    return $cache[$projectId];
}

function project_code_normalize(string $code): string
{
    $code = strtoupper(trim($code));
    $code = preg_replace('/[^A-Z0-9]/', '', $code) ?? '';
    if (!preg_match('/^[A-Z][A-Z0-9]{1,7}$/', $code)) {
        throw new InvalidArgumentException('Das Kürzel muss 2–8 Zeichen haben, mit einem Buchstaben beginnen und darf nur A–Z und 0–9 enthalten.');
    }
    return $code;
}

function project_code_unique(string $name, string $requested = '', int $ignoreId = 0): string
{
    $pdo = db();
    $check = $pdo->prepare('SELECT id FROM projects WHERE short_code = ? COLLATE NOCASE AND id <> ?');
    if ($requested !== '') {
        $code = project_code_normalize($requested);
        $check->execute([$code, $ignoreId]);
        if ($check->fetchColumn()) {
            throw new InvalidArgumentException('Dieses Kürzel ist schon vergeben.');
        }
        return $code;
    }

    $base = project_code_base($name);
    $code = $base;
    $suffix = 2;
    while (true) {
        $check->execute([$code, $ignoreId]);
        if (!$check->fetchColumn()) {
            return $code;
        }
        $code = $base . $suffix;
        $suffix++;
    }
}

function ticket_number(int $ticketId): int
{
    static $cache = [];
    if (array_key_exists($ticketId, $cache)) {
        return $cache[$ticketId];
    }
    $st = db()->prepare('SELECT ticket_number FROM tickets WHERE id = ?');
    $st->execute([$ticketId]);
    $number = (int)($st->fetchColumn() ?: 0);
    $cache[$ticketId] = $number > 0 ? $number : $ticketId;
    return $cache[$ticketId];
}

/**
 * Neue Aufgabe mit der nächsten Nummer des Projekts, ganz unten in der Spalte. $fields: weitere Spalten der Tabelle tickets.
 * Gehört in eine Transaktion.
 */
function ticket_insert(int $projectId, int $bucketId, array $fields): int
{
    $pdo = db();
    $now = date('Y-m-d H:i:s');
    $fields += [
        'project_id' => $projectId, 'bucket_id' => $bucketId, 'sprint_id' => sprint_for_new_ticket($projectId),
        'created_at' => $now, 'updated_at' => $now,
    ];
    $pdo->prepare('UPDATE projects SET ticket_counter = ticket_counter + 1 WHERE id = ?')->execute([$projectId]);
    $st = $pdo->prepare('INSERT INTO tickets (' . implode(', ', array_keys($fields)) . ', ticket_number, position)
        VALUES (' . str_repeat('?, ', count($fields)) . '(SELECT ticket_counter FROM projects WHERE id = ?),
            (SELECT COALESCE(MAX(position), 0) + 10 FROM tickets WHERE bucket_id = ?))');
    $st->execute([...array_values($fields), $projectId, $bucketId]);
    return (int)$pdo->lastInsertId();
}

/** Die gewünschte Spalte, solange sie offen ist, sonst die erste offene */
function open_bucket(int $projectId, int $wish): int
{
    $st = db()->prepare('SELECT id FROM buckets WHERE project_id = ? ORDER BY (id = ? AND is_done = 0) DESC, is_done, position, id LIMIT 1');
    $st->execute([$projectId, $wish]);
    return (int)$st->fetchColumn() ?: throw new InvalidArgumentException('Dieses Projekt hat noch keine Spalten.');
}

function ticket_key(int $ticketId, ?int $projectId = null): string
{
    if ($ticketId <= 0) {
        return '';
    }
    if ($projectId === null) {
        $project = current_project();
        $code = (string)($project['short_code'] ?? '');
    } else {
        $code = project_code($projectId);
    }
    $number = ticket_number($ticketId);
    return $code !== '' ? $code . '-' . $number : '#' . $number;
}

function ticket_parse_key(string $key): ?array
{
    if (!preg_match('/^([A-Za-z][A-Za-z0-9]{1,7})-(\d+)$/', trim($key), $matches)) {
        return null;
    }
    $code = strtoupper($matches[1]);
    $number = (int)$matches[2];
    if ($number <= 0) {
        return null;
    }
    $st = db()->prepare('SELECT t.id, t.project_id FROM tickets t
        JOIN projects p ON p.id = t.project_id
        WHERE t.ticket_number = ? AND p.short_code = ? COLLATE NOCASE');
    $st->execute([$number, $code]);
    $row = $st->fetch();
    if (!$row) {
        // alter Schlüssel einer verschobenen Aufgabe
        $st = db()->prepare('SELECT t.id, t.project_id FROM ticket_key_aliases a
            JOIN projects p ON p.id = a.project_id
            JOIN tickets t ON t.id = a.ticket_id
            WHERE a.ticket_number = ? AND p.short_code = ? COLLATE NOCASE');
        $st->execute([$number, $code]);
        $row = $st->fetch();
    }
    if (!$row) {
        return null;
    }
    return [
        'id' => (int)$row['id'],
        'project_id' => (int)$row['project_id'],
        'code' => $code,
        'number' => $number,
    ];
}

function app_base_path(): string
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim(dirname($script), '/');
    return ($dir === '' || $dir === '.' || $dir === '/') ? '' : $dir;
}

function ticket_url(int $ticketId, ?int $projectId = null, bool $absolute = false): string
{
    $key = ticket_key($ticketId, $projectId);
    if ($key === '' || $key[0] === '#') {
        return 'index.php?view=board&ticket=' . $ticketId;
    }
    $encoded = rawurlencode($key);
    return $absolute ? notify_app_url() . '/' . $encoded : app_base_path() . '/' . $encoded;
}

function current_project_id(): int
{
    if (isset($GLOBALS['KANBAN_PROJECT'])) {
        return (int)$GLOBALS['KANBAN_PROJECT'];
    }
    static $current = null;
    if ($current !== null) {
        return $current;
    }
    $projects = projects_all();
    $sessionId = (int)($_SESSION['project_id'] ?? 0);
    foreach ($projects as $project) {
        if ((int)$project['id'] === $sessionId) {
            $current = $sessionId;
            return $current;
        }
    }
    $current = $projects ? (int)$projects[0]['id'] : 0;
    if ($current > 0) {
        $_SESSION['project_id'] = $current;
    }
    return $current;
}

function current_project(): ?array
{
    $currentId = current_project_id();
    foreach (projects_all() as $project) {
        if ((int)$project['id'] === $currentId) {
            return $project;
        }
    }
    return null;
}

/** Was app.js vom aktuellen Projekt wissen muss: Personen, Spalten, Labels, Epics und Aufgabennummern. */
function project_context(): array
{
    $projectId = current_project_id();
    $rows = static function (string $sql) use ($projectId): array {
        $st = db()->prepare($sql);
        $st->execute([$projectId]);
        return $st->fetchAll();
    };
    $pick = static fn(array $list, array $ints, array $texts): array => array_map(
        static fn(array $row): array => array_map('intval', array_intersect_key($row, array_flip($ints))) + array_intersect_key($row, array_flip($texts)),
        $list
    );
    $numbers = $rows('SELECT id, ticket_number FROM tickets WHERE project_id = ?');
    return [
        'project_id' => $projectId,
        'projectCode' => project_code($projectId),
        'project_admin' => is_project_admin(current_user(), $projectId) ? 1 : 0,
        'users' => $pick(project_users($projectId), ['id', 'is_active'], ['username', 'display_name', 'color']),
        'buckets' => $pick(get_buckets(), ['id', 'is_done', 'wip_limit', 'assignee_count', 'task_count'], ['name', 'color']),
        'labels' => $pick(labels_all(), ['id'], ['name', 'color']),
        'epics' => $pick($rows('SELECT id, title FROM tickets WHERE is_epic = 1 AND project_id = ? AND archived_at IS NULL ORDER BY title COLLATE DE'), ['id'], ['title']),
        'ticketNumbers' => (object)array_map('intval', array_column($numbers, 'ticket_number', 'id')),
    ];
}

function project_create(string $name, string $color = '#6264a7', string $code = '', ?int $creatorId = null): int
{
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 60) {
        throw new InvalidArgumentException('Bitte einen Projektnamen angeben (max. 60 Zeichen).');
    }
    if (!is_hex_color($color)) {
        throw new InvalidArgumentException('Bitte eine gültige Farbe wählen.');
    }
    $shortCode = project_code_unique($name, $code);

    $pdo = db();
    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $position = (int)$pdo->query('SELECT COALESCE(MAX(position), 0) + 10 FROM projects')->fetchColumn();
        $st = $pdo->prepare('INSERT INTO projects (name, short_code, color, position, created_at, created_by) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$name, $shortCode, $color, $position, $now, $creatorId]);
        $projectId = (int)$pdo->lastInsertId();

        $st = $pdo->prepare('INSERT INTO buckets (project_id, name, color, position, is_done, wip_limit) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$projectId, 'Backlog', '#8a8886', 10, 0, 0]);
        $st->execute([$projectId, 'To Do', '#0f6cbd', 20, 0, 6]);
        $st->execute([$projectId, 'In Arbeit', '#ca5010', 30, 0, 3]);
        $st->execute([$projectId, 'Erledigt', '#107c10', 40, 1, 0]);

        $st = $pdo->prepare('INSERT INTO board_filters (project_id, name, jql, position, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, NULL, ?, ?)');
        $st->execute([$projectId, 'Meine Aufgaben', 'assignee = currentUser()', 10, $now, $now]);
        $st->execute([$projectId, 'Offene Aufgaben', 'status != "Erledigt"', 20, $now, $now]);

        if ($creatorId !== null && $creatorId > 0) {
            $st = $pdo->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, created_at, role) VALUES (?, ?, ?, ?)');
            $st->execute([$projectId, $creatorId, $now, 'admin']);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $projectId;
}

function project_update(int $projectId, string $name, string $color, ?bool $scrumEnabled = null): void
{
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 60) {
        throw new InvalidArgumentException('Bitte einen Projektnamen angeben (max. 60 Zeichen).');
    }
    if (!is_hex_color($color)) {
        throw new InvalidArgumentException('Bitte eine gültige Farbe wählen.');
    }
    $st = db()->prepare('SELECT 1 FROM projects WHERE id = ?');
    $st->execute([$projectId]);
    if (!$st->fetchColumn()) {
        throw new InvalidArgumentException('Projekt nicht gefunden.');
    }
    if ($scrumEnabled === null) {
        $st = db()->prepare('UPDATE projects SET name = ?, color = ? WHERE id = ?');
        $st->execute([$name, $color, $projectId]);
    } else {
        $st = db()->prepare('UPDATE projects SET name = ?, color = ?, scrum_enabled = ? WHERE id = ?');
        $st->execute([$name, $color, $scrumEnabled ? 1 : 0, $projectId]);
    }
}

/** Laufender Sprint des Projekts oder null. */
function sprint_active(int $projectId): ?array
{
    $st = db()->prepare("SELECT * FROM sprints WHERE project_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
    $st->execute([$projectId]);
    return $st->fetch() ?: null;
}

/** Sprint für eine neue Aufgabe: der laufende (sonst wäre sie auf dem Board unsichtbar) oder null. */
function sprint_for_new_ticket(int $projectId): ?int
{
    $st = db()->prepare("SELECT s.id FROM sprints s JOIN projects p ON p.id = s.project_id
        WHERE s.project_id = ? AND s.status = 'active' AND p.scrum_enabled = 1 ORDER BY s.id DESC LIMIT 1");
    $st->execute([$projectId]);
    $id = (int)($st->fetchColumn() ?: 0);
    return $id > 0 ? $id : null;
}

/** Alle Sprints eines Projekts: aktiver zuerst, dann geplante, dann abgeschlossene. */
function project_sprints(int $projectId): array
{
    $st = db()->prepare("SELECT * FROM sprints WHERE project_id = ?
        ORDER BY CASE status WHEN 'active' THEN 0 WHEN 'planned' THEN 1 ELSE 2 END,
                 COALESCE(start_date, '9999-12-31'), id");
    $st->execute([$projectId]);
    return $st->fetchAll();
}

function project_delete(int $projectId): void
{
    if (projects_total_count() <= 1) {
        throw new InvalidArgumentException('Das letzte Projekt kann nicht gelöscht werden.');
    }
    $st = db()->prepare('SELECT 1 FROM projects WHERE id = ?');
    $st->execute([$projectId]);
    if (!$st->fetchColumn()) {
        throw new InvalidArgumentException('Projekt nicht gefunden.');
    }

    $pdo = db();
    $st = $pdo->prepare('SELECT id FROM tickets WHERE project_id = ?');
    $st->execute([$projectId]);
    $ticketIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM tickets WHERE project_id = ?')->execute([$projectId]);
        $pdo->prepare('DELETE FROM buckets WHERE project_id = ?')->execute([$projectId]);
        $pdo->prepare('DELETE FROM labels WHERE project_id = ?')->execute([$projectId]);
        $pdo->prepare('DELETE FROM board_filters WHERE project_id = ?')->execute([$projectId]);
        $pdo->prepare('DELETE FROM saved_searches WHERE project_id = ?')->execute([$projectId]);
        $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$projectId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    // Dateien erst löschen, wenn die Datenbank sicher geändert ist
    foreach ($ticketIds as $ticketId) {
        remove_tree(file_storage_dir($ticketId));
    }
}

/**
 * Aufgaben in ein anderes Projekt verschieben. Jede bekommt dort die nächste Nummer;
 * der alte Schlüssel bleibt als Weiterleitung. Verknüpfungen, Kommentare, Checkliste,
 * Dateien, Zeichnungen und Verlauf hängen an der Aufgaben-ID und wandern mit.
 * @return array<int, array{id:int, old:string, new:string}>
 */
function tickets_move_to_project(array $ids, int $targetProjectId, int $userId): array
{
    $pdo = db();
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $idSet = array_flip($ids);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare('SELECT t.*, b.name AS bucket_name, rb.name AS repeat_bucket FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id LEFT JOIN buckets rb ON rb.id = t.repeat_bucket_id
        WHERE t.id IN (' . $ph . ') ORDER BY t.ticket_number, t.id');
    $st->execute($ids);
    $tickets = $st->fetchAll();

    $st = $pdo->prepare('SELECT id, name FROM buckets WHERE project_id = ? ORDER BY position, id');
    $st->execute([$targetProjectId]);
    $targetBuckets = $st->fetchAll();
    if (!$targetBuckets) {
        throw new InvalidArgumentException('Das Zielprojekt hat noch keine Spalten.');
    }
    $bucketByName = [];
    foreach ($targetBuckets as $b) {
        $bucketByName[mb_strtolower(trim((string)$b['name']))] ??= (int)$b['id'];
    }
    $firstBucket = (int)$targetBuckets[0]['id'];
    $memberIds = array_flip(array_map(static fn($u) => (int)$u['id'], project_users($targetProjectId)));

    $now = date('Y-m-d H:i:s');
    $moved = [];
    $pdo->beginTransaction();
    try {
        $counter = $pdo->prepare('UPDATE projects SET ticket_counter = ticket_counter + 1 WHERE id = ?');
        $readCounter = $pdo->prepare('SELECT ticket_counter FROM projects WHERE id = ?');
        $maxPos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 10 FROM tickets WHERE bucket_id = ?');
        $alias = $pdo->prepare('INSERT OR REPLACE INTO ticket_key_aliases (project_id, ticket_number, ticket_id, created_at) VALUES (?, ?, ?, ?)');
        $update = $pdo->prepare('UPDATE tickets SET project_id = ?, ticket_number = ?, bucket_id = ?, position = ?, assignee_id = ?, epic_id = ?, sprint_id = NULL, repeat_bucket_id = ?, updated_at = ? WHERE id = ?');
        $ticketLabels = $pdo->prepare('SELECT l.name, l.color FROM ticket_labels tl JOIN labels l ON l.id = tl.label_id WHERE tl.ticket_id = ?');
        $findLabel = $pdo->prepare('SELECT id FROM labels WHERE project_id = ? AND name = ? COLLATE NOCASE');
        $makeLabel = $pdo->prepare('INSERT INTO labels (project_id, name, color, created_at) VALUES (?, ?, ?, ?)');
        $dropLabels = $pdo->prepare('DELETE FROM ticket_labels WHERE ticket_id = ?');
        $addLabel = $pdo->prepare('INSERT OR IGNORE INTO ticket_labels (ticket_id, label_id) VALUES (?, ?)');
        $orphanChildren = $pdo->prepare('UPDATE tickets SET epic_id = NULL, updated_at = ? WHERE epic_id = ? AND project_id <> ?');

        foreach ($tickets as $t) {
            $id = (int)$t['id'];
            $oldProject = (int)$t['project_id'];
            if ($oldProject === $targetProjectId) {
                continue;
            }
            $oldKey = ticket_key($id, $oldProject);

            $counter->execute([$targetProjectId]);
            $readCounter->execute([$targetProjectId]);
            $number = (int)$readCounter->fetchColumn();

            $bucketId = $bucketByName[mb_strtolower(trim((string)$t['bucket_name']))] ?? $firstBucket;
            $maxPos->execute([$bucketId]);
            $position = (int)$maxPos->fetchColumn();

            $assignee = $t['assignee_id'] !== null && isset($memberIds[(int)$t['assignee_id']]) ? (int)$t['assignee_id'] : null;
            $epic = $t['epic_id'] !== null && isset($idSet[(int)$t['epic_id']]) ? (int)$t['epic_id'] : null;

            $ticketLabels->execute([$id]);
            $labels = $ticketLabels->fetchAll();

            $alias->execute([$oldProject, (int)$t['ticket_number'], $id, $now]);
            $repeatBucket = $bucketByName[mb_strtolower(trim((string)$t['repeat_bucket']))] ?? null;
            $update->execute([$targetProjectId, $number, $bucketId, $position, $assignee, $epic, $repeatBucket, $now, $id]);

            $dropLabels->execute([$id]);
            foreach ($labels as $l) {
                $findLabel->execute([$targetProjectId, (string)$l['name']]);
                $labelId = (int)($findLabel->fetchColumn() ?: 0);
                if ($labelId === 0) {
                    $makeLabel->execute([$targetProjectId, (string)$l['name'], (string)$l['color'], $now]);
                    $labelId = (int)$pdo->lastInsertId();
                }
                $addLabel->execute([$id, $labelId]);
            }
            $moved[$id] = ['id' => $id, 'old' => $oldKey, 'number' => $number];
        }
        // Epics, die gingen: zurückgebliebene Kinder verlieren die Zuordnung
        foreach ($moved as $id => $_) {
            $orphanChildren->execute([$now, $id, $targetProjectId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $targetCode = project_code($targetProjectId);
    $out = [];
    foreach ($moved as $id => $m) {
        $newKey = $targetCode !== '' ? $targetCode . '-' . $m['number'] : '#' . $m['number'];
        ticket_event_log($id, $userId, 'update', 'project', $m['old'], $newKey);
        $out[] = ['id' => $id, 'old' => $m['old'], 'new' => $newKey];
    }
    return $out;
}

function remove_tree(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            remove_tree($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

function get_buckets(): array
{
    $projectId = current_project_id();
    $st = db()->prepare('SELECT b.*,
            (SELECT COUNT(DISTINCT t.assignee_id) FROM tickets t
                WHERE t.bucket_id = b.id AND t.assignee_id IS NOT NULL AND t.is_epic = 0 AND t.archived_at IS NULL) AS assignee_count,
            (SELECT COUNT(*) FROM tickets t
                WHERE t.bucket_id = b.id AND t.is_epic = 0 AND t.archived_at IS NULL) AS task_count
        FROM buckets b WHERE b.project_id = ? ORDER BY b.position, b.id');
    $st->execute([$projectId]);
    return $st->fetchAll();
}

function board_filter_context(int $userId): array
{
    $projectId = current_project_id();
    $epics = [];
    $st = db()->prepare('SELECT id, title FROM tickets WHERE is_epic = 1 AND project_id = ? AND archived_at IS NULL ORDER BY title COLLATE DE');
    $st->execute([$projectId]);
    foreach ($st->fetchAll() as $row) {
        $epics[] = ['id' => (int)$row['id'], 'title' => (string)$row['title']];
    }
    return [
        'users' => get_users(),
        'buckets' => get_buckets(),
        'labels' => labels_all(),
        'epics' => $epics,
        'current_user_id' => $userId,
    ];
}

function board_filters_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $st = db()->prepare('SELECT * FROM board_filters WHERE project_id = ? ORDER BY position, id');
    $st->execute([current_project_id()]);
    $cache = $st->fetchAll();
    return $cache;
}

function saved_searches_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $st = db()->prepare('SELECT s.*, u.display_name AS creator_name, u.color AS creator_color
        FROM saved_searches s
        LEFT JOIN users u ON u.id = s.created_by
        WHERE s.project_id = ?
        ORDER BY s.created_at DESC, s.id DESC');
    $st->execute([current_project_id()]);
    $cache = $st->fetchAll();
    return $cache;
}

/** Eine Aufgabe, solange sie nicht im Papierkorb liegt */
function get_ticket(int $id, ?int $projectId = null): ?array
{
    $sql = 'SELECT t.*, u.display_name AS assignee_name, u.color AS assignee_color,
            c.display_name AS creator_name, ep.title AS epic_title
        FROM tickets t
        LEFT JOIN users u ON u.id = t.assignee_id
        LEFT JOIN users c ON c.id = t.created_by
        LEFT JOIN tickets ep ON ep.id = t.epic_id
        WHERE t.id = ? AND t.deleted_at IS NULL';
    $params = [$id];
    if ($projectId !== null) {
        $sql .= ' AND t.project_id = ?';
        $params[] = $projectId;
    }
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row ?: null;
}

function labels_all(): array
{
    $st = db()->prepare('SELECT l.*, (SELECT COUNT(*) FROM ticket_labels tl
            JOIN tickets t ON t.id = tl.ticket_id
            WHERE tl.label_id = l.id AND t.project_id = l.project_id AND t.archived_at IS NULL) AS usage_count
        FROM labels l WHERE l.project_id = ? ORDER BY l.name COLLATE DE');
    $st->execute([current_project_id()]);
    return $st->fetchAll();
}

function ticket_labels(int $ticketId): array
{
    $st = db()->prepare('SELECT l.* FROM ticket_labels tl JOIN labels l ON l.id = tl.label_id
        WHERE tl.ticket_id = ? ORDER BY l.name COLLATE DE');
    $st->execute([$ticketId]);
    return $st->fetchAll();
}

function ticket_label_ids(int $ticketId): array
{
    $st = db()->prepare('SELECT label_id FROM ticket_labels WHERE ticket_id = ?');
    $st->execute([$ticketId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

function ticket_children(int $epicId): array
{
    $st = db()->prepare('SELECT t.id, t.title, t.bucket_id, t.due_date, t.assignee_id,
            b.name AS bucket_name, b.color AS bucket_color, b.is_done,
            u.display_name AS assignee_name, u.color AS assignee_color
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE t.epic_id = ? AND t.project_id = ? AND t.archived_at IS NULL
        ORDER BY b.position, t.position, t.id');
    $st->execute([$epicId, current_project_id()]);
    return $st->fetchAll();
}

function ticket_dependencies(int $ticketId): array
{
    // Verknüpfungen gelten auch über Projekte hinweg (z. B. nach dem Verschieben);
    // angezeigt wird nur, was die Person sehen darf.
    $base = 'SELECT d.id, t.id AS ticket_id, t.project_id, t.title, t.bucket_id, t.assignee_id,
            b.name AS bucket_name, b.color AS bucket_color, b.is_done,
            u.display_name AS assignee_name, u.color AS assignee_color
        FROM ticket_dependencies d
        JOIN tickets t ON t.id = %s
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE %s = ? AND t.archived_at IS NULL
        ORDER BY b.position, t.position, t.id';
    $visible = static fn(array $row): bool => can_access_project(current_user(), (int)$row['project_id']);

    $st = db()->prepare(sprintf($base, 'd.depends_on_id', 'd.ticket_id'));
    $st->execute([$ticketId]);
    $dependsOn = array_values(array_filter($st->fetchAll(), $visible));

    $st = db()->prepare(sprintf($base, 'd.ticket_id', 'd.depends_on_id'));
    $st->execute([$ticketId]);
    $blocks = array_values(array_filter($st->fetchAll(), $visible));

    return ['depends_on' => $dependsOn, 'blocks' => $blocks];
}

function dependency_would_cycle(int $ticketId, int $dependsOnId): bool
{
    if ($ticketId === $dependsOnId) {
        return true;
    }
    $seen = [];
    $stack = [$dependsOnId];
    $st = db()->prepare('SELECT depends_on_id FROM ticket_dependencies WHERE ticket_id = ?');
    while ($stack) {
        $current = (int)array_pop($stack);
        if ($current === $ticketId) {
            return true;
        }
        if (isset($seen[$current])) {
            continue;
        }
        $seen[$current] = true;
        $st->execute([$current]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $next) {
            $stack[] = (int)$next;
        }
    }
    return false;
}

function open_blockers(int $ticketId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM ticket_dependencies d
        JOIN tickets t ON t.id = d.depends_on_id
        JOIN buckets b ON b.id = t.bucket_id
        WHERE d.ticket_id = ? AND b.is_done = 0 AND t.archived_at IS NULL');
    $st->execute([$ticketId]);
    return (int)$st->fetchColumn();
}

function ticket_checklist(int $ticketId): array
{
    $st = db()->prepare('SELECT ci.*, u.display_name AS done_by_name, u.color AS done_by_color
        FROM checklist_items ci
        LEFT JOIN users u ON u.id = ci.done_by
        WHERE ci.ticket_id = ?
        ORDER BY ci.position, ci.id');
    $st->execute([$ticketId]);
    return $st->fetchAll();
}

function ticket_comments(int $ticketId): array
{
    $st = db()->prepare('SELECT c.*, u.display_name, u.color, t.requester_name
        FROM comments c
        JOIN tickets t ON t.id = c.ticket_id
        LEFT JOIN users u ON u.id = c.user_id
        WHERE c.ticket_id = ?
        ORDER BY c.created_at, c.id');
    $st->execute([$ticketId]);
    return $st->fetchAll();
}

/** Reaktionen eines Kommentars: [['emoji'=>…, 'count'=>n, 'mine'=>bool], …] */
function comment_reactions_list(int $commentId, int $viewerId): array
{
    $st = db()->prepare('SELECT emoji, COUNT(*) AS n, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine
        FROM comment_reactions WHERE comment_id = ? GROUP BY emoji ORDER BY MIN(created_at), emoji');
    $st->execute([$viewerId, $commentId]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[] = ['emoji' => (string)$row['emoji'], 'count' => (int)$row['n'], 'mine' => (int)$row['mine'] === 1];
    }
    return $out;
}

/** Reaktionen aller Kommentare einer Aufgabe, nach Kommentar-ID gruppiert. */
function comment_reactions_for_ticket(int $ticketId, int $viewerId): array
{
    $st = db()->prepare('SELECT r.comment_id, r.emoji, COUNT(*) AS n, MAX(CASE WHEN r.user_id = ? THEN 1 ELSE 0 END) AS mine, MIN(r.created_at) AS first_at
        FROM comment_reactions r JOIN comments c ON c.id = r.comment_id
        WHERE c.ticket_id = ? GROUP BY r.comment_id, r.emoji ORDER BY first_at, r.emoji');
    $st->execute([$viewerId, $ticketId]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[(int)$row['comment_id']][] = ['emoji' => (string)$row['emoji'], 'count' => (int)$row['n'], 'mine' => (int)$row['mine'] === 1];
    }
    return $out;
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

function pull_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function valid_username(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $username) === 1;
}

function validate_new_user(string $display, string $username, string $pass, string $pass2): ?string
{
    if ($display === '' || mb_strlen($display) > 80) {
        return 'Bitte einen Anzeigenamen angeben (max. 80 Zeichen).';
    }
    if (!valid_username($username)) {
        return 'Benutzername: 3–40 Zeichen, nur Buchstaben, Zahlen, Punkt, Bindestrich und Unterstrich.';
    }
    if (mb_strlen($pass) < 8) {
        return 'Das Passwort muss mindestens 8 Zeichen haben.';
    }
    if ($pass !== $pass2) {
        return 'Die Passwörter stimmen nicht überein.';
    }
    return null;
}

function get_user_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function get_user_by_username(string $username): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $row = $st->fetch();
    return $row ?: null;
}

function ticket_watchers(int $ticketId): array
{
    $st = db()->prepare('SELECT u.* FROM ticket_watchers w JOIN users u ON u.id = w.user_id WHERE w.ticket_id = ? ORDER BY u.display_name COLLATE DE');
    $st->execute([$ticketId]);
    return $st->fetchAll();
}

function is_watching(int $ticketId, int $userId): bool
{
    $st = db()->prepare('SELECT 1 FROM ticket_watchers WHERE ticket_id = ? AND user_id = ?');
    $st->execute([$ticketId, $userId]);
    return (bool)$st->fetchColumn();
}

function add_watcher(int $ticketId, int $userId): void
{
    $st = db()->prepare('INSERT OR IGNORE INTO ticket_watchers (ticket_id, user_id, created_at) VALUES (?, ?, ?)');
    $st->execute([$ticketId, $userId, date('Y-m-d H:i:s')]);
}

function remove_watcher(int $ticketId, int $userId): void
{
    $st = db()->prepare('DELETE FROM ticket_watchers WHERE ticket_id = ? AND user_id = ?');
    $st->execute([$ticketId, $userId]);
}

function extract_mentions(string $text): array
{
    if (!preg_match_all('/@([A-Za-z0-9._-]{3,40})/', $text, $matches)) {
        return [];
    }
    return array_values(array_unique($matches[1]));
}

function mention_user_ids(string $text): array
{
    $names = extract_mentions($text);
    if (!$names) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($names), '?'));
    $st = db()->prepare('SELECT * FROM users WHERE username IN (' . $placeholders . ') AND is_active = 1');
    $st->execute($names);
    $projectId = current_project_id();
    $ids = [];
    foreach ($st->fetchAll() as $row) {
        if ($projectId <= 0 || can_access_project($row, $projectId)) {
            $ids[] = (int)$row['id'];
        }
    }
    return $ids;
}

function rating_score($impact, $value, $criticality, $risk): ?int
{
    if ($impact === null || $value === null || $criticality === null || $risk === null) {
        return null;
    }
    $weighted = 0.30 * (float)$impact
        + 0.25 * (float)$value
        + 0.30 * (float)$criticality
        + 0.15 * (6.0 - (float)$risk);
    $score = (int)round(($weighted - 1.0) / 4.0 * 100.0);
    return max(0, min(100, $score));
}

function rating_summary(int $ticketId): array
{
    $st = db()->prepare('SELECT COUNT(*) AS cnt,
            SUM(CASE WHEN tr.abstained = 0 THEN 1 ELSE 0 END) AS vote_count,
            SUM(CASE WHEN tr.abstained = 1 THEN 1 ELSE 0 END) AS abstain_count,
            AVG(CASE WHEN tr.abstained = 0 THEN tr.impact END) AS avg_impact,
            AVG(CASE WHEN tr.abstained = 0 THEN tr.value END) AS avg_value,
            AVG(CASE WHEN tr.abstained = 0 THEN tr.criticality END) AS avg_criticality,
            AVG(CASE WHEN tr.abstained = 0 THEN tr.risk END) AS avg_risk
        FROM ticket_ratings tr
        JOIN tickets t ON t.id = tr.ticket_id
        JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = tr.user_id
        JOIN users u ON u.id = tr.user_id AND u.is_active = 1
        WHERE tr.ticket_id = ?');
    $st->execute([$ticketId]);
    $row = $st->fetch() ?: [];
    $count = (int)($row['vote_count'] ?? 0);
    $abstainCount = (int)($row['abstain_count'] ?? 0);
    return [
        'count' => $count,
        'abstain_count' => $abstainCount,
        'total_count' => (int)($row['cnt'] ?? 0),
        'impact' => $count > 0 ? round((float)$row['avg_impact'], 1) : null,
        'value' => $count > 0 ? round((float)$row['avg_value'], 1) : null,
        'criticality' => $count > 0 ? round((float)$row['avg_criticality'], 1) : null,
        'risk' => $count > 0 ? round((float)$row['avg_risk'], 1) : null,
        'score' => $count > 0 ? rating_score($row['avg_impact'], $row['avg_value'], $row['avg_criticality'], $row['avg_risk']) : null,
    ];
}

function user_rating(int $ticketId, int $userId): ?array
{
    $st = db()->prepare('SELECT value, impact, criticality, risk, abstained FROM ticket_ratings WHERE ticket_id = ? AND user_id = ?');
    $st->execute([$ticketId, $userId]);
    $row = $st->fetch();
    if (!$row) {
        return null;
    }
    return [
        'value' => (int)$row['value'],
        'impact' => (int)$row['impact'],
        'criticality' => (int)$row['criticality'],
        'risk' => (int)$row['risk'],
        'abstained' => (int)$row['abstained'],
    ];
}

function score_class($score): string
{
    if ($score === null) {
        return '';
    }
    if ((int)$score >= 70) {
        return 'score-high';
    }
    if ((int)$score >= 40) {
        return 'score-mid';
    }
    return 'score-low';
}

function ticket_event_log(int $ticketId, ?int $userId, string $kind, ?string $field = null, ?string $oldValue = null, ?string $newValue = null): void
{
    $st = db()->prepare('INSERT INTO ticket_events (ticket_id, user_id, kind, field, old_value, new_value, created_at, automated) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $st->execute([$ticketId, $userId, $kind, $field, $oldValue, $newValue, date('Y-m-d H:i:s'), $userId === null ? 1 : 0]);
    automation_enqueue($ticketId, $userId, $kind, $field, $oldValue, $newValue);
    if ($kind === 'update' && ($field === 'bucket' || $field === 'repeat')) {
        repeat_enqueue($ticketId, $userId);
    }
}

function ticket_event_text(array $e): string
{
    $short = function (?string $value): string {
        $value = trim((string)$value);
        return mb_strlen($value) > 120 ? mb_substr($value, 0, 117) . '…' : $value;
    };
    $old = $short($e['old_value'] ?? '');
    $new = $short($e['new_value'] ?? '');
    $noun = !empty($e['is_epic']) ? 'Epic' : 'Aufgabe';

    switch ((string)$e['kind']) {
        case 'created':
            if ($e['field'] === 'form') {
                return 'Anfrage von ' . $new;
            }
            return $noun . ' erstellt' . ($new !== '' ? ($e['field'] === 'copy' ? ', Kopie von ' : ', Wiederholung von ') . $new : '');
        case 'update':
            switch ((string)$e['field']) {
                case 'title':
                    return 'Titel: „' . $old . '“ → „' . $new . '“';
                case 'description':
                    return 'Kurzbeschreibung geändert';
                case 'summary':
                    return 'Zusammenfassung geändert';
                case 'priority':
                    return 'Priorität: ' . $old . ' → ' . $new;
                case 'assignee':
                    return 'Zuweisung: ' . ($old !== '' ? $old : 'Niemand') . ' → ' . ($new !== '' ? $new : 'Niemand');
                case 'start_date':
                    return 'Startdatum: ' . ($old !== '' ? fmt_date($old) : '–') . ' → ' . ($new !== '' ? fmt_date($new) : '–');
                case 'due_date':
                    return 'Fälligkeit: ' . ($old !== '' ? fmt_date($old) : '–') . ' → ' . ($new !== '' ? fmt_date($new) : '–');
                case 'bucket':
                    return 'Status: ' . $old . ' → ' . $new;
                case 'epic':
                    return 'Epic: ' . ($old !== '' ? $old : '–') . ' → ' . ($new !== '' ? $new : '–');
                case 'labels':
                    return 'Labels: ' . ($new !== '' ? $new : '–');
                case 'project':
                    return 'Verschoben: ' . $old . ' → ' . $new;
                case 'issue_type':
                    return 'Typ: ' . ($old !== '' ? $old : '–') . ' → ' . ($new !== '' ? $new : '–');
                case 'repeat':
                    return 'Wiederholen: ' . ($old !== '' ? $old : 'Nie') . ' → ' . ($new !== '' ? $new : 'Nie');
            }
            return $noun . ' geändert';
        case 'repeat_next':
            return 'Nächste Aufgabe angelegt: ' . $new;
        case 'repeat_back':
            return 'Nächste Aufgabe wieder entfernt: ' . $new;
        case 'automation':
            return 'Automatik „' . $old . '“: ' . $new;
        case 'dependency_add':
            return 'Abhängigkeit hinzugefügt: wartet auf ' . $new;
        case 'dependency_remove':
            return 'Abhängigkeit entfernt: ' . $new;
        case 'checklist_add':
            return 'Checklistenpunkt hinzugefügt: „' . $new . '“';
        case 'checklist_done':
            return 'Checklistenpunkt erledigt: „' . $new . '“';
        case 'checklist_open':
            return 'Checklistenpunkt wieder offen: „' . $new . '“';
        case 'checklist_edit':
            return 'Checklistenpunkt geändert: „' . $new . '“';
        case 'checklist_delete':
            return 'Checklistenpunkt entfernt: „' . $new . '“';
        case 'comment':
            return match ($e['field']) {
                'in' => 'Nachricht: „' . $new . '“',
                'out' => 'Nachricht an ' . $old . ': „' . $new . '“',
                default => 'Kommentar: „' . $new . '“',
            };
        case 'request_done':
            return $e['field'] === 'failed' ? 'E-Mail an ' . $new . ', dass es erledigt ist, ging nicht raus' : 'E-Mail an ' . $new . ': Anfrage erledigt';
        case 'comment_delete':
            return 'Kommentar gelöscht';
        case 'comment_edit':
            return 'Kommentar bearbeitet: „' . $new . '“';
        case 'file_add':
            return 'Datei angehängt: ' . $new;
        case 'file_delete':
            return 'Datei entfernt: ' . $new;
        case 'rating':
            return 'Bewertung: ' . $new;
        case 'sketch_add':
            return 'Zeichnung erstellt: ' . $new;
        case 'archived':
            return $noun . ' archiviert';
        case 'restored':
            return $noun . ' aus dem Archiv geholt';
        case 'deleted':
            return $noun . ' gelöscht';
        case 'undeleted':
            return $noun . ' aus dem Papierkorb geholt';
    }
    return 'Änderung';
}

/** Name zu Kommentar, Datei oder Verlaufseintrag; ohne Person: Anfragende, Formular, Automatik oder gelöschtes Konto. */
function author_label(array $row): string
{
    if ($row['user_id'] !== null) {
        return (string)($row['display_name'] ?? 'Gelöschter Nutzer');
    }
    if (($row['channel'] ?? $row['field'] ?? '') === 'in') {
        return (string)$row['requester_name'];
    }
    if (($row['field'] ?? '') === 'form') {
        return 'Formular';
    }
    return !empty($row['automated']) ? 'Automatik' : 'Gelöschter Nutzer';
}

function ticket_events_list(int $ticketId, int $limit = 120): array
{
    $limit = max(1, min(500, $limit));
    $st = db()->prepare('SELECT e.*, u.display_name, u.color, t.is_epic, t.requester_name FROM ticket_events e LEFT JOIN users u ON u.id = e.user_id LEFT JOIN tickets t ON t.id = e.ticket_id WHERE e.ticket_id = ? ORDER BY e.id DESC LIMIT ' . $limit);
    $st->execute([$ticketId]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[] = [
            'id' => (int)$row['id'],
            'kind' => $row['kind'],
            'text' => ticket_event_text($row),
            'created_at' => $row['created_at'],
            'ago' => time_ago($row['created_at']),
            'display_name' => author_label($row),
            'color' => $row['user_id'] === null ? '#8a8886' : $row['color'],
        ];
    }
    return $out;
}

function notification_add(int $userId, ?int $ticketId, ?int $actorId, string $kind, string $text): void
{
    if ($userId <= 0 || !empty($GLOBALS['KANBAN_AUTOMATION_DRY'])) {
        return;
    }
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '') {
        return;
    }
    if (mb_strlen($text) > 400) {
        $text = mb_substr($text, 0, 397) . '…';
    }
    $st = db()->prepare('INSERT INTO notifications (user_id, ticket_id, actor_id, kind, text, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)');
    $st->execute([$userId, $ticketId, $actorId, $kind, $text, date('Y-m-d H:i:s')]);
    push_later((int)db()->lastInsertId());
}

function notifications_unread_count(int $userId): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notifications n WHERE n.user_id = ? AND n.is_read = 0 AND ' . NOTES_NOT_IN_TRASH);
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function ticket_files(int $ticketId): array
{
    $st = db()->prepare('SELECT f.*, u.display_name, u.color, t.requester_name FROM ticket_files f
        JOIN tickets t ON t.id = f.ticket_id LEFT JOIN users u ON u.id = f.user_id WHERE f.ticket_id = ? ORDER BY f.id DESC');
    $st->execute([$ticketId]);
    return $st->fetchAll();
}

function file_storage_dir(int $ticketId): string
{
    return DATA_DIR . '/files/' . $ticketId;
}

function calendar_token_ensure(array $user, bool $regenerate = false): string
{
    $token = trim((string)($user['calendar_token'] ?? ''));
    if (!$regenerate && $token !== '') {
        return $token;
    }
    $token = bin2hex(random_bytes(16));
    $st = db()->prepare('UPDATE users SET calendar_token = ? WHERE id = ?');
    $st->execute([$token, (int)$user['id']]);
    return $token;
}

/**
 * Zusätzliche Felder aus der tickets-Tabelle, die in Spaltenauswahl und CSV
 * automatisch auftauchen. Interne Spalten werden ausgeblendet.
 *
 * @return array<string, string> Spaltenname => SQLite-Typ
 */
function search_auto_ticket_columns(): array
{
    static $auto = null;
    if ($auto !== null) {
        return $auto;
    }

    $auto = [];
    $internal = [
        'id', 'project_id', 'bucket_id', 'title', 'description', 'summary', 'priority',
        'assignee_id', 'due_date', 'created_by', 'position', 'created_at',
        'updated_at', 'is_epic', 'epic_id', 'ticket_number', 'issue_type', 'parent_id',
        'score', 'checklist', 'comments', 'files', 'relations', 'labels',
        'status', 'assignee', 'due', 'epic', 'type', 'board', 'archived_at', 'archived_by',
        'repeat_rule', 'requester_name', 'requester_email', 'deleted_at', 'deleted_by', 'deleted_children',
    ];
    try {
        $columns = db()->query('PRAGMA table_info(tickets)')->fetchAll();
    } catch (Throwable $e) {
        $columns = [];
    }
    foreach ($columns as $column) {
        $name = (string)($column['name'] ?? '');
        if ($name === '' || in_array($name, $internal, true)) {
            continue;
        }
        if (substr($name, -3) === '_id' || preg_match('/(token|secret|password|hash)/i', $name) === 1) {
            continue;
        }
        $auto[$name] = strtolower((string)($column['type'] ?? ''));
    }
    return $auto;
}

/** JQL kommt base64-codiert an; im Klartext hält die Firewall mancher Hoster sie für einen Angriff. */
function jql_decode(string $encoded): string
{
    return mb_substr(trim(mb_scrub((string)base64_decode(strtr($encoded, '-_', '+/')))), 0, 2000);
}

/** Zusatzspalten mit deutschem Namen; nur diese stehen ohne Auswahl in der Liste. */
function search_known_columns(): array
{
    return [
        'start_date' => 'Startdatum',
        'end_date' => 'Enddatum',
        'customer' => 'Kunde',
        'client' => 'Kunde',
        'estimate' => 'Aufwand',
        'effort' => 'Aufwand',
        'cost' => 'Kosten',
        'notes' => 'Notizen',
        'url' => 'Link',
        'link' => 'Link',
    ];
}

function search_column_label(string $name): string
{
    $known = search_known_columns();
    if (isset($known[$name])) {
        return $known[$name];
    }
    return mb_convert_case(str_replace(['_', '-'], ' ', $name), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Spalten der Suchtreffer-Liste. key => [label, sort, default].
 * Die Reihenfolge bestimmt die Spaltenreihenfolge in Tabelle und CSV.
 * Neue Spalten der tickets-Tabelle werden automatisch ergänzt; ohne deutschen Namen nur zum Zuschalten.
 */
function search_columns(): array
{
    static $columns = null;
    if ($columns !== null) {
        return $columns;
    }

    $columns = [
        'id' => ['label' => 'ID', 'sort' => 'id', 'default' => true],
        'title' => ['label' => 'Aufgabe', 'sort' => 'title', 'default' => true],
        'status' => ['label' => 'Status', 'sort' => 'status', 'default' => true],
        'assignee' => ['label' => 'Bearbeiter', 'sort' => 'assignee', 'default' => true],
        'priority' => ['label' => 'Priorität', 'sort' => 'priority', 'default' => true],
        // Ohne Bewertungen aus dem Poker bliebe die Spalte leer
        'score' => ['label' => 'Score', 'sort' => 'score', 'default' => (bool)db()->query('SELECT EXISTS (SELECT 1 FROM ticket_ratings)')->fetchColumn(), 'computed' => true],
        'due' => ['label' => 'Frist', 'sort' => 'due', 'default' => true],
        'repeat' => ['label' => 'Wiederholung', 'sort' => 'repeat', 'default' => false],
        'labels' => ['label' => 'Labels', 'sort' => null, 'default' => true],
        'epic' => ['label' => 'Epic', 'sort' => 'epic', 'default' => true],
        'checklist' => ['label' => 'Checkliste', 'sort' => 'checklist', 'default' => false, 'computed' => true],
        'comments' => ['label' => 'Kommentare', 'sort' => 'comments', 'default' => false, 'computed' => true],
        'files' => ['label' => 'Dateien', 'sort' => 'files', 'default' => false, 'computed' => true],
        'relations' => ['label' => 'Verknüpfungen', 'sort' => 'relations', 'default' => false, 'computed' => true],
        'created' => ['label' => 'Erstellt', 'sort' => 'created', 'default' => false],
        'updated' => ['label' => 'Geändert', 'sort' => 'updated', 'default' => false],
        'type' => ['label' => 'Typ', 'sort' => 'type', 'default' => false],
        'requester' => ['label' => 'Anfrage von', 'sort' => 'requester', 'default' => false],
    ];

    foreach (search_auto_ticket_columns() as $name => $type) {
        if (isset($columns[$name])) {
            continue;
        }
        $columns[$name] = [
            'label' => search_column_label($name),
            'sort' => $name,
            'default' => isset(search_known_columns()[$name]),
            'auto' => true,
            'type' => $type,
        ];
    }

    return $columns;
}

function search_column_defaults(): array
{
    $defaults = [];
    foreach (search_columns() as $key => $column) {
        if (!empty($column['default'])) {
            $defaults[] = $key;
        }
    }
    return $defaults;
}

function search_csv_value(string $column, array $row): string
{
    switch ($column) {
        case 'id':
            return ticket_key((int)$row['id'], isset($row['project_id']) ? (int)$row['project_id'] : null);
        case 'title':
            return (string)$row['title'];
        case 'status':
            return (string)($row['bucket_name'] ?? '');
        case 'assignee':
            return (string)($row['assignee_name'] ?? '');
        case 'priority':
            $map = priorities();
            return (string)($map[(string)$row['priority']] ?? $row['priority']);
        case 'score':
            return isset($row['score_value']) && $row['score_value'] !== null ? (string)(int)$row['score_value'] : '';
        case 'due':
            return (string)($row['due_date'] ?? '');
        case 'repeat':
            return repeat_label((string)$row['repeat_rule']);
        case 'labels':
            return (string)($row['label_names'] ?? '');
        case 'epic':
            return (string)($row['epic_title'] ?? '');
        case 'checklist':
            $total = (int)($row['checklist_total'] ?? 0);
            return $total > 0 ? (int)($row['checklist_done'] ?? 0) . '/' . $total : '';
        case 'comments':
            return (string)(int)($row['comment_count'] ?? 0);
        case 'files':
            return (string)(int)($row['file_count'] ?? 0);
        case 'relations':
            return (string)(int)($row['relation_count'] ?? 0);
        case 'created':
            return (string)($row['created_at'] ?? '');
        case 'updated':
            return (string)($row['updated_at'] ?? '');
        case 'type':
            return issue_type_label($row);
        case 'requester':
            return trim($row['requester_name'] . ' ' . $row['requester_email']);
    }
    return (string)($row[$column] ?? '');
}

function search_csv_line(array $fields): string
{
    $out = [];
    foreach ($fields as $field) {
        $field = str_replace(["\r\n", "\r"], "\n", (string)$field);
        // Formel-Einschleusung: Excel/LibreOffice führen =, +, -, @ am Zellanfang aus.
        if ($field !== '' && strpbrk($field[0], "=+-@\t") !== false && !is_numeric($field)) {
            $field = "'" . $field;
        }
        if (preg_match('/[;"\n]/', $field) === 1) {
            $field = '"' . str_replace('"', '""', $field) . '"';
        }
        $out[] = $field;
    }
    return implode(';', $out) . "\r\n";
}
