<?php
/**
 * Funktionstest ohne Browser: ruft api_handle() mit einer Wegwerf-Datenbank auf.
 *   KANBAN_DATA=$(mktemp -d) php tests/smoke.php          Hauptlauf
 *   KANBAN_DATA=… php tests/smoke.php downgrade           danach: Datenbank auf den Stand vor 1.55 bringen
 *   KANBAN_DATA=… php tests/smoke.php upgrade             und den Umbau prüfen (eigener Prozess)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || !getenv('KANBAN_DATA')) {
    exit("Nur auf der Kommandozeile und mit KANBAN_DATA (Wegwerf-Ordner).\n");
}
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    if (error_reporting() & $no) {
        throw new ErrorException($msg, 0, $no, $file, $line);
    }
    return false;
});
define('KANBAN_NO_SESSION', true);
define('KANBAN_API_EMBED', true);
define('KANBAN_API_CAPTURE', true);
$_SESSION = [];
$_GET = ['q' => ['x'], 'view' => 'board'];
$_SERVER += ['HTTP_HOST' => 'localhost', 'SCRIPT_NAME' => '/kanban/api.php'];
require dirname(__DIR__) . '/api.php';

$checks = 0;
function check(string $what, bool $ok): void
{
    global $checks;
    $checks++;
    echo ($ok ? 'ok     ' : 'FEHLER ') . $what . "\n";
    if (!$ok) {
        exit(1);
    }
}
function call(string $action, array $input, array $user): array
{
    $GLOBALS['KANBAN_TOKEN_USER'] = $user;
    try {
        api_handle($action, $input, $user);
    } catch (ApiOutput $out) {
        if (!empty($out->data['ok'])) {
            automation_flush();
        }
        return $out->data;
    } catch (InvalidArgumentException $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
    return ['ok' => false, 'error' => 'keine Antwort'];
}
function value(string $sql, array $params = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchColumn();
}
function comments_of(int $ticket, array $user): array
{
    return array_column(call('ticket.get', ['id' => $ticket], $user)['comments'], null, 'id');
}

if (($argv[1] ?? '') === 'downgrade') {
    // Datenbank wie vor 1.55: die neuen Spalten gibt es noch nicht
    $old = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $before = (int)$old->query("SELECT COUNT(*) FROM comments WHERE automated = 1")->fetchColumn();
    foreach (['comments.automated', 'comments.deleted_at', 'ticket_events.automated', 'projects.folio_space', 'automation_mail_count.ai'] as $c) {
        [$table, $column] = explode('.', $c);
        $old->exec("ALTER TABLE $table DROP COLUMN $column");
    }
    $foreign = (int)$old->query("SELECT id FROM sprints LIMIT 1")->fetchColumn();
    $old->exec("UPDATE tickets SET sprint_id = $foreign WHERE project_id <> (SELECT project_id FROM sprints WHERE id = $foreign)");
    // im Test entsteht alles in derselben Sekunde; der Umbau unterscheidet aber nach der Zeit
    $old->exec("UPDATE comments SET created_at = '2020-01-01 09:00:00' WHERE text = 'von Ben'");
    // Kommentar eines gelöschten Kontos, lange vor jeder Automatik
    $old->exec("INSERT INTO comments (ticket_id, user_id, text, created_at) VALUES (1, NULL, 'altes Konto', '2020-01-01 10:00:00')");
    file_put_contents(DATA_DIR . '/before', (string)$before);
    unlink(DATA_DIR . '/schema.stamp');
    exit;
}
if (($argv[1] ?? '') === 'upgrade') {
    $before = (int)file_get_contents(DATA_DIR . '/before');
    check('Umbau: Automatik-Kommentare erkannt', $before > 0 && (int)value('SELECT COUNT(*) FROM comments WHERE automated = 1') === $before);
    check('Umbau: gelöschtes Konto ist keine Automatik', (int)value("SELECT automated FROM comments WHERE text = 'altes Konto'") === 0);
    check('Umbau: fremde Sprints entfernt', (int)value('SELECT COUNT(*) FROM tickets t JOIN sprints s ON s.id = t.sprint_id WHERE s.project_id <> t.project_id') === 0);
    echo "$checks Prüfungen bestanden\n";
    exit;
}

$now = date('Y-m-d H:i:s');
$mk = db()->prepare('INSERT INTO users (username, display_name, password_hash, is_admin, is_active, created_at) VALUES (?, ?, ?, ?, 1, ?)');
$mk->execute(['anna', 'Anna', 'x', 1, $now]);
$anna = get_user_by_id((int)db()->lastInsertId());
$mk->execute(['ben', 'Ben', 'x', 1, $now]);
$ben = get_user_by_id((int)db()->lastInsertId());
$GLOBALS['KANBAN_TOKEN_USER'] = $anna;
$p1 = project_create('Eins', '#6264a7', 'EINS', (int)$anna['id']);
$p2 = project_create('Zwei', '#6264a7', 'ZWEI', (int)$anna['id']);
$GLOBALS['KANBAN_PROJECT'] = $p1;
$bucket = (int)value('SELECT id FROM buckets WHERE project_id = ? ORDER BY position LIMIT 1', [$p1]);

// Sprint
$plain = call('ticket.create', ['bucket_id' => $bucket, 'title' => 'ohne Sprint'], $anna);
check('ohne Scrum kein Sprint', $plain['ok'] && value('SELECT sprint_id FROM tickets WHERE id = ?', [$plain['id']]) === null);
db()->prepare('UPDATE projects SET scrum_enabled = 1 WHERE id = ?')->execute([$p1]);
db()->prepare("INSERT INTO sprints (project_id, name, status, created_at) VALUES (?, 'S1', 'active', ?)")->execute([$p1, $now]);
$sprint = (int)db()->lastInsertId();
$t = call('ticket.create', ['bucket_id' => $bucket, 'title' => 'im Sprint'], $anna);
check('neue Aufgabe im laufenden Sprint', (int)value('SELECT sprint_id FROM tickets WHERE id = ?', [$t['id']]) === $sprint);
$item = call('checklist.add', ['ticket_id' => $t['id'], 'text' => 'wird Aufgabe'], $anna);
check('neuer Punkt liefert seine eigene ID', call('checklist.toggle', ['id' => $item['item']['id'], 'done' => false], $anna)['ok']);
$conv = call('checklist.to_ticket', ['id' => $item['item']['id']], $anna);
check('Checklistenpunkt als Aufgabe im Sprint', $conv['ok'] && (int)value("SELECT sprint_id FROM tickets WHERE title = 'wird Aufgabe'") === $sprint);
$mv = call('bulk.move', ['ids' => [$t['id']], 'project_id' => $p2], $anna);
check('Verschieben leert den Sprint', $mv['ok'] && value('SELECT sprint_id FROM tickets WHERE id = ?', [$t['id']]) === null);

// Kommentare
$tid = (int)$plain['id'];
$root = call('comment.add', ['ticket_id' => $tid, 'text' => 'Frage'], $anna)['comment'];
$reply = call('comment.add', ['ticket_id' => $tid, 'text' => 'Antwort', 'parent_id' => $root['id']], $ben)['comment'];
$deep = call('comment.add', ['ticket_id' => $tid, 'text' => 'Antwort 2', 'parent_id' => $reply['id']], $anna)['comment'];
check('Antwort auf Antwort hängt oben', (int)$deep['parent_id'] === (int)$root['id']);
call('comment.react', ['id' => $root['id'], 'emoji' => '👍'], $ben);
$del = call('comment.delete', ['id' => $root['id']], $anna);
$list = comments_of($tid, $anna);
check('Löschen lässt Antworten stehen', $del['placeholder'] === true && isset($list[$reply['id']], $list[$deep['id']]));
check('Platzhalter ist leer', $list[$root['id']]['deleted'] === true && $list[$root['id']]['text'] === '' && $list[$root['id']]['reactions'] === []);
check('Platzhalter nicht änderbar', !call('comment.update', ['id' => $root['id'], 'text' => 'x'], $anna)['ok'] && !call('comment.react', ['id' => $root['id'], 'emoji' => '👍'], $ben)['ok']);
call('comment.delete', ['id' => $deep['id']], $anna);
$last = call('comment.delete', ['id' => $reply['id']], $ben);
check('letzte Antwort räumt Platzhalter ab', (int)$last['removed_parent'] === (int)$root['id'] && comments_of($tid, $anna) === []);

// Automatik und gelöschtes Konto
$rule = call('automation.save', ['name' => 'Neu', 'trigger' => ['type' => 'created'], 'conditions' => [], 'actions' => [
    ['type' => 'comment', 'text' => 'Hallo {key}'], ['type' => 'create', 'title' => 'Folge zu {key}'],
]], $anna);
check('Regel gespeichert', $rule['ok']);
$a = call('ticket.create', ['bucket_id' => $bucket, 'title' => 'löst aus'], $anna);
check('Folgeaufgabe im Sprint', (int)value("SELECT sprint_id FROM tickets WHERE title LIKE 'Folge zu%'") === $sprint);
call('comment.add', ['ticket_id' => $a['id'], 'text' => 'von Ben'], $ben);
db()->prepare('DELETE FROM users WHERE id = ?')->execute([$ben['id']]);
$names = array_column(comments_of((int)$a['id'], $anna), 'display_name', 'text');
check('Automatik bleibt Automatik', ($names['Hallo EINS-' . ticket_number((int)$a['id'])] ?? '') === 'Automatik');
check('gelöschtes Konto heißt so', $names['von Ben'] === 'Gelöschter Nutzer');

// KI-Tagesgrenze
$ruleRow = automation_rules($p1)[0];
$ticket = automation_ticket((int)$a['id']);
$out = null;
for ($i = 0; $i < 51; $i++) {
    $out = automation_apply(['type' => 'ai', 'prompt' => 'x'], $ticket, null, $ruleRow);
}
check('KI-Tagesgrenze greift', is_string($out) && count($GLOBALS['KANBAN_AUTOMATION_AI']) === 50);
$GLOBALS['KANBAN_AUTOMATION_AI'] = [];

// Teams / Slack
check('Teams-Workflow bekommt eine Karte', automation_chat_payload('https://x.westeurope.logic.azure.com/a', 'Hi', 'https://l')['attachments'][0]['content']['type'] === 'AdaptiveCard');
check('Slack bekommt Text', automation_chat_payload('https://hooks.slack.com/a', 'Hi', 'https://l') === ['text' => "Hi\n\nhttps://l"]);
try {
    automation_chat_check('https://firma.webhook.office.com/a');
    check('alte Teams-Adresse abgelehnt', false);
} catch (InvalidArgumentException $e) {
    check('alte Teams-Adresse abgelehnt', str_contains($e->getMessage(), 'Workflows'));
}

// Wiki
check('ohne Bereich keine Suche', folio_search('x', '')['ok'] === false);
$w = ['ticket_id' => $tid, 'url' => 'https://wiki.example.com/s/a/p/1', 'title' => 'Seite'];
check('Link von Hand, aber nicht doppelt', call('wiki.link.add', $w, $anna)['ok'] && !call('wiki.link.add', $w, $anna)['ok']);

// Spalten umsortieren
$mk->execute(['cleo', 'Cleo', 'x', 0, $now]);
$cleo = get_user_by_id((int)db()->lastInsertId());
project_member_add($p1, (int)$cleo['id']);
$columns = static function () use ($p1): array {
    $st = db()->prepare('SELECT id FROM buckets WHERE project_id = ? ORDER BY position, id');
    $st->execute([$p1]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
};
$old = $columns();
$foreign = (int)value('SELECT id FROM buckets WHERE project_id = ? LIMIT 1', [$p2]);
$sorted = call('bucket.reorder', ['ids' => [end($old), $foreign, 'x', $old[0]]], $anna);
check('Spalten umsortiert, Fremdes ignoriert, Rest dahinter', $sorted['ok'] && $columns() === [end($old), $old[0], ...array_slice($old, 1, -1)]);
check('nur Projekt-Admins sortieren um', !call('bucket.reorder', ['ids' => $old], $cleo)['ok'] && $columns() !== $old);
call('bucket.reorder', ['ids' => $old], $anna);
check('Reihenfolge zurück', $columns() === $old);

// Verschieben: merkt sich die alte Stelle und lässt die übrigen Karten in Ruhe
$first = (int)call('ticket.create', ['bucket_id' => $old[1], 'title' => 'oben'], $anna)['id'];
$second = (int)call('ticket.create', ['bucket_id' => $old[1], 'title' => 'unten'], $anna)['id'];
call('ticket.move', ['id' => $first, 'bucket_id' => $old[1], 'before_id' => $second], $anna);
db()->exec("UPDATE tickets SET updated_at = '2020-01-01 00:00:00'");
$moved = call('ticket.move', ['id' => $first, 'bucket_id' => $old[2], 'before_id' => null], $anna);
check('Verschieben nennt die alte Stelle', $moved['before'] === ['bucket_id' => $old[1], 'before_id' => $second]);
check('nur die verschobene Karte gilt als geändert', (int)value("SELECT COUNT(*) FROM tickets WHERE updated_at > '2021'") === 1);
call('ticket.move', ['id' => $first] + $moved['before'], $anna);
check('Rückgängig stellt die Reihenfolge her', (int)value('SELECT id FROM tickets WHERE bucket_id = ? ORDER BY position, id LIMIT 1', [$old[1]]) === $first);

// Links im Text
$html = markdown_render('Siehe EINS-' . ticket_number($first) . ', GIBTSNICHT-1 und https://example.com/a(b). `https://example.com/code`');
check('Kürzel wird zum Link', substr_count($html, 'class="ticket-ref"') === 1);
check('Adresse ohne Satzzeichen verlinkt, Code nicht', substr_count($html, '<a ') === 2 && str_contains($html, 'href="https://example.com/a(b)"'));

check('Listen in der Adresse fallen weg', $_GET === ['view' => 'board']);

// Liste zeigt keine Spalten aus dem Innenleben
check('keine technischen Spalten in der Liste', !array_filter(array_keys(search_columns()), static fn (string $key): bool => (bool)preg_match('/archived|position|sprint_id|project_id/', $key)));

echo "$checks Prüfungen bestanden\n";
