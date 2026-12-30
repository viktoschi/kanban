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
require dirname(__DIR__) . '/inc/form.php';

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
$limits = parse_ini_file(dirname(__DIR__) . '/.user.ini');
check('.user.ini lässt die erlaubten Dateien durch', (int)$limits['upload_max_filesize'] > PHOTO_MAX_MB
    && (int)$limits['post_max_size'] > PHOTO_MAX_MB * REQUEST_MAX_FILES);
function call(string $action, array $input, array $user): array
{
    $GLOBALS['KANBAN_TOKEN_USER'] = $user;
    try {
        api_handle($action, $input, $user);
    } catch (ApiOutput $out) {
        return $out->data + (empty($out->data['ok']) ? [] : run_follow_ups());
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
    // … und wie vor 1.58
    $old->exec('DROP TABLE project_forms');
    $old->exec('DROP TABLE form_posts');
    $old->exec('DROP INDEX idx_tickets_repeat_from');
    foreach (['repeat_rule', 'repeat_bucket_id', 'repeat_from_id', 'requester_name', 'requester_email'] as $column) {
        $old->exec("ALTER TABLE tickets DROP COLUMN $column");
    }
    // … und wie vor 1.59
    $old->exec('DROP TABLE ticket_requests');
    $old->exec("DELETE FROM comments WHERE channel = 'in'");
    $old->exec('ALTER TABLE comments DROP COLUMN channel');
    $old->exec('ALTER TABLE ticket_files DROP COLUMN channel');
    $old->exec('DROP INDEX idx_tickets_deleted');
    foreach (['deleted_at', 'deleted_by', 'deleted_children'] as $column) {
        $old->exec("ALTER TABLE tickets DROP COLUMN $column");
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
    check('Umbau: Wiederholung ergänzt', (int)value("SELECT COUNT(*) FROM tickets WHERE repeat_rule = '' AND repeat_from_id IS NULL") === (int)value('SELECT COUNT(*) FROM tickets'));
    check('Umbau: Formular ergänzt', project_form(1) === null && project_form_save(1, ['do' => 'on']) !== '' && project_form(1)['title'] === value('SELECT name FROM projects WHERE id = 1')
        && (int)value("SELECT COUNT(*) FROM tickets WHERE requester_name = '' AND requester_email = ''") === (int)value('SELECT COUNT(*) FROM tickets'));
    $id = (int)value('SELECT MIN(id) FROM tickets WHERE archived_at IS NULL');
    check('Umbau: alle Kommentare sind intern', (int)value("SELECT COUNT(*) FROM comments WHERE channel <> ''") === 0 && (int)value('SELECT COUNT(*) FROM ticket_requests') === 0 && (int)project_form(1)['done_mail'] === 1);
    check('Umbau: Papierkorb ergänzt', trash_put([$id], 1) === 1 && ticket_in_trash($id) && trash_restore([$id], 1) === 1 && !ticket_in_trash($id));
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

// Gleichzeitig: Jemand anderes speichert, während hier eine Abfrage offen ist
$second = new Db(DB_FILE);
$open = db()->prepare('SELECT id FROM users ORDER BY id');
foreach (['einfach', 'in einer Transaktion'] as $i => $how) {
    $open->execute();
    $open->fetch();
    $second->exec("UPDATE users SET color = '#00000$i'");
    $i === 0 || db()->beginTransaction();
    db()->prepare('UPDATE users SET color = ? WHERE id = ?')->execute(['#11111' . $i, $anna['id']]);
    $i === 0 || db()->commit();
    check('Speichern trotz offener Abfrage, ' . $how, value('SELECT color FROM users WHERE id = ?', [$anna['id']]) === '#11111' . $i);
}
try {
    $open->fetch();
    check('halb gelesene Abfrage meldet sich', false);
} catch (LogicException) {
    check('halb gelesene Abfrage meldet sich', !db()->inTransaction());
}
ini_set('error_log', DATA_DIR . '/errors.log');
$second->beginTransaction();
db()->exec('PRAGMA busy_timeout = 1');
try {
    db()->exec("UPDATE users SET color = '#222222'");
    check('zu lange gesperrt', false);
} catch (PDOException $e) {
    check('zu lange gesperrt', server_error($e, 'Test') === ['Gerade speichern zu viele gleichzeitig. Bitte versuche es gleich noch einmal.', 503]
        && preg_match('/Kanban, Test: .*locked \(smoke\.php:\d+\)/', (string)file_get_contents(DATA_DIR . '/errors.log')) === 1);
}
$second->rollBack();
db()->exec('PRAGMA busy_timeout = ' . DB_WAIT_SECONDS * 1000);
$second = null;
check('Aufrufe je Minute', [calls_this_minute('a'), calls_this_minute('a'), calls_this_minute('b')] === [1, 2, 1] || (int)date('s') < 2);
$later = [];
after_response(static function () use (&$later): void {
    $later[] = 'erst';
    after_response(static function () use (&$later): void {
        $later[] = 'dann';
    });
});
check('nach der Antwort, auch was dabei dazukommt', $later === [] && run_later() === null && $later === ['erst', 'dann']);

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

// Über alle Projekte: gezeigt wird nur, was man auch öffnen darf. Cleo ist nur in EINS.
$as = static function (array $user, callable $do): mixed {
    $GLOBALS['KANBAN_TOKEN_USER'] = $user;
    return $do();
};
check('Projekt in der Adresse', $as($cleo, static fn (): array => [project_id_from('eins'), project_id_from((string)$p1), project_id_from('ZWEI'), project_id_from('')]) === [$p1, $p1, 0, 0]);
check('Projektwechsel in der Schnittstelle', call('project.meta', [], $cleo)['project']['project_id'] === $p1);

$today = date('Y-m-d');
$mine = (int)call('ticket.create', ['bucket_id' => $old[0], 'title' => 'Übergabe vorbereiten', 'assignee_id' => (int)$cleo['id'], 'due_date' => $today], $anna)['id'];
$late = (int)call('ticket.create', ['bucket_id' => $old[0], 'title' => 'Rückruf', 'assignee_id' => (int)$cleo['id'], 'due_date' => '2020-01-02'], $anna)['id'];
$GLOBALS['KANBAN_PROJECT'] = $p2;
$hidden = (int)call('ticket.create', ['bucket_id' => $foreign, 'title' => 'Übergabe geheim'], $anna)['id'];
$GLOBALS['KANBAN_PROJECT'] = $p1;
db()->prepare('UPDATE tickets SET assignee_id = ?, due_date = ? WHERE id = ?')->execute([$cleo['id'], $today, $hidden]);
$day = $as($cleo, static fn (): array => my_day($cleo));
$nav = $as($cleo, static fn (): array => nav_counts($cleo));
check('Mein Tag ohne fremde Projekte', array_column($day['groups']['today'], 'id') === [$mine] && array_column($day['groups']['overdue'], 'id') === [$late]);
check('Zahl an „Mein Tag“ stimmt', $nav['today'] === 2 && array_keys($nav['projects']) === [$p1] && $day['week'][$today] === 1);
$doneBucket = (int)$day['groups']['today'][0]['other_bucket'];
check('Haken führt in eine „erledigt“-Spalte', (int)value('SELECT is_done FROM buckets WHERE id = ?', [$doneBucket]) === 1);
call('ticket.move', ['id' => $mine, 'bucket_id' => $doneBucket], $cleo);
$day = $as($cleo, static fn (): array => my_day($cleo));
check('und wieder zurück', $day['groups']['today'] === [] && (int)$day['done'][0]['id'] === $mine && (int)value('SELECT is_done FROM buckets WHERE id = ?', [$day['done'][0]['other_bucket']]) === 0);

$find = static fn (string $q, array $user): array => array_column(call('search.quick', ['q' => $q], $user)['tickets'], 'id');
check('Schnellsuche ohne fremde Projekte', $find('übergabe', $cleo) === [$mine] && count($find('ÜBERGABE', $anna)) === 2);
check('Schnellsuche nach Nummer', $find('zwei-' . ticket_number($hidden), $anna)[0] === $hidden && !in_array($hidden, $find('ZWEI-' . ticket_number($hidden), $cleo), true));
call('comment.add', ['ticket_id' => $late, 'text' => 'Wegen der Übergabe'], $anna);
call('ticket.archive', ['id' => $mine], $anna);
check('Schnellsuche: Titel vor Text, Archiviertes am Ende', $find('übergabe', $cleo) === [$late, $mine]);
check('Schnellsuche verträgt Sonderzeichen', $find('"%_\\\' OR (', $cleo) === [] && $find('!?', $cleo) === [] && !call('search.quick', ['q' => ' '], $cleo)['ok']);

// Der Zeicheneditor nennt kein Projekt; es gilt das der Aufgabe, nicht das zuletzt geöffnete
$sketch = call('sketch.save', ['ticket_id' => $hidden, 'name' => 'Skizze', 'data' => '{}'], $anna);
check('Zeichnung im anderen Projekt speichern', $sketch['ok'] && call('sketch.save', ['ticket_id' => $hidden, 'id' => $sketch['id'], 'data' => '{"a":1}'], $anna)['ok']);
check('Zeichnung ohne Zugriff bleibt zu', !call('sketch.save', ['ticket_id' => $hidden, 'data' => '{}'], $cleo)['ok'] && !call('sketch.delete', ['id' => $sketch['id']], $cleo)['ok']);
check('Zeichnung löschen', call('sketch.delete', ['id' => $sketch['id']], $anna)['ok'] && !call('sketch.delete', ['id' => $sketch['id']], $anna)['ok']);

// Briefkasten: gelesen wird je Eintrag, und nur in den eigenen
db()->exec('DELETE FROM notifications');
notification_add((int)$cleo['id'], $late, (int)$anna['id'], 'comment', 'Anna hat kommentiert');
notification_add((int)$cleo['id'], $hidden, (int)$anna['id'], 'comment', 'aus einem fremden Projekt');
notification_add((int)$anna['id'], $late, (int)$cleo['id'], 'comment', 'an Anna');
[$own, $strange, $annas] = array_map('intval', db()->query('SELECT id FROM notifications ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
$notes = array_column($as($cleo, static fn (): array => my_notifications((int)$cleo['id'], 10)), 'project_id', 'id');
check('Eintrag ohne Zugriff führt nirgends hin', $notes === [$strange => null, $own => $p1]);
check('Öffnen über die Schnittstelle liest nichts', call('ticket.get', ['id' => $late], $cleo)['nav'] === null && notifications_unread_count((int)$cleo['id']) === 2);
check('Öffnen auf der Seite liest die Einträge der Aufgabe', call('ticket.get', ['id' => $late, 'seen' => true], $cleo)['nav']['unread'] === 1);
check('wieder ungelesen', call('notification.read', ['id' => $own, 'read' => false], $cleo)['nav']['unread'] === 2);
call('notification.read', ['id' => $annas, 'read' => true], $cleo);
check('fremde Einträge bleiben unberührt', notifications_unread_count((int)$anna['id']) === 1);
check('alles gelesen', call('notification.read_all', [], $cleo)['nav']['unread'] === 0 && notifications_unread_count((int)$anna['id']) === 1);

// Live-Abfrage: „Mein Tag“ merkt Änderungen in jedem Projekt, das Board nur im eigenen
$versions = static fn (): array => [call('live.poll', ['scope' => 'all'], $anna)['version'], call('live.poll', [], $anna)['version']];
$first = $versions();
check('Live-Abfrage bleibt ohne Änderung gleich', $versions() === $first);
db()->prepare("UPDATE tickets SET updated_at = '2999-01-01 00:00:00' WHERE id = ?")->execute([$hidden]);
$second = $versions();
check('Live-Abfrage über alle Projekte', $second[0] !== $first[0] && $second[1] === $first[1]);
check('Datum in Worten', [day_label(date('Y-m-d', strtotime('-1 day'))), day_label($today), day_label(date('Y-m-d', strtotime('+1 day')))] === ['gestern', 'heute', 'morgen']);

// Wiederholung: Termine
foreach ([
    ['1d', '2026-12-26', '2026-12-27', '1d'],
    ['1d', '2026-12-20', '2026-12-27', '1d'], // sechs Tage zu spät
    ['wd', '2027-01-01', '2027-01-04', 'wd'], // Freitag → Montag
    ['wd', '2026-12-01', '2026-12-28', 'wd'], // heute ist Samstag
    ['1w', '2026-12-19', '2027-01-02', '1w'], // heute zählt nicht mehr
    ['2w', '2027-01-02', '2027-01-16', '2w'],
    ['1m', '2027-01-31', '2027-02-28', '1m@31'],
    ['1m@31', '2027-02-28', '2027-03-31', '1m'],
    ['1m@31', '2027-02-15', '2027-03-15', '1m'], // von Hand verschoben
    ['1m', '2027-02-28', '2027-03-28', '1m'],
    ['3m', '2026-11-30', '2027-02-28', '3m@30'],
    ['6m', '2020-08-31', '2027-02-28', '6m@31'],
    ['1y', '2028-02-29', '2029-02-28', '1y@29'],
    ['1y@29', '2031-02-28', '2032-02-29', '1y'],
] as [$ruleText, $from, $date, $ruleNext]) {
    check("Wiederholung $ruleText ab $from", repeat_next($ruleText, $from, '2026-12-26') === [$date, $ruleNext]);
}

// Wiederholung: Erledigen legt die nächste an, Zurückholen nimmt sie wieder weg
$day = static fn (int $days): string => date('Y-m-d', strtotime(($days < 0 ? '' : '+') . $days . ' days'));
$row = static function (int $id): array {
    $st = db()->prepare('SELECT * FROM tickets WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: [];
};
$label = (int)call('label.create', ['name' => 'Wöchentlich', 'color' => '#6264a7'], $anna)['label']['id'];
$weekly = (int)call('ticket.create', ['bucket_id' => $old[1], 'title' => 'Wochenbericht', 'summary' => 'Zahlen **sammeln**', 'priority' => 'high', 'assignee_id' => (int)$cleo['id'],
    'start_date' => $day(-3), 'due_date' => $day(-1), 'repeat' => '1w'], $anna)['id'];
call('ticket.labels.set', ['ticket_id' => $weekly, 'label_ids' => [$label]], $anna);
foreach (['Zahlen holen', 'Bericht senden'] as $text) {
    $point = call('checklist.add', ['ticket_id' => $weekly, 'text' => $text], $anna)['item']['id'];
}
call('checklist.toggle', ['id' => $point, 'done' => true], $anna);
db()->exec('DELETE FROM notifications');
$done = call('ticket.move', ['id' => $weekly, 'bucket_id' => $doneBucket], $anna);
$nextId = (int)($done['repeated'][0]['id'] ?? 0);
$next = $row($nextId);
check('Erledigt: die nächste ist da', count($done['repeated']) === 1 && $done['repeated'][0]['due'] === $day(6) && [$next['start_date'], $next['due_date'], (int)$next['bucket_id'], $next['repeat_rule']] === [$day(4), $day(6), $old[1], '1w']);
check('mit allem, was dazugehört', [$next['title'], $next['summary'], $next['priority'], (int)$next['assignee_id'], (int)$next['created_by'], (int)$next['sprint_id']] === ['Wochenbericht', 'Zahlen **sammeln**', 'high', (int)$cleo['id'], (int)$anna['id'], $sprint]
    && array_column(ticket_labels($nextId), 'id') == [$label] && array_column(ticket_checklist($nextId), 'text') === ['Zahlen holen', 'Bericht senden'] && array_sum(array_column(ticket_checklist($nextId), 'done')) === 0);
check('die Regel ist mitgezogen', $row($weekly)['repeat_rule'] === '' && call('ticket.get', ['id' => $weekly], $anna)['ticket']['repeat_next']['id'] === $nextId);
check('Regeln für neue Aufgaben laufen dafür nicht', comments_of($nextId, $anna) === [] && (int)value('SELECT COUNT(*) FROM tickets WHERE title LIKE ?', ['Folge zu ' . ticket_key($nextId, $p1) . '%']) === 0);
check('Person erfährt davon', (int)value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND ticket_id = ?', [$cleo['id'], $nextId]) === 1);
check('im Verlauf beider Aufgaben', call('ticket.get', ['id' => $nextId], $anna)['events'][0]['text'] === 'Aufgabe erstellt, Wiederholung von ' . ticket_key($weekly, $p1)
    && call('ticket.get', ['id' => $weekly], $anna)['events'][0]['text'] === 'Nächste Aufgabe angelegt: ' . ticket_key($nextId, $p1));
$back = call('ticket.move', ['id' => $weekly] + $done['before'], $anna);
check('Zurückholen nimmt sie wieder weg', $back['ok'] && !isset($back['repeated']) && $row($nextId) === [] && $row($weekly)['repeat_rule'] === '1w');

call('ticket.update', ['id' => $weekly, 'repeat_bucket_id' => $old[2]], $anna);
$nextId = (int)call('ticket.update', ['id' => $weekly, 'bucket_id' => $doneBucket], $anna)['repeated'][0]['id'];
check('gewünschte Spalte', (int)$row($nextId)['bucket_id'] === $old[2]);
call('comment.add', ['ticket_id' => $nextId, 'text' => 'angefangen'], $cleo);
call('ticket.move', ['id' => $weekly, 'bucket_id' => $old[1]], $anna);
check('angefangene bleibt', $row($nextId)['repeat_rule'] === '1w' && $row($weekly)['repeat_rule'] === '');
$twice = call('ticket.update', ['id' => $weekly, 'repeat' => '1d'], $anna);
check('keine zweite Reihe', !$twice['ok'] && str_contains($twice['error'], ticket_key($nextId, $p1)) && !isset(call('ticket.move', ['id' => $weekly, 'bucket_id' => $doneBucket], $anna)['repeated']));

$plainTask = (int)call('ticket.create', ['bucket_id' => $old[0], 'title' => 'ohne Datum', 'repeat' => '2w'], $anna)['id'];
$startOnly = (int)call('ticket.create', ['bucket_id' => $old[0], 'title' => 'nur Start', 'start_date' => $day(2), 'repeat' => '5d'], $anna)['id'];
$bulk = call('bulk.update', ['ids' => [$plainTask, $startOnly], 'fields' => ['bucket_id' => $doneBucket]], $anna)['repeated'];
check('viele auf einmal; ohne Datum ab heute', count($bulk) === 2 && $bulk[0]['due'] === $day(14) && $bulk[1]['due'] === null && $row((int)$bulk[1]['id'])['start_date'] === $day(7));
$late = (int)call('ticket.create', ['bucket_id' => $doneBucket, 'title' => 'schon erledigt'], $anna)['id'];
check('Einschalten an einer erledigten legt gleich an', (int)$row((int)call('ticket.update', ['id' => $late, 'repeat' => '1m'], $anna)['repeated'][0]['id'])['bucket_id'] === $old[0]);
$epic = (int)call('ticket.create', ['bucket_id' => $old[0], 'title' => 'Epic', 'is_epic' => 1, 'repeat' => '1w'], $anna)['id'];
check('Epics wiederholen sich nicht', $row($epic)['repeat_rule'] === '' && !call('ticket.update', ['id' => $epic, 'repeat' => '1w'], $anna)['ok']);
foreach (['0w', '1x', '100d', '1w@31', 'wöchentlich', ['1w']] as $bad) {
    $refused = call('ticket.update', ['id' => $startOnly, 'repeat' => $bad], $anna);
    check('ungültig: ' . json_encode($bad, JSON_UNESCAPED_UNICODE), $refused === ['ok' => false, 'error' => 'Diese Wiederholung gibt es nicht.']);
}

// Eine Regel, die Erledigtes weglegt, und eine, die selbst erledigt
call('automation.save', ['name' => 'Weg damit', 'trigger' => ['type' => 'moved', 'column' => $doneBucket], 'conditions' => [], 'actions' => [['type' => 'archive']]], $anna);
call('automation.save', ['name' => 'Fertig', 'trigger' => ['type' => 'checklist_complete'], 'conditions' => [], 'actions' => [['type' => 'move', 'column' => $doneBucket]]], $anna);
$daily = (int)call('ticket.create', ['bucket_id' => $old[1], 'title' => 'Kasse', 'repeat' => 'wd'], $anna)['id'];
$moved = call('ticket.move', ['id' => $daily, 'bucket_id' => $doneBucket], $anna);
check('archiviert und trotzdem fortgesetzt', $row($daily)['archived_at'] !== null && count($moved['repeated']) === 1);
$point = call('checklist.add', ['ticket_id' => (int)$moved['repeated'][0]['id'], 'text' => 'zählen'], $anna)['item']['id'];
$ticked = call('checklist.toggle', ['id' => $point, 'done' => true], $anna);
check('Regel erledigt, die nächste entsteht', count($ticked['repeated'] ?? []) === 1 && $row((int)$ticked['repeated'][0]['id'])['repeat_rule'] === 'wd');
$other = call('bulk.move', ['ids' => [$nextId], 'project_id' => $p2], $anna);
check('Projektwechsel nimmt die Spalte mit', $other['ok'] && value('SELECT name FROM buckets WHERE id = ?', [$row($nextId)['repeat_bucket_id']]) === value('SELECT name FROM buckets WHERE id = ?', [$old[2]]));
$repeating = 'SELECT COUNT(*) FROM tickets t WHERE t.project_id = ' . $p1 . ' AND ';
$found = (int)value($repeating . jql_parse('repeat IS NOT EMPTY', board_filter_context((int)$anna['id']))['where']);
check('Suche nach Wiederholungen', $found > 0 && $found === (int)value($repeating . "t.repeat_rule <> ''"));

try {
    jql_matching_ids('assignee = currentUser()', 0);
    check('currentUser() ohne Person', false);
} catch (InvalidArgumentException $e) {
    check('currentUser() ohne Person', str_contains($e->getMessage(), 'angemeldete Person'));
}
// Eine Regel, deren Suche nicht mehr stimmt, hält nichts anderes auf
$save = static fn (string $name, array $trigger, array $actions, array $conditions = []): int => (int)(call('automation.save',
    ['name' => $name, 'trigger' => $trigger, 'conditions' => $conditions, 'actions' => $actions], $anna)['id'] ?? 0);
$byColumn = [['field' => 'jql', 'value' => 'status = "Kaputt"']];
db()->prepare("UPDATE buckets SET name = 'Kaputt' WHERE id = ?")->execute([$old[2]]);
$save('Alte Spalte', ['type' => 'created'], [['type' => 'priority', 'value' => 'low']], $byColumn);
$save('Alte Spalte täglich', ['type' => 'schedule', 'every' => 'hourly', 'jql' => 'status = "Kaputt"'], [['type' => 'priority', 'value' => 'low']]);
$save('Alte Spalte überfällig', ['type' => 'overdue'], [['type' => 'priority', 'value' => 'low']], $byColumn);
$save('Danach', ['type' => 'created'], [['type' => 'checklist', 'items' => 'lief trotzdem']]);
$save('Danach stündlich', ['type' => 'schedule', 'every' => 'hourly', 'jql' => 'title = "trotz Fehler"'], [['type' => 'checklist', 'items' => 'auch das']]);
db()->prepare("UPDATE buckets SET name = 'Anders' WHERE id = ?")->execute([$old[2]]);
$made = call('ticket.create', ['bucket_id' => $old[0], 'title' => 'trotz Fehler', 'due_date' => '2020-01-01'], $anna);
automation_run_all_scheduled();
check('Regel mit alter Spalte hält nichts auf', $made['ok'] && array_column(ticket_checklist((int)$made['id']), 'text') === ['lief trotzdem', 'auch das']);
check('sie meldet es selbst', (int)value("SELECT COUNT(*) FROM automation_rules WHERE name LIKE 'Alte Spalte%' AND last_error LIKE '%Kaputt%'") === 3
    && (int)value("SELECT COUNT(DISTINCT rule_id) FROM automation_log WHERE ok = 0 AND message LIKE '%Kaputt%'") === 3);
db()->exec("DELETE FROM automation_rules WHERE name LIKE 'Alte Spalte%' OR name LIKE 'Danach%'");
$GLOBALS['KANBAN_AUTOMATION_RULES'] = [];

// Formular ohne Konto: Einstellungen
db()->prepare('UPDATE users SET is_admin = 0 WHERE id = ?')->execute([$cleo['id']]);
project_form_save($p1, ['do' => 'on']);
$form = project_form($p1);
check('Formular eingeschaltet', $form['title'] === 'Eins' && form_by_token($form['token']) === $form && form_by_token('') === null);
$foreign = (int)value('SELECT id FROM buckets WHERE project_id = ? LIMIT 1', [$p2]);
$settings = ['do' => 'save', 'title' => 'Anfrage stellen', 'intro' => 'Bitte **kurz** beschreiben', 'bucket_id' => (string)$old[1], 'label_id' => (string)$label, 'assignee_id' => (string)$cleo['id']];
project_form_save($p1, $settings + ['need_email' => '1']);
$saved = static fn (): array => array_map('intval', array_intersect_key(project_form($p1), array_flip(['need_email', 'bucket_id', 'label_id', 'assignee_id'])));
check('Einstellungen gespeichert', array_values($saved()) === [1, $old[1], $label, (int)$cleo['id']]);
project_form_save($p1, ['bucket_id' => (string)$foreign, 'label_id' => '999', 'assignee_id' => '999'] + $settings);
check('Fremdes wird nicht übernommen', array_values($saved()) === [0, 0, 0, 0]);
foreach ([['title' => ' '], ['title' => str_repeat('x', 101)], ['intro' => str_repeat('x', 2001)]] as $bad) {
    try {
        project_form_save($p1, $bad + $settings);
        check('falsche Einstellung abgelehnt', false);
    } catch (InvalidArgumentException) {
        check('falsche Einstellung abgelehnt', true);
    }
}
project_form_save($p1, $settings);
$form = project_form($p1);

// Formular ohne Konto: abschicken
$nonce = static fn (int $i): string => sprintf('%016x', $i);
$send = static function (array $in, string $nonce, string $ip = '198.51.100.7', array $files = []) use (&$form): int|string|null {
    $values = form_values($in);
    try {
        return form_error($form, $values, $in + ['t' => (string)(time() - 10), 'n' => $nonce]) ?? form_submit($form, $values, $nonce, $ip, $files);
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};
$ask = ['title' => " Drucker  im\r\nFlur ", 'text' => "Papierstau\r\n\r\n[Bank]\x00(https://a.example)\xff \u{202E}exe", 'name' => 'Mia Muster', 'email' => 'mia@example.org'];
$asked = $send($ask, $nonce(1));
$task = $row($asked);
check('Anfrage wird Aufgabe', [$task['title'], $task['requester_name'], $task['requester_email'], $task['created_by'], (int)$task['bucket_id'], (int)$task['assignee_id'], (int)$task['sprint_id'], $task['priority'], $task['issue_type']]
    === ['Drucker im Flur', 'Mia Muster', 'mia@example.org', null, $old[1], (int)$cleo['id'], (int)sprint_for_new_ticket($p1), 'normal', 'task']);
check('Text ist gesäubert', $task['summary'] === "Papierstau\n\n[Bank] (https://a.example)? exe" && (int)$task['position'] === (int)value('SELECT MAX(position) FROM tickets WHERE bucket_id = ?', [$old[1]]));
check('Label und Beobachter', ticket_label_ids($asked) === [$label] && array_column(ticket_watchers($asked), 'username') === ['cleo']);
$seen = call('ticket.get', ['id' => $asked], $anna);
$first = array_values(array_filter($seen['events'], static fn (array $e): bool => $e['kind'] === 'created'))[0];
check('Verlauf nennt die Herkunft', [$first['display_name'], $first['text']] === ['Formular', 'Anfrage von Mia Muster'] && $seen['ticket']['requester_email'] === 'mia@example.org');
check('Regeln für neue Aufgaben laufen', isset(array_column(comments_of($asked, $anna), 'id', 'text')['Hallo ' . ticket_key($asked, $p1)]));
$tickets = (int)value('SELECT COUNT(*) FROM tickets');
check('doppelt abgeschickt bleibt eine', $send($ask, $nonce(1)) === null && (int)value('SELECT COUNT(*) FROM tickets') === $tickets);
check('Nummer für die Dankeseite', request_key(form_receipt($form, $nonce(1))) === ticket_key($asked, $p1) && form_receipt($form, $nonce(2)) === null);

foreach ([
    'Falle ausgefüllt' => [['website' => 'x'], 'geklappt'], 'zu schnell' => [['t' => (string)time()], 'geklappt'], 'falsche Kennung' => [['n' => 'x'], 'geklappt'],
    'ohne Titel' => [['title' => " \u{202E} "], 'Worum geht es'], 'ohne Namen' => [['name' => ''], 'Name'], 'Titel zu lang' => [['title' => str_repeat('ä', 151)], 'höchstens 150'],
    'Text zu lang' => [['text' => str_repeat('ä', 5001)], 'höchstens 5000'], 'keine E-Mail-Adresse' => [['email' => 'mia@'], 'E-Mail-Adresse'],
] as $what => [$bad, $hint]) {
    check('abgelehnt: ' . $what, str_contains((string)$send($bad + $ask, $nonce(3)), $hint));
}
$form['need_email'] = 1;
check('E-Mail-Adresse verlangt', str_contains((string)$send(['email' => ''] + $ask, $nonce(3)), 'E-Mail'));
$form = project_form($p1);
check('E-Mail-Adresse freiwillig', is_int($send(['email' => '', 'text' => ''] + $ask, $nonce(3))));

// Formular ohne Konto: Grenzen
check('Anschluss statt Adresse', form_network('2001:db8:1:2::1') === form_network('2001:db8:1:2:ffff::9') && form_network('2001:db8:1:2::1') !== form_network('2001:db8:1:3::1')
    && form_network('::ffff:192.0.2.1') !== form_network('::ffff:192.0.2.2') && form_network('192.0.2.1') !== form_network('192.0.2.2'));
$post = db()->prepare('INSERT INTO form_posts (nonce, project_id, network, ticket_key, created_at) VALUES (?, ?, ?, ?, ?)');
for ($i = 100; $i < 118; $i++) {
    $post->execute([$nonce($i), $p1, form_network('198.51.100.7'), 'X', time() - 60]);
}
check('zu viele von einem Anschluss', str_contains((string)$send($ask, $nonce(4)), 'Anschluss') && is_int($send($ask, $nonce(4), '198.51.100.8')));
db()->exec('UPDATE form_posts SET created_at = created_at - 3600');
check('nach einer Weile wieder', is_int($send($ask, $nonce(5))));
for ($i = 200; $i < 480; $i++) {
    $post->execute([$nonce($i), $p1, 'viele', 'X', time() - 60]);
}
check('zu viele an einem Tag', str_contains((string)$send($ask, $nonce(6), '203.0.113.5'), 'morgen'));
db()->exec('UPDATE form_posts SET created_at = created_at - 90000');
check('Aufzeichnung reicht einen Tag', is_int($send($ask, $nonce(7))) && (int)value('SELECT COUNT(*) FROM form_posts') === 1);

// Formular ohne Konto: Meldungen
$told = static function (int $id) use (&$form): array {
    db()->exec('DELETE FROM notifications');
    form_notify($form, $id);
    return db()->query('SELECT user_id, text FROM notifications ORDER BY user_id')->fetchAll(PDO::FETCH_KEY_PAIR);
};
check('zuständige Person erfährt davon', $told($asked) === [(int)$cleo['id'] => 'Neue Anfrage von Mia Muster: „Drucker im Flur“']);
db()->prepare('UPDATE users SET is_active = 0 WHERE id = ?')->execute([$cleo['id']]);
$free = $send($ask, $nonce(8));
check('gesperrtes Konto bekommt nichts', $row($free)['assignee_id'] === null && array_keys($told($free)) === [(int)$anna['id']]);
db()->prepare('UPDATE users SET is_active = 1 WHERE id = ?')->execute([$cleo['id']]);
db()->prepare('UPDATE tickets SET assignee_id = ? WHERE id = ?')->execute([$anna['id'], $free]);
check('hat eine Regel sie vergeben, bleibt es still', $told($free) === []);
db()->prepare("DELETE FROM project_members WHERE project_id = ? AND role = 'admin'")->execute([$p1]);
db()->prepare('UPDATE tickets SET assignee_id = NULL WHERE id = ?')->execute([$free]);
check('ohne Projekt-Admin an die System-Admins', array_keys($told($free)) === [(int)$anna['id']]);
db()->prepare('UPDATE tickets SET archived_at = ? WHERE id = ?')->execute([$now, $free]);
check('weggelegte bleiben still', $told($free) === []);

// Formular ohne Konto: Spalten, Suche, Folgen
db()->prepare('UPDATE project_forms SET bucket_id = ? WHERE project_id = ?')->execute([$doneBucket, $p1]);
$form = project_form($p1);
check('nie in die erledigte Spalte', (int)$row((int)$send($ask, $nonce(9)))['bucket_id'] === $old[0]);
$people = 'SELECT COUNT(*) FROM tickets t WHERE ';
$asks = (int)value($people . "t.requester_name <> ''");
$context = board_filter_context((int)$anna['id']);
foreach (['requester ~ "muster"', 'requester ~ "example.org" OR requester = "mia muster"', 'requester IS NOT EMPTY ORDER BY requester DESC'] as $jql) {
    $parsed = jql_parse($jql, $context);
    $st = db()->prepare($people . $parsed['where']);
    $st->execute($parsed['params']);
    check('Suche: ' . $jql, $asks > 5 && (int)$st->fetchColumn() === $asks);
}
check('in der CSV-Datei', search_csv_value('requester', $row($asked)) === 'Mia Muster mia@example.org');
call('ticket.update', ['id' => $asked, 'repeat' => '1w'], $anna);
$again = $row((int)call('ticket.move', ['id' => $asked, 'bucket_id' => $doneBucket], $anna)['repeated'][0]['id']);
check('die nächste Aufgabe ist keine Anfrage mehr', [$again['title'], $again['requester_name'], $again['requester_email']] === ['Drucker im Flur', '', '']);
$loud = $send(['title' => 'Hilfe <!channel> & <https://a.example|Bank>'] + $ask, $nonce(10));
$loudTicket = automation_ticket($loud);
check('Slack bekommt keine Befehle', automation_text('*{title}* von {requester}', $loudTicket, null, true) === '*Hilfe &lt;!channel&gt; &amp; &lt;https://a.example|Bank&gt;* von Mia Muster'
    && automation_text('{title}', $loudTicket, null) === $loudTicket['title']);

// Texte von draußen dürfen die Darstellung nicht aufhalten
check('Zitate im Zitat haben eine Grenze', substr_count(markdown_render(str_repeat('>', 20000)), '<blockquote>') === 8 && str_replace("\n", '', markdown_render("> a\n>> b")) === '<blockquote><p>a</p><blockquote><p>b</p></blockquote></blockquote>');
check('kurze Tabellenzeile wird aufgefüllt', str_contains(markdown_render("|a|b|c|\n|---|---|---|\n|x|"), '<td>x</td><td colspan="2"></td></tr>'));

// Formular ohne Konto: Link
$token = $form['token'];
project_form_save($p1, ['do' => 'off']);
check('ausgeschaltet', form_by_token($token) === null);
project_form_save($p1, ['do' => 'on']);
check('wieder eingeschaltet, alles noch da', form_by_token($token)['title'] === 'Anfrage stellen');
project_form_save($p1, ['do' => 'link']);
check('neuer Link, der alte ist tot', form_by_token($token) === null && preg_match('/^[a-f0-9]{32}$/D', project_form($p1)['token']) === 1);
$gone = project_create('Kurz', '#6264a7', 'KURZ', (int)$anna['id']);
project_form_save($gone, ['do' => 'on']);
$form = project_form($gone);
$send($ask, $nonce(1));
project_delete($gone);
check('Projekt weg, Formular weg', project_form($gone) === null && (int)value('SELECT COUNT(*) FROM form_posts WHERE project_id = ?', [$gone]) === 0 && db()->query('PRAGMA foreign_key_check')->fetchAll() === []);

// Gespräch mit Anfragenden: ihre Dateien
$form = project_form($p1);
db()->exec('DELETE FROM form_posts');
$file = static function (string $name, string $content): array {
    file_put_contents($path = tempnam(DATA_DIR, 'up'), $content);
    return ['name' => $name, 'tmp_name' => $path, 'size' => strlen($content), 'error' => UPLOAD_ERR_OK];
};
$ip = '192.0.2.9';
imagepng(imagecreatetruecolor(40, 30), DATA_DIR . '/bild.png');
$talk = $send(['email' => ''] + $ask, $nonce(20), $ip, [$file('plan[1].pdf', "%PDF-1.4\n"), $file('foto.png', file_get_contents(DATA_DIR . '/bild.png'))]);
$request = ticket_request($talk);
[$photo, $plan] = ticket_files($talk);
check('Dateien stehen unter dem Text', $request['text'] === "Papierstau\n\n[Bank] (https://a.example)? exe\n\n[plan(1).pdf](file.php?id={$plan['id']})\n\n![{$photo['name']}](file.php?id={$photo['id']})"
    && $row($talk)['summary'] === $request['text'] && $request['title'] === 'Drucker im Flur' && [author_label($plan), $plan['channel']] === ['Mia Muster', 'in']);
check('auf ihrer Seite ohne Konto zu öffnen', str_contains(request_html($request, $request['text']), 'src="form.php?a=' . $request['token'] . '&amp;file=' . $photo['id'] . '"')
    && request_file($request, (int)$photo['id'])['id'] === $photo['id'] && request_file(ticket_request($asked), (int)$photo['id']) === null);
check('Seite nur mit dem ganzen Link', request_by_token($request['token'])['ticket_id'] === $talk && request_by_token('') === null && request_by_token(substr($request['token'], 1)) === null && strlen($request['token']) === 32);
check('zu viele oder fremde Dateien', str_contains((string)request_files_problem(array_fill(0, 6, $file('a.pdf', 'x'))), 'höchstens 5') && str_contains((string)request_files_problem([$file('a.php', 'x')]), 'Diese Art') && request_files_problem([]) === null);
db()->exec('UPDATE form_posts SET bytes = ' . (FORM_DAY_MB << 20));
check('Dateien haben eine Tagesgrenze', str_contains((string)$send($ask, $nonce(21), $ip, [$file('a.pdf', 'x')]), 'sehr viele Dateien') && is_int($send($ask, $nonce(21), $ip)));

// Gespräch mit Anfragenden: was intern bleibt
call('ticket.update', ['id' => $talk, 'title' => 'Mia nervt wieder', 'summary' => 'geheim', 'assignee_id' => null], $anna);
call('comment.add', ['ticket_id' => $talk, 'text' => 'nur für uns'], $anna);
$secret = file_store($talk, (int)$anna['id'], $file('intern.txt', 'x')['tmp_name'], 'intern.txt')['id'];
$same = ticket_request($talk);
check('Titel, Text und Kommentare bleiben intern', [$same['title'], $same['text']] === [$request['title'], $request['text']] && request_messages($talk) === []);

// Gespräch mit Anfragenden: Antwort von außen
$rule = ['name' => 'Antwort', 'trigger' => ['type' => 'reply'], 'conditions' => [], 'actions' => [['type' => 'checklist', 'items' => 'Antwort lesen']]];
check('Regel für Antworten', call('automation.save', $rule, $anna)['ok']);
db()->exec('DELETE FROM notifications');
check('Antwort kommt an', request_reply($request, "Geht wieder nicht [hier](file.php?id=$secret)", $nonce(23), $ip) && !request_reply($request, 'noch einmal', $nonce(23), $ip));
run_follow_ups();
$got = comments_of($talk, $anna);
$last = end($got);
check('mit Namen und als Nachricht von außen', [$last['display_name'], $last['channel'], $last['channel_label'], $last['user_id']] === ['Mia Muster', 'in', 'von außen', null] && array_count_values(array_column($got, 'channel')) === ['' => 2, 'in' => 1]);
check('Regel lief', in_array('Antwort lesen', array_column(ticket_checklist($talk), 'text'), true));
check('sie kommt so nicht an interne Dateien', request_file($request, $secret) === null);
$seen = call('live.poll', ['ticket_id' => $talk], $anna);
check('offene Aufgabe meldet sie sofort', $seen['ticket']['news'] === 'Mia Muster hat gerade geschrieben.' && call('ticket.get', ['id' => $talk], $anna)['events'][0]['text'] !== '');
$heard = static function (string $text) use ($talk): array {
    db()->exec('DELETE FROM notifications');
    request_reply_notify($talk, $text);
    return db()->query('SELECT user_id, text FROM notifications ORDER BY user_id')->fetchAll(PDO::FETCH_KEY_PAIR);
};
db()->prepare('DELETE FROM ticket_watchers WHERE ticket_id = ?')->execute([$talk]);
check('ohne Bearbeiter erfahren es die Admins', $heard('x') === [(int)$anna['id'] => 'Mia Muster hat auf „Mia nervt wieder“ geantwortet.']);
db()->prepare('UPDATE tickets SET assignee_id = ? WHERE id = ?')->execute([$cleo['id'], $talk]);
check('sonst der Bearbeiter', array_keys($heard('x')) === [(int)$cleo['id']]);

// Gespräch mit Anfragenden: Antwort nach außen
$out = static fn (string $text, array $user, ?int $id = null): array => call('comment.add', ['ticket_id' => $id ?? $talk, 'text' => $text, 'channel' => 'out'], $user);
check('Datei einer anderen Aufgabe geht nicht raus', str_contains((string)$out('[x](file.php?id=999999)', $cleo)['error'], 'anderen Aufgabe') && count(request_messages($talk)) === 1);
$offer = file_store($talk, (int)$cleo['id'], $file('angebot.txt', 'x')['tmp_name'], 'angebot.txt')['id'];
$answer = $out("Bitte **neu starten**, siehe [angebot.txt](file.php?id=$offer)", $cleo)['comment'];
check('Antwort steht auf der Seite', [$answer['channel'], $answer['channel_label'], $answer['display_name']] === ['out', 'an Mia Muster', 'Cleo'] && array_column(request_messages($talk), 'channel') === ['in', 'out']);
check('mit der Datei daran, sonst mit keiner', request_file(ticket_request($talk), $offer)['channel'] === 'out' && request_file(ticket_request($talk), $secret) === null);
check('Verlauf nennt die Empfängerin', call('ticket.get', ['id' => $talk], $anna)['events'][0]['text'] === "Nachricht an Mia Muster: „Bitte **neu starten**, siehe [angebot.txt](file.php?id=$offer)“");
check('verschickt ist verschickt', str_contains((string)call('comment.update', ['id' => $answer['id'], 'text' => 'anders'], $cleo)['error'], 'schon verschickt'));
check('gelöscht: weg von der Seite, mit der Datei', call('comment.delete', ['id' => $answer['id']], $cleo)['ok'] && count(request_messages($talk)) === 1 && request_file(ticket_request($talk), $offer) === null);
check('nur bei Anfragen', str_contains((string)$out('x', $anna, (int)value("SELECT MAX(id) FROM tickets WHERE requester_name = '' AND archived_at IS NULL AND project_id = ?", [$p1]))['error'], 'nicht über das Formular'));
db()->prepare("UPDATE tickets SET requester_email = 'mia@example.org' WHERE id = ?")->execute([$talk]);
$mailed = $out('per E-Mail', $cleo); // hier läuft meist kein Mailserver
check('E-Mail und Seite, oder keins von beiden', $mailed['ok'] ? count(request_messages($talk)) === 2 : count(request_messages($talk)) === 1 && str_contains($mailed['error'], 'nichts gespeichert'));
check('E-Mail ist lesbar', markdown_mail("**Neu:** ![foto](file.php?id=1) und [plan.pdf](file.php?id=2), siehe [Seite](https://a.example)") === 'Neu: [Bild: foto] und [Datei: plan.pdf], siehe Seite (https://a.example)');
check('Link nur auf ganze Dateien', str_contains(markdown_render('[a](file.php?id=1)'), 'href="file.php?id=1"') && !str_contains(markdown_render('[a](file.php?id=1&x=2)'), 'href'));

// Gespräch mit Anfragenden: erledigt
$done = static function () use ($talk): array {
    request_done_mails();
    return [value('SELECT done_sent_at IS NOT NULL FROM ticket_requests WHERE ticket_id = ?', [$talk]), (int)value("SELECT COUNT(*) FROM ticket_events WHERE kind = 'request_done' AND ticket_id = ?", [$talk])];
};
$settle = static fn () => db()->prepare('UPDATE tickets SET updated_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', time() - 700), $talk]);
project_form_save($p1, $settings + ['done_mail' => '1']);
check('noch offen', $done() === [0, 0] && (int)ticket_request($talk)['is_closed'] === 0);
call('ticket.move', ['id' => $talk, 'bucket_id' => $doneBucket], $anna);
check('gerade erledigt: noch kein Bescheid', $done() === [0, 0] && (int)ticket_request($talk)['is_closed'] === 1);
$settle();
check('nach zehn Minuten einmal Bescheid', $done() === [1, 1] && $done() === [1, 1] && str_contains(call('ticket.get', ['id' => $talk], $anna)['events'][0]['text'], 'E-Mail an Mia Muster'));
call('ticket.move', ['id' => $talk, 'bucket_id' => $old[1]], $anna);
check('wieder offen', $done() === [0, 1]);
project_form_save($p1, $settings); // ohne done_mail: abgeschaltet
call('ticket.move', ['id' => $talk, 'bucket_id' => $doneBucket], $anna);
$settle();
check('abgeschaltet: abgehakt ohne E-Mail', (int)project_form($p1)['done_mail'] === 0 && $done() === [1, 1]);

// Gespräch mit Anfragenden: Papierkorb und Umbau
trash_put([$talk], (int)$anna['id']);
check('im Papierkorb gibt es die Seite nicht', request_by_token($request['token']) === null);
trash_restore([$talk], (int)$anna['id']);
check('zurückgeholt ist sie wieder da', request_by_token($request['token'])['title'] === 'Drucker im Flur');
db()->exec('DELETE FROM ticket_requests');
init_schema(db());
$rebuilt = ticket_request($talk);
check('Anfragen von früher bekommen eine Seite', $rebuilt['title'] === 'Drucker im Flur' && $rebuilt['text'] === '' && $rebuilt['token'] !== $request['token'] && $rebuilt['done_sent_at'] !== null
    && (int)value('SELECT COUNT(*) FROM ticket_requests') === (int)value("SELECT COUNT(*) FROM tickets WHERE requester_name <> ''") && $done()[1] === 1);
project_form_save($p1, $settings + ['done_mail' => '1']);

// Papierkorb
$GLOBALS['KANBAN_PROJECT'] = $p1;
db()->exec('DELETE FROM automation_rules');
$GLOBALS['KANBAN_AUTOMATION_RULES'] = [];
$make = static fn (string $title, array $more = [], ?array $who = null): int => (int)call('ticket.create', $more + ['bucket_id' => $old[0], 'title' => $title], $who ?? $anna)['id'];
$trash = static fn (): array => array_column(put_away_tickets($p1, true), 'id');
$epic = $make('Umzug', ['is_epic' => 1]);
[$box, $van] = [$make('Kartons packen', ['epic_id' => $epic]), $make('Wagen mieten', ['epic_id' => $epic])];
call('dependency.add', ['ticket_id' => $van, 'depends_on_id' => $box], $anna);
$point = call('checklist.add', ['ticket_id' => $box, 'text' => 'Klebeband'], $anna)['item']['id'];
$note = call('comment.add', ['ticket_id' => $box, 'text' => 'Keller zuerst'], $cleo)['comment']['id'];
db()->exec('DELETE FROM notifications');
notification_add((int)$cleo['id'], $box, (int)$anna['id'], 'comment', 'Anna hat kommentiert');
check('löschen darf nicht jeder', str_contains((string)call('ticket.delete', ['id' => $box], $cleo)['error'], 'angelegt hat') && !call('bulk.delete', ['ids' => [$box]], $cleo)['ok']);
check('eigene schon', call('ticket.delete', ['id' => $make('von Cleo', [], $cleo)], $cleo)['ok']);
$open = nav_counts($anna)['projects'][$p1];
check('gelöscht liegt im Papierkorb', call('ticket.delete', ['id' => $box], $anna)['ok'] && in_array($box, $trash(), true) && !in_array($box, array_column(put_away_tickets($p1, false), 'id'), true) && nav_counts($anna)['projects'][$p1] === $open - 1);
check('und ist sonst nirgends', $find('Kartons', $anna) === [] && call('ticket.get', ['id' => $box], $anna)['error'] === ticket_key($box, $p1) . ' liegt im Papierkorb.'
    && call('ticket.get', ['id' => $van], $anna)['dependencies']['depends_on'] === [] && open_blockers($van) === 0 && !str_contains(markdown_render(ticket_key($box, $p1)), '<a '));
check('Briefkasten schweigt so lange', notifications_unread_count((int)$cleo['id']) === 0 && $as($cleo, static fn (): array => my_notifications((int)$cleo['id'], 10)) === []);
check('nichts lässt sich daran ändern', array_filter([
    call('checklist.toggle', ['id' => $point, 'done' => true], $anna), call('comment.update', ['id' => $note, 'text' => 'x'], $cleo), call('comment.add', ['ticket_id' => $box, 'text' => 'x'], $anna),
    call('ticket.move', ['id' => $box, 'bucket_id' => $old[1]], $anna), call('ticket.restore', ['id' => $box], $anna), call('bulk.archive', ['ids' => [$box, $van]], $anna),
], static fn (array $answer): bool => $answer['ok']) === []);
check('Zurückholen darf jeder im Projekt', call('trash.restore', ['id' => $box], $cleo) === ['ok' => true, 'archived' => false] && $row($box)['archived_at'] === null && (int)$row($box)['epic_id'] === $epic);
check('alles wieder da', $find('Kartons', $anna) === [$box] && open_blockers($van) === 1 && isset(comments_of($box, $anna)[$note]) && notifications_unread_count((int)$cleo['id']) === 1
    && array_slice(array_column(call('ticket.get', ['id' => $box], $anna)['events'], 'text'), 0, 2) === ['Aufgabe aus dem Papierkorb geholt', 'Aufgabe gelöscht']);

db()->prepare("UPDATE tickets SET archived_at = '2026-01-01 10:00:00' WHERE id = ?")->execute([$van]);
call('ticket.delete', ['id' => $van], $anna);
check('aus dem Archiv gelöscht, ins Archiv zurück', call('trash.restore', ['id' => $van], $anna)['archived'] === true && $row($van)['archived_at'] === '2026-01-01 10:00:00');
$second = $make('Zweiter Umzug', ['is_epic' => 1]);
call('ticket.delete', ['id' => $epic], $anna);
check('Epic gelöscht: Aufgaben bleiben ohne Epic', $row($box)['epic_id'] === null && $row($van)['epic_id'] === null && $row($box)['deleted_at'] === null);
call('ticket.update', ['id' => $box, 'epic_id' => $second], $anna);
call('trash.restore', ['id' => $epic], $anna);
check('Epic zurück: mit den Aufgaben, die noch frei sind', (int)$row($van)['epic_id'] === $epic && (int)$row($box)['epic_id'] === $second);

$extra = (int)call('bucket.create', ['name' => 'Kurzzeitig', 'color' => '#6264a7'], $anna)['id'];
$last = $make('Letzte ihrer Spalte', ['bucket_id' => $extra]);
call('ticket.delete', ['id' => $last], $anna);
check('Spalte weg, Aufgabe noch im Papierkorb', call('bucket.delete', ['id' => $extra], $anna)['ok'] && call('trash.restore', ['id' => $last], $anna)['ok'] && (int)$row($last)['bucket_id'] === $old[0]);

mkdir(file_storage_dir($last), 0775, true);
file_put_contents(file_storage_dir($last) . '/a.bin', 'x');
$dropped = call('bulk.delete', ['ids' => [$last, $box]], $anna);
check('mehrere auf einmal', $dropped['deleted'] === 2 && array_diff([$last, $box], $trash()) === []);
check('endgültig löschen darf nicht jeder', !call('trash.purge', ['id' => $last], $cleo)['ok'] && !call('trash.empty', [], $cleo)['ok'] && !call('trash.purge', ['id' => $van], $anna)['ok']);
check('endgültig gelöscht, mit Dateien', call('trash.purge', ['id' => $last], $anna)['purged'] === 1 && $row($last) === [] && !is_dir(file_storage_dir($last)));
db()->prepare('UPDATE tickets SET deleted_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', strtotime('-29 days')), $box]);
check('29 Tage bleibt sie', trash_clean() === 0);
db()->prepare('UPDATE tickets SET deleted_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', strtotime('-31 days')), $box]);
check('nach 30 Tagen ist sie weg', trash_clean() === 1 && $row($box) === []);
check('Papierkorb leeren', count($trash()) === 1 && call('trash.empty', [], $anna)['purged'] === 1 && $trash() === [] && !call('trash.restore', ['id' => 1], $anna)['ok']);

// Duplizieren
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
$model = $make('Vorlage', ['description' => 'Kurz', 'priority' => 'high', 'assignee_id' => (int)$cleo['id'], 'due_date' => $day(3), 'repeat' => '1w', 'epic_id' => $second]);
$under = $make('darunter');
mkdir(file_storage_dir($model), 0775, true);
foreach (['eins', 'zwei'] as $name) {
    file_put_contents(file_storage_dir($model) . "/$name.bin", $png . $name);
    db()->prepare("INSERT INTO ticket_files (ticket_id, user_id, name, stored_name, mime, size, created_at) VALUES (?, ?, ?, ?, 'image/png', 70, ?)")->execute([$model, $cleo['id'], "$name.png", "$name.bin", $now]);
    $picture = (int)db()->lastInsertId();
}
file_put_contents(image_thumb_path(file_storage_dir($model) . '/zwei.bin'), 'klein');
call('ticket.update', ['id' => $model, 'summary' => "So geht es:\n\n![Bild](file.php?id=$picture)"], $anna);
call('ticket.labels.set', ['ticket_id' => $model, 'label_ids' => [$label]], $anna);
$point = call('checklist.add', ['ticket_id' => $model, 'text' => 'Punkt'], $anna)['item']['id'];
call('checklist.toggle', ['id' => $point, 'done' => true], $anna);
call('wiki.link.add', ['ticket_id' => $model, 'url' => 'https://example.org/a', 'title' => 'Seite'], $anna);
call('sketch.save', ['ticket_id' => $model, 'name' => 'Plan', 'data' => '{"a":1}'], $anna);
call('comment.add', ['ticket_id' => $model, 'text' => 'nur hier'], $anna);
call('dependency.add', ['ticket_id' => $model, 'depends_on_id' => $under], $anna);
db()->prepare("UPDATE tickets SET requester_name = 'Mia' WHERE id = ?")->execute([$model]);
db()->exec('DELETE FROM notifications');
$save('Neu', ['type' => 'created'], [['type' => 'checklist', 'items' => 'aus der Regel']]);
$copied = call('ticket.copy', ['id' => $model], $anna);
$copy = $row($copied['id']);
check('Kopie mit allen Angaben', $copied['key'] === ticket_key($copied['id'], $p1) && [$copy['title'], $copy['description'], $copy['priority'], (int)$copy['assignee_id'], $copy['due_date'], (int)$copy['epic_id'], (int)$copy['created_by'], (int)$copy['sprint_id']]
    === ['Vorlage (Kopie)', 'Kurz', 'high', (int)$cleo['id'], $day(3), $second, (int)$anna['id'], $sprint]);
$got = call('ticket.get', ['id' => $copied['id']], $anna);
check('mit Labels, offener Checkliste, Links und Zeichnung', array_column($got['labels'], 'id') === [$label] && array_map(static fn (array $i): array => [$i['text'], $i['done']], $got['checklist']) === [['Punkt', 0]]
    && array_column($got['wiki_links'], 'url') === ['https://example.org/a'] && value('SELECT data FROM sketches WHERE ticket_id = ?', [$copied['id']]) === '{"a":1}');
$files = ticket_files($copied['id']);
check('Dateien sind eigene', array_column($files, 'name') === ['zwei.png', 'eins.png'] && !array_intersect(array_column($files, 'stored_name'), ['eins.bin', 'zwei.bin'])
    && file_get_contents(file_storage_dir($copied['id']) . '/' . $files[1]['stored_name']) === $png . 'eins' && is_file(image_thumb_path(file_storage_dir($copied['id']) . '/' . $files[0]['stored_name'])));
check('Bild im Text zeigt auf die eigene Datei', str_contains($copy['summary'], '(file.php?id=' . $files[0]['id'] . ')') && (int)$files[0]['id'] !== $picture);
check('ohne Kommentare, Wiederholung, Abhängigkeiten und Anfragende', $got['comments'] === [] && $copy['repeat_rule'] === '' && $got['dependencies']['depends_on'] === [] && $copy['requester_name'] === '');
check('Verlauf und Meldung', $got['events'][0]['text'] === 'Aufgabe erstellt, Kopie von ' . ticket_key($model, $p1) && (int)value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND ticket_id = ?', [$cleo['id'], $copied['id']]) === 1);
$st = db()->prepare('SELECT id FROM tickets WHERE bucket_id = ? AND id IN (?, ?, ?) ORDER BY position, id');
$st->execute([$old[0], $model, $under, $copied['id']]);
check('gleich darunter', $st->fetchAll(PDO::FETCH_COLUMN) === [$model, $copied['id'], $under]);
db()->exec('DELETE FROM automation_rules');
$GLOBALS['KANBAN_AUTOMATION_RULES'] = [];
call('ticket.update', ['id' => $model, 'title' => str_repeat('ä', 200), 'repeat' => ''], $anna);
call('ticket.move', ['id' => $model, 'bucket_id' => $doneBucket], $anna);
call('ticket.archive', ['id' => $model], $anna);
$copy = $row((int)call('ticket.copy', ['id' => $model], $anna)['id']);
check('aus dem Archiv kopiert: offen auf dem Board', mb_strlen($copy['title']) === 200 && str_ends_with($copy['title'], ' (Kopie)') && (int)$copy['bucket_id'] === $old[0] && $copy['archived_at'] === null);
unlink(file_storage_dir($model) . '/eins.bin');
check('eine verlorene Datei hält nichts auf', count(ticket_files((int)call('ticket.copy', ['id' => $model], $anna)['id'])) === 1 && glob(DATA_DIR . '/files/kopie-*') === []);
check('Datenbank in Ordnung', db()->query('PRAGMA foreign_key_check')->fetchAll() === [] && value('PRAGMA integrity_check') === 'ok');

// Liste zeigt keine Spalten aus dem Innenleben
check('keine technischen Spalten in der Liste', !array_filter(array_keys(search_columns()), static fn (string $key): bool => (bool)preg_match('/archived|deleted|position|sprint_id|project_id|repeat_|requester_/', $key)));

echo "$checks Prüfungen bestanden\n";
