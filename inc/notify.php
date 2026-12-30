<?php
declare(strict_types=1);

function notify_app_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = (string)($_SERVER['HTTP_HOST'] ?? APP_HOST);
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/kanban/api.php'));
    $dir = rtrim(dirname($script), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function notify_mail(string $to, string $subject, string $body, string $fromName = MAIL_FROM_NAME): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $from = MAIL_FROM;
    $appHost = parse_url(notify_app_url(), PHP_URL_HOST);
    $host = is_string($appHost) && $appHost !== '' ? $appHost : 'localhost';

    $fp = @stream_socket_client('tcp://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, SMTP_TIMEOUT);
    if (!$fp) {
        error_log('Kanban: SMTP-Verbindung fehlgeschlagen: ' . $errno . ' ' . $errstr);
        return false;
    }
    stream_set_timeout($fp, SMTP_TIMEOUT);

    $read = function () use ($fp) {
        $out = '';
        while (($line = fgets($fp, 2048)) !== false) {
            $out .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        return $out;
    };
    $send = function (string $line) use ($fp) {
        fwrite($fp, $line . "\r\n");
    };

    $banner = $read();
    if (substr($banner, 0, 3) !== '220') {
        fclose($fp);
        error_log('Kanban: SMTP-Banner unerwartet: ' . trim($banner));
        return false;
    }

    $send('EHLO ' . $host);
    $ehlo = $read();
    if (substr($ehlo, 0, 3) !== '250') {
        $send('HELO ' . $host);
        $helo = $read();
        if (substr($helo, 0, 3) !== '250') {
            fclose($fp);
            error_log('Kanban: SMTP EHLO/HELO fehlgeschlagen: ' . trim($helo));
            return false;
        }
    }

    $send('MAIL FROM:<' . $from . '>');
    $mailFrom = $read();
    if (!in_array(substr($mailFrom, 0, 3), ['250', '251'], true)) {
        fclose($fp);
        error_log('Kanban: SMTP MAIL FROM abgelehnt: ' . trim($mailFrom));
        return false;
    }

    $send('RCPT TO:<' . $to . '>');
    $recipient = $read();
    if (!in_array(substr($recipient, 0, 3), ['250', '251'], true)) {
        fclose($fp);
        error_log('Kanban: SMTP RCPT TO abgelehnt: ' . trim($recipient));
        return false;
    }

    $send('DATA');
    $data = $read();
    if (substr($data, 0, 3) !== '354') {
        fclose($fp);
        error_log('Kanban: SMTP DATA abgelehnt: ' . trim($data));
        return false;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $headers = [
        'From: ' . $encodedFrom . ' <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . $encodedSubject,
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $host . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: quoted-printable',
        'X-Mailer: Kanban',
    ];

    // bricht zu lange Zeilen unsichtbar um; Mailserver lehnen Zeilen ab 1000 Zeichen ab
    $body = quoted_printable_encode(str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $body)));
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
    $message = preg_replace('/^\./m', '..', $message);
    fwrite($fp, $message . "\r\n.\r\n");

    $result = $read();
    $ok = substr($result, 0, 3) === '250';
    $send('QUIT');
    fclose($fp);

    if (!$ok) {
        error_log('Kanban: SMTP-Versand fehlgeschlagen für ' . $to . ': ' . trim($result));
    }
    return $ok;
}

function notify_ticket_event(int $ticketId, int $actorId, string $event, string $detail = '', array $mentionIds = []): void
{
    $ticket = get_ticket($ticketId);
    if (!$ticket) {
        return;
    }
    $actor = get_user_by_id($actorId);
    $actorName = $actor ? (string)$actor['display_name'] : 'Jemand';
    $ticketTitle = (string)$ticket['title'];
    $isEpic = (int)($ticket['is_epic'] ?? 0) === 1;
    $acc = $isEpic ? 'das Epic' : 'die Aufgabe';
    $subjectEdit = $isEpic ? 'Epic bearbeitet: ' : 'Aufgabe bearbeitet: ';
    $subjectNew = $isEpic ? 'Neues Epic: ' : 'Neue Aufgabe: ';
    $subjectUpdated = $isEpic ? 'Epic aktualisiert: ' : 'Aufgabe aktualisiert: ';
    $openLabel = $isEpic ? 'Epic öffnen: ' : 'Aufgabe öffnen: ';

    $recipients = [];
    foreach (ticket_watchers($ticketId) as $watcher) {
        $recipients[(int)$watcher['id']] = $watcher;
    }
    if (!empty($ticket['assignee_id'])) {
        $assignee = get_user_by_id((int)$ticket['assignee_id']);
        if ($assignee) {
            $recipients[(int)$assignee['id']] = $assignee;
        }
    }
    foreach ($mentionIds as $mentionId) {
        $mentionedUser = get_user_by_id((int)$mentionId);
        if ($mentionedUser) {
            $recipients[(int)$mentionedUser['id']] = $mentionedUser;
        }
    }
    unset($recipients[$actorId]);
    // Nur Leute benachrichtigen, die das Projekt sehen dürfen
    foreach ($recipients as $recipientId => $recipient) {
        if (!can_access_project($recipient, (int)$ticket['project_id'])) {
            unset($recipients[$recipientId]);
        }
    }

    $mentioned = [];
    foreach ($mentionIds as $mentionId) {
        $mentioned[(int)$mentionId] = true;
    }

    $url = ticket_url($ticketId, (int)$ticket['project_id'], true);
    $detail = trim($detail);
    if (mb_strlen($detail) > 4000) {
        $detail = mb_substr($detail, 0, 4000) . '…';
    }

    foreach ($recipients as $recipient) {
        if ((int)$recipient['is_active'] !== 1) {
            continue;
        }
        $isMention = isset($mentioned[(int)$recipient['id']]);
        if ($event === 'comment') {
            $noteText = $isMention
                ? $actorName . ' hat dich in einem Kommentar zu „' . $ticketTitle . '“ erwähnt.'
                : $actorName . ' hat „' . $ticketTitle . '“ kommentiert.';
        } elseif ($event === 'created') {
            $noteText = $actorName . ' hat dir „' . $ticketTitle . '“ zugewiesen.';
        } elseif ($event === 'update') {
            $noteText = $isMention
                ? $actorName . ' hat dich in „' . $ticketTitle . '“ erwähnt.'
                : $actorName . ' hat „' . $ticketTitle . '“ bearbeitet.';
        } else {
            $noteText = $actorName . ' hat „' . $ticketTitle . '“ aktualisiert.';
        }
        notification_add((int)$recipient['id'], $ticketId, $actorId, $event, $noteText);
        if ((int)($recipient['notify_email'] ?? 1) !== 1) {
            continue;
        }
        $email = trim((string)($recipient['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        $name = (string)$recipient['display_name'];
        $lines = ['Hallo ' . $name . ',', ''];

        if ($event === 'comment') {
            $subject = ($isMention ? 'Erwähnung: ' : 'Neuer Kommentar: ') . $ticketTitle;
            if ($isMention) {
                $lines[] = $actorName . ' hat dich in einem Kommentar zu „' . $ticketTitle . '“ erwähnt:';
            } else {
                $lines[] = $actorName . ' hat „' . $ticketTitle . '“ kommentiert:';
            }
            $lines[] = '';
            $lines[] = $detail;
        } elseif ($event === 'update') {
            $subject = ($isMention ? 'Erwähnung: ' : $subjectEdit) . $ticketTitle;
            $lines[] = $actorName . ' hat ' . $acc . ' „' . $ticketTitle . '“ bearbeitet.';
            if ($detail !== '') {
                $lines[] = '';
                $lines[] = $detail;
            }
        } elseif ($event === 'created') {
            $subject = $subjectNew . $ticketTitle;
            $lines[] = $actorName . ' hat ' . $acc . ' „' . $ticketTitle . '“ erstellt und dir zugewiesen.';
            if ($detail !== '') {
                $lines[] = '';
                $lines[] = $detail;
            }
        } else {
            $subject = $subjectUpdated . $ticketTitle;
            $lines[] = $actorName . ' hat ' . $acc . ' „' . $ticketTitle . '“ aktualisiert.';
            if ($detail !== '') {
                $lines[] = '';
                $lines[] = $detail;
            }
        }

        $lines[] = '';
        $lines[] = $openLabel . $url;
        $lines[] = '';
        $lines[] = 'Du erhältst diese E-Mail, weil du bei „' . $ticketTitle . '“ beteiligt bist.';
        notify_mail_later($email, $subject, implode("\n", $lines));
    }
}

function notify_mention_users(int $ticketId, int $actorId, array $mentionIds, string $context = '', array $skipUserIds = []): void
{
    $ticket = get_ticket($ticketId);
    if (!$ticket || !$mentionIds) {
        return;
    }
    $actor = get_user_by_id($actorId);
    $actorName = $actor ? (string)$actor['display_name'] : 'Jemand';
    $ticketTitle = (string)$ticket['title'];
    $isEpic = (int)($ticket['is_epic'] ?? 0) === 1;
    $where = $isEpic ? 'im Epic' : 'in der Aufgabe';
    $openLabel = $isEpic ? 'Epic öffnen: ' : 'Aufgabe öffnen: ';
    $url = ticket_url($ticketId, (int)$ticket['project_id'], true);

    $context = trim($context);
    if (mb_strlen($context) > 1200) {
        $context = mb_substr($context, 0, 1200) . '…';
    }

    $skip = [];
    foreach ($skipUserIds as $skipId) {
        $skip[(int)$skipId] = true;
    }

    $done = [];
    foreach ($mentionIds as $mentionId) {
        $userId = (int)$mentionId;
        if ($userId <= 0 || $userId === $actorId || isset($skip[$userId]) || isset($done[$userId])) {
            continue;
        }
        $done[$userId] = true;
        $mentionedUser = get_user_by_id($userId);
        if (!$mentionedUser || (int)$mentionedUser['is_active'] !== 1) {
            continue;
        }

        notification_add($userId, $ticketId, $actorId, 'mention', $actorName . ' hat dich ' . $where . ' „' . $ticketTitle . '“ erwähnt.');

        if ((int)($mentionedUser['notify_email'] ?? 1) !== 1) {
            continue;
        }
        $email = trim((string)($mentionedUser['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        $lines = [
            'Hallo ' . $mentionedUser['display_name'] . ',',
            '',
            $actorName . ' hat dich ' . $where . ' „' . $ticketTitle . '“ erwähnt.',
        ];
        if ($context !== '') {
            $lines[] = '';
            $lines[] = $context;
        }
        $lines[] = '';
        $lines[] = $openLabel . $url;
        $lines[] = '';
        $lines[] = 'Du erhältst diese E-Mail, weil du dort erwähnt wurdest.';
        notify_mail_later($email, 'Erwähnung: ' . $ticketTitle, implode("\n", $lines));
    }
}

/** Nach der Antwort senden; wer wissen muss, ob es geklappt hat, nimmt notify_mail(). */
function notify_mail_later(string $to, string $subject, string $body): void
{
    after_response(static fn(): bool => notify_mail($to, $subject, $body));
}

function notify_email_valid(?string $email): bool
{
    return $email !== null && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function notify_admins_new_user(array $newUser): void
{
    $usersUrl = notify_app_url() . '/index.php?view=users';
    $admins = db()->query('SELECT * FROM users WHERE is_admin = 1 AND is_active = 1')->fetchAll();
    foreach ($admins as $admin) {
        if ((int)($admin['notify_email'] ?? 1) !== 1) {
            continue;
        }
        $email = trim((string)($admin['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $body = 'Hallo ' . $admin['display_name'] . ",\n\n";
        $body .= $newUser['display_name'] . ' (@' . $newUser['username'] . ') hat ein Konto beantragt.';
        if (!empty($newUser['email'])) {
            $body .= "\n" . 'E-Mail: ' . $newUser['email'];
        }
        $body .= "\n\nFreischalten: " . $usersUrl . "\n";
        notify_mail_later($email, 'Neue Registrierung: ' . $newUser['username'], $body);
    }
}
