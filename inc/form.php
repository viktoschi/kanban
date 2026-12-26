<?php
declare(strict_types=1);

/**
 * Formular für Anfragen ohne Konto. Ein Projekt hat höchstens eins, erreichbar nur über seinen geheimen Link (form.php?f=…).
 * Aus jeder Anfrage wird eine Aufgabe; wer gefragt hat, steht in requester_name und requester_email.
 */

const FORM_FIELDS = [
    'title' => ['Worum geht es?', 150],
    'text' => ['Beschreibung', 5000],
    'name' => ['Name', 80],
    'email' => ['E-Mail', 190],
];

function project_form(int $projectId): ?array
{
    $st = db()->prepare('SELECT * FROM project_forms WHERE project_id = ?');
    $st->execute([$projectId]);
    return $st->fetch() ?: null;
}

function form_by_token(string $token): ?array
{
    $st = db()->prepare('SELECT * FROM project_forms WHERE token = ? AND is_active = 1');
    $st->execute([$token]);
    return $st->fetch() ?: null;
}

/** Einstellungen eines Projekts ändern. $in['do']: on, off, link (neuer Link) oder save. Gibt die Meldung zurück. */
function project_form_save(int $projectId, array $in): string
{
    $pdo = db();
    $token = bin2hex(random_bytes(16));
    switch ($in['do'] ?? '') {
        case 'on':
            $pdo->prepare('INSERT INTO project_forms (project_id, token, title) SELECT id, ?, name FROM projects WHERE id = ?
                ON CONFLICT(project_id) DO UPDATE SET is_active = 1')->execute([$token, $projectId]);
            return 'Das Formular ist eingeschaltet. Den Link kannst du jetzt weitergeben.';
        case 'off':
            $pdo->prepare('UPDATE project_forms SET is_active = 0 WHERE project_id = ?')->execute([$projectId]);
            return 'Das Formular ist ausgeschaltet.';
        case 'link':
            $pdo->prepare('UPDATE project_forms SET token = ? WHERE project_id = ?')->execute([$token, $projectId]);
            return 'Neuer Link erzeugt. Der alte geht nicht mehr.';
    }

    $title = trim($in['title'] ?? '');
    $intro = trim($in['intro'] ?? '');
    if ($title === '' || mb_strlen($title) > 100) {
        throw new InvalidArgumentException('Bitte eine Überschrift angeben, höchstens 100 Zeichen.');
    }
    if (mb_strlen($intro) > 2000) {
        throw new InvalidArgumentException('Der Text darüber ist zu lang, höchstens 2000 Zeichen.');
    }
    // Spalte, Person und Label nur aus diesem Projekt; alles andere wird leer
    $pdo->prepare('UPDATE project_forms SET title = ?, intro = ?, need_email = ?,
            bucket_id = (SELECT id FROM buckets WHERE id = ? AND project_id = project_forms.project_id),
            label_id = (SELECT id FROM labels WHERE id = ? AND project_id = project_forms.project_id),
            assignee_id = ?
        WHERE project_id = ?')->execute([
            $title, $intro, isset($in['need_email']) ? 1 : 0, (int)($in['bucket_id'] ?? 0), (int)($in['label_id'] ?? 0),
            form_assignee((int)($in['assignee_id'] ?? 0), $projectId), $projectId,
        ]);
    return 'Formular gespeichert.';
}

/** Zuständige Person, solange ihr Konto aktiv ist und sie das Projekt sehen darf */
function form_assignee(int $userId, int $projectId): ?int
{
    $person = $userId > 0 ? get_user_by_id($userId) : null;
    return $person && (int)$person['is_active'] === 1 && can_access_project($person, $projectId) ? $userId : null;
}

/** Eingaben von draußen: gültiges UTF-8 ohne Steuerzeichen, und kein Link versteckt seine Adresse hinter anderem Text */
function form_values(array $in): array
{
    $values = [];
    foreach (array_keys(FORM_FIELDS) as $key) {
        $value = str_replace(["\r\n", "\r", "\t", ']('], ["\n", "\n", ' ', '] ('], mb_scrub($in[$key] ?? ''));
        $value = (string)preg_replace('/[^\P{Cc}\n]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $value);
        $values[$key] = trim($key === 'text' ? $value : (string)preg_replace('/\s+/u', ' ', $value));
    }
    return $values;
}

/** Was an der Anfrage nicht stimmt, oder null. $in: website (Falle für Programme), t (wann das Formular aufging), n (Einmal-Kennung) */
function form_error(array $form, array $values, array $in): ?string
{
    if (($in['website'] ?? '') !== '' || time() - (int)($in['t'] ?? 0) < 3 || !preg_match('/^[a-f0-9]{16}$/D', $in['n'] ?? '')) {
        return 'Das hat nicht geklappt. Bitte noch einmal auf „Absenden“ klicken.';
    }
    foreach (FORM_FIELDS as $key => [$label, $max]) {
        if ($values[$key] === '' && ($key === 'title' || $key === 'name' || ($key === 'email' && (int)$form['need_email'] === 1))) {
            return 'Bitte „' . $label . '“ ausfüllen.';
        }
        if (mb_strlen($values[$key]) > $max) {
            return '„' . $label . '“ ist zu lang, höchstens ' . $max . ' Zeichen.';
        }
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) {
        return 'Die E-Mail-Adresse stimmt so nicht.';
    }
    return null;
}

/** Der Anschluss hinter einer Adresse: Bei IPv6 gehört jedem Anschluss ein ganzer /64-Block */
function form_network(string $ip): string
{
    $raw = (string)@inet_pton($ip);
    if (strlen($raw) === 16 && !str_starts_with($raw, str_repeat("\0", 10) . "\xff\xff")) {
        $raw = substr($raw, 0, 8);
    }
    return bin2hex($raw);
}

/**
 * Anfrage als Aufgabe ablegen und ihre id zurückgeben. Dieselbe Einmal-Kennung noch einmal (Doppelklick, neu geladen): null.
 * @throws InvalidArgumentException wenn gerade zu viele Anfragen kommen
 */
function form_submit(array $form, array $values, string $nonce, string $ip): ?int
{
    $pdo = db();
    $projectId = (int)$form['project_id'];
    $network = form_network($ip);
    $assigneeId = form_assignee((int)$form['assignee_id'], $projectId);

    $pdo->beginTransaction();
    try {
        form_posts_clean(); // schreibt zuerst: Zwei gleichzeitige Anfragen laufen ab hier nacheinander
        $st = $pdo->prepare('SELECT COUNT(*) AS day, COALESCE(SUM(network = ?), 0) AS own_day,
                COALESCE(SUM(network = ? AND created_at > ?), 0) AS own_now, COALESCE(SUM(nonce = ?), 0) AS again
            FROM form_posts WHERE project_id = ?');
        $st->execute([$network, $network, time() - 600, $nonce, $projectId]);
        $count = $st->fetch();
        if ((int)$count['again'] > 0) {
            $pdo->commit();
            return null;
        }
        if ((int)$count['own_now'] >= 20 || (int)$count['own_day'] >= 100) {
            throw new InvalidArgumentException('Von diesem Anschluss kamen gerade sehr viele Anfragen. Bitte später noch einmal versuchen.');
        }
        if ((int)$count['day'] >= 300) {
            throw new InvalidArgumentException('Heute sind schon sehr viele Anfragen eingegangen. Bitte morgen noch einmal versuchen.');
        }
        $ticketId = ticket_insert($projectId, open_bucket($projectId, (int)$form['bucket_id']), [
            'title' => $values['title'],
            'summary' => $values['text'],
            'assignee_id' => $assigneeId,
            'requester_name' => $values['name'],
            'requester_email' => $values['email'],
        ]);
        if ($form['label_id'] !== null) {
            $pdo->prepare('INSERT INTO ticket_labels (ticket_id, label_id) VALUES (?, ?)')->execute([$ticketId, (int)$form['label_id']]);
        }
        $pdo->prepare('INSERT INTO form_posts (nonce, project_id, network, ticket_key, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$nonce, $projectId, $network, ticket_key($ticketId, $projectId), time()]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if ($assigneeId !== null) {
        add_watcher($ticketId, $assigneeId);
    }
    ticket_event_log($ticketId, null, 'created', 'form', null, $values['name']);
    run_follow_ups();
    return $ticketId;
}

/** Anschlüsse und Einmal-Kennungen braucht nach einem Tag niemand mehr */
function form_posts_clean(): void
{
    db()->prepare('DELETE FROM form_posts WHERE created_at < ?')->execute([time() - 86400]);
}

/** Nummer der Aufgabe zu einer abgeschickten Anfrage, für die Seite danach */
function form_receipt(array $form, string $nonce): ?string
{
    $st = db()->prepare('SELECT ticket_key FROM form_posts WHERE nonce = ? AND project_id = ?');
    $st->execute([$nonce, (int)$form['project_id']]);
    return $st->fetchColumn() ?: null;
}

/** Meldung an die zuständige Person, sonst an die Projekt-Admins und ohne solche an die System-Admins */
function form_notify(array $form, int $ticketId): void
{
    $ticket = get_ticket($ticketId);
    if (!$ticket || $ticket['archived_at'] !== null) {
        return; // eine Regel hat sie schon weggelegt
    }
    $projectId = (int)$ticket['project_id'];
    if ($ticket['assignee_id'] !== null) {
        if ((int)$ticket['assignee_id'] !== (int)$form['assignee_id']) {
            return; // eine Regel hat sie vergeben und der Person das schon gemeldet
        }
        $people = [(int)$ticket['assignee_id']];
    } else {
        $people = db()->prepare("SELECT u.id FROM users u JOIN project_members m ON m.user_id = u.id
            WHERE m.project_id = ? AND m.role = 'admin' AND u.is_active = 1");
        $people->execute([$projectId]);
        $people = $people->fetchAll(PDO::FETCH_COLUMN)
            ?: db()->query('SELECT id FROM users WHERE is_admin = 1 AND is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    }

    $from = $ticket['requester_name'] . ($ticket['requester_email'] !== '' ? ' (' . $ticket['requester_email'] . ')' : '');
    foreach ($people as $userId) {
        notification_add((int)$userId, $ticketId, null, 'request', 'Neue Anfrage von ' . $ticket['requester_name'] . ': „' . $ticket['title'] . '“');
        $person = get_user_by_id((int)$userId);
        if ((int)$person['notify_email'] === 1 && notify_email_valid($person['email'])) {
            notify_mail($person['email'], 'Neue Anfrage: ' . $ticket['title'], implode("\n", [
                'Hallo ' . $person['display_name'] . ',',
                '',
                $from . ' hat das Formular „' . $form['title'] . '“ ausgefüllt.',
                '',
                $ticket['title'],
                ...($ticket['summary'] !== '' ? ['', $ticket['summary']] : []),
                '',
                'Aufgabe öffnen: ' . ticket_url($ticketId, $projectId, true),
            ]));
        }
    }
}
