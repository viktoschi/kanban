<?php
declare(strict_types=1);

/*
 * Gespräch mit Leuten, die über das Formular gefragt haben und kein Konto haben.
 * Zu jeder Anfrage gehört eine Zeile in ticket_requests: der geheime Link ihrer Seite (form.php?a=…) und Titel und Text, wie sie
 * ankamen. Was danach an der Aufgabe geändert wird, bleibt intern. Auf der Seite stehen sonst nur Kommentare und Dateien mit
 * channel 'in' (von ihnen) oder 'out' (an sie); bei allen anderen ist channel leer.
 */

const REQUEST_MAX_FILES = 5;
const REQUEST_FILE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'txt', 'csv', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp'];

/** Anfrage zu einer Aufgabe, oder null, wenn sie nicht über das Formular kam oder im Papierkorb liegt */
function ticket_request(int $ticketId): ?array
{
    return request_find('r.ticket_id = ?', $ticketId);
}

function request_by_token(string $token): ?array
{
    return request_find('r.token = ?', $token);
}

function request_find(string $where, int|string $value): ?array
{
    $st = db()->prepare("SELECT r.*, t.project_id, t.assignee_id, t.requester_name, t.requester_email, t.created_at, p.name AS project_name,
            b.is_done = 1 OR t.archived_at IS NOT NULL AS is_closed
        FROM ticket_requests r
        JOIN tickets t ON t.id = r.ticket_id
        JOIN projects p ON p.id = t.project_id
        JOIN buckets b ON b.id = t.bucket_id
        WHERE $where AND t.deleted_at IS NULL");
    $st->execute([$value]);
    return $st->fetch() ?: null;
}

function request_key(array $request): string
{
    return ticket_key((int)$request['ticket_id'], (int)$request['project_id']);
}

/** Nachrichten in beide Richtungen, älteste zuerst */
function request_messages(int $ticketId): array
{
    return array_values(array_filter(ticket_comments($ticketId), static fn (array $c): bool => $c['channel'] !== '' && $c['deleted_at'] === null));
}

/** Markdown für die Seite einer Anfrage. Dateien kommen dort über den Link der Anfrage, sonst bräuchte man ein Konto. */
function request_html(array $request, string $text): string
{
    return (string)preg_replace('/"file\.php\?id=(\d+)"/', '"form.php?a=' . $request['token'] . '&amp;file=$1"', markdown_render($text));
}

/** Datei auf der Seite einer Anfrage. Null, wenn sie dort nicht steht; mit einer gelöschten Nachricht ist auch ihre Datei weg. */
function request_file(array $request, int $fileId): ?array
{
    $texts = [$request['text'], ...array_column(request_messages((int)$request['ticket_id']), 'text')];
    if (!str_contains(implode("\n", $texts), '](file.php?id=' . $fileId . ')')) {
        return null;
    }
    $st = db()->prepare("SELECT * FROM ticket_files WHERE id = ? AND ticket_id = ? AND channel <> ''");
    $st->execute([$fileId, $request['ticket_id']]);
    return $st->fetch() ?: null;
}

/** E-Mail an die Person hinter einer Anfrage. false, wenn der Mailserver sie nicht annimmt. */
function request_mail(array $request, string $message): bool
{
    return notify_mail($request['requester_email'], 'Anfrage ' . request_key($request) . ': ' . $request['title'], implode("\n", [
        'Hallo ' . $request['requester_name'] . ',',
        '',
        $message,
        '',
        'Hier geht es zur Anfrage: ' . notify_app_url() . '/form.php?a=' . $request['token'],
        'Bitte dort antworten, Antworten auf diese E-Mail kommen nicht an.',
    ]), $request['project_name']);
}

/**
 * Nachricht aus dem Projekt verschicken, bevor sie als Kommentar mit channel 'out' gespeichert wird.
 * Ohne brauchbare E-Mail-Adresse steht sie nur auf der Seite der Anfrage.
 * @throws InvalidArgumentException wenn sie nicht rausgeht; dann soll auch nichts gespeichert werden
 */
function request_send(array $request, string $author, string $text): void
{
    preg_match_all('/\]\(file\.php\?id=(\d+)\)/', $text, $links);
    $files = array_unique($links[1]);
    if (array_diff($files, array_column(ticket_files((int)$request['ticket_id']), 'id'))) {
        throw new InvalidArgumentException('Eine Datei im Text gehört zu einer anderen Aufgabe. Bitte hier noch einmal anhängen.');
    }
    if (notify_email_valid($request['requester_email'])
        && !request_mail($request, 'zur Anfrage „' . $request['title'] . '“ gibt es eine Antwort von ' . $author . ":\n\n" . markdown_mail($text))) {
        throw new InvalidArgumentException('Die E-Mail an ' . $request['requester_email'] . ' ging nicht raus. Es ist nichts gespeichert, bitte versuche es gleich noch einmal.');
    }
    $share = db()->prepare("UPDATE ticket_files SET channel = 'out' WHERE id = ? AND channel = ''");
    foreach ($files as $fileId) {
        $share->execute([$fileId]);
    }
}

/** Bescheid geben, wenn Anfragen seit zehn Minuten erledigt sind; bis dahin lässt sich ein Versehen zurücknehmen. Läuft in cron.php. */
function request_done_mails(): int
{
    $pdo = db();
    $pdo->exec('UPDATE ticket_requests SET done_sent_at = NULL WHERE done_sent_at IS NOT NULL
        AND ticket_id IN (SELECT t.id FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE b.is_done = 0)');
    $st = $pdo->prepare('SELECT t.id, COALESCE(f.done_mail, 1) AS wanted
        FROM ticket_requests r
        JOIN tickets t ON t.id = r.ticket_id
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN project_forms f ON f.project_id = t.project_id
        WHERE r.done_sent_at IS NULL AND b.is_done = 1 AND t.deleted_at IS NULL AND t.updated_at < ?');
    $st->execute([date('Y-m-d H:i:s', time() - 600)]);
    // auch ohne E-Mail abhaken, sonst kämen beim Einschalten alle alten auf einmal
    $mark = $pdo->prepare('UPDATE ticket_requests SET done_sent_at = ? WHERE ticket_id = ? AND done_sent_at IS NULL');
    $count = 0;
    foreach ($st->fetchAll() as $row) {
        $mark->execute([date('Y-m-d H:i:s'), $row['id']]);
        $request = ticket_request((int)$row['id']);
        if ($mark->rowCount() === 0 || (int)$row['wanted'] === 0 || !$request || !notify_email_valid($request['requester_email'])) {
            continue;
        }
        $sent = request_mail($request, 'die Anfrage „' . $request['title'] . '“ ist erledigt. Ist doch noch etwas offen, einfach auf der Seite der Anfrage antworten.');
        ticket_event_log((int)$row['id'], null, 'request_done', $sent ? null : 'failed', null, $request['requester_name']);
        $count += (int)$sent;
    }
    return $count;
}

/** Was an einer Nachricht von der Seite einer Anfrage nicht stimmt, oder null. $in wie bei form_suspicious() */
function request_error(string $text, array $in, array $files): ?string
{
    if (form_suspicious($in)) {
        return 'Das hat nicht geklappt. Bitte noch einmal auf „Senden“ klicken.';
    }
    if ($text === '' && !$files) {
        return 'Bitte eine Nachricht schreiben.';
    }
    return mb_strlen($text) > 5000 ? 'Die Nachricht ist zu lang, höchstens 5000 Zeichen.' : null;
}

/** Was an den Dateien einer Anfrage nicht geht, oder null */
function request_files_problem(array $files): ?string
{
    if (count($files) > REQUEST_MAX_FILES) {
        return 'Bitte höchstens ' . REQUEST_MAX_FILES . ' Dateien auf einmal.';
    }
    foreach ($files as $file) {
        $problem = in_array(strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)), REQUEST_FILE_TYPES, true)
            ? file_problem($file) : 'Diese Art von Datei geht hier nicht. Erlaubt sind Bilder, PDF, Text und Dateien aus Word, Excel und PowerPoint.';
        if ($problem !== null) {
            return '„' . $file['name'] . '“: ' . $problem;
        }
    }
    return null;
}

/** Dateien von Anfragenden ablegen. Zurück kommt ihr Text mit den Bildern und Links darunter. */
function request_files_store(int $ticketId, string $text, array $files): string
{
    $lines = [];
    foreach ($files as $file) {
        try {
            $stored = file_store($ticketId, null, $file['tmp_name'], $file['name'], 'in');
            $lines[] = (in_array($stored['mime'], SHOWN_IMAGES, true) ? '!' : '') . '[' . strtr($stored['name'], '[]`', "()'") . '](file.php?id=' . $stored['id'] . ')';
        } catch (Throwable $e) {
            // die Anfrage selbst ist wichtiger als eine Datei, die sich nicht ablegen lässt
            server_error($e, 'Datei zu einer Anfrage');
            $lines[] = 'Eine Datei kam nicht an: ' . strtr($file['name'], '[]`', "()'");
        }
    }
    return trim($text . "\n\n" . implode("\n\n", $lines));
}

/**
 * Nachricht von der Seite einer Anfrage als Kommentar ablegen. false: Genau diese war schon da.
 * @throws InvalidArgumentException wenn gerade zu viel kommt
 */
function request_reply(array $request, string $text, string $nonce, string $ip, array $files = []): bool
{
    $pdo = db();
    $ticketId = (int)$request['ticket_id'];
    $pdo->beginTransaction();
    try {
        if (!form_admit((int)$request['project_id'], $nonce, $ip, $files)) {
            $pdo->commit();
            return false;
        }
        $pdo->prepare("INSERT INTO comments (ticket_id, user_id, text, created_at, channel) VALUES (?, NULL, ?, ?, 'in')")
            ->execute([$ticketId, $text, date('Y-m-d H:i:s')]);
        $commentId = $pdo->lastInsertId();
        form_remember((int)$request['project_id'], $ticketId, $nonce, $ip, $files);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    if ($files) {
        $text = request_files_store($ticketId, $text, $files);
        $pdo->prepare('UPDATE comments SET text = ? WHERE id = ?')->execute([$text, $commentId]);
    }
    ticket_event_log($ticketId, null, 'comment', 'in', null, $text);
    run_follow_ups();
    after_response(static fn () => request_reply_notify($ticketId, $text));
    return true;
}

/** Eine Antwort von außen erfahren Bearbeiter und Beobachter, ohne solche die Admins */
function request_reply_notify(int $ticketId, string $text): void
{
    $request = ticket_request($ticketId);
    if (!$request) {
        return;
    }
    $people = [];
    foreach ([...array_column(ticket_watchers($ticketId), 'id'), (int)$request['assignee_id']] as $userId) {
        $person = get_user_by_id((int)$userId);
        if ($person && (int)$person['is_active'] === 1 && can_access_project($person, (int)$request['project_id'])) {
            $people[(int)$userId] = (int)$userId;
        }
    }
    $ticket = get_ticket($ticketId);
    request_tell($people ?: request_admins((int)$request['project_id']), $ticket,
        $request['requester_name'] . ' hat auf „' . $ticket['title'] . '“ geantwortet.', 'Antwort von ' . $request['requester_name'] . ': ' . $ticket['title'],
        $request['requester_name'] . ' hat auf „' . $ticket['title'] . "“ geantwortet:\n\n" . markdown_mail($text));
}

/** Projekt-Admins, ohne solche die System-Admins */
function request_admins(int $projectId): array
{
    $st = db()->prepare("SELECT u.id FROM users u JOIN project_members m ON m.user_id = u.id
        WHERE m.project_id = ? AND m.role = 'admin' AND u.is_active = 1");
    $st->execute([$projectId]);
    return $st->fetchAll(PDO::FETCH_COLUMN)
        ?: db()->query('SELECT id FROM users WHERE is_admin = 1 AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
}

/** Leuten im Projekt Bescheid geben, im Briefkasten und, wer das will, per E-Mail */
function request_tell(array $people, array $ticket, string $note, string $subject, string $message): void
{
    foreach ($people as $userId) {
        notification_add((int)$userId, (int)$ticket['id'], null, 'request', $note);
        $person = get_user_by_id((int)$userId);
        if ((int)$person['notify_email'] === 1 && notify_email_valid($person['email'])) {
            notify_mail_later($person['email'], $subject, 'Hallo ' . $person['display_name'] . ",\n\n" . $message
                . "\n\nAufgabe öffnen: " . ticket_url((int)$ticket['id'], (int)$ticket['project_id'], true));
        }
    }
}
