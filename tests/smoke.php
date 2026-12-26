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
$send = static function (array $in, string $nonce, string $ip = '198.51.100.7') use (&$form): int|string|null {
    $values = form_values($in);
    try {
        return form_error($form, $values, $in + ['t' => (string)(time() - 10), 'n' => $nonce]) ?? form_submit($form, $values, $nonce, $ip);
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};
$ask = ['title' => " Drucker  im\r\nFlur ", 'text' => "Papierstau\r\n\r\n[Bank](https://a.example)\x00\xff \u{202E}exe", 'name' => 'Mia Muster', 'email' => 'mia@example.org'];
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
check('Nummer für die Dankeseite', form_receipt($form, $nonce(1)) === ticket_key($asked, $p1) && form_receipt($form, $nonce(2)) === null);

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

// Liste zeigt keine Spalten aus dem Innenleben
check('keine technischen Spalten in der Liste', !array_filter(array_keys(search_columns()), static fn (string $key): bool => (bool)preg_match('/archived|position|sprint_id|project_id|repeat_|requester_/', $key)));

echo "$checks Prüfungen bestanden\n";
