<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/notify.php';
require __DIR__ . '/inc/folio.php';
require __DIR__ . '/inc/totp.php';
require __DIR__ . '/inc/security.php';
require __DIR__ . '/inc/twofa_flow.php';

db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'logout') {
    csrf_check();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirect('index.php?view=login');
}

if (!users_exist()) {
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'setup') {
        csrf_check();
        $display = trim((string)($_POST['display_name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $password2 = (string)($_POST['password2'] ?? '');
        $error = validate_new_user($display, $username, $password, $password2);
        if ($error === null) {
            $st = db()->prepare('INSERT INTO users (username, display_name, password_hash, color, is_admin, is_active, created_at) VALUES (?, ?, ?, ?, 1, 1, ?)');
            try {
                $st->execute([$username, $display, password_hash($password, PASSWORD_DEFAULT), palette()[0], date('Y-m-d H:i:s')]);
                $newUserId = (int)db()->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['pending_setup_uid'] = $newUserId;
                $_SESSION['pending_setup_at'] = time();
                flash('ok', 'Willkommen! Bitte richte zuerst die Zwei-Faktor-Authentifizierung ein.');
                redirect('index.php?view=2fa_setup');
            } catch (PDOException $e) {
                $error = 'Der Benutzername ist schon vergeben.';
            }
        }
    }
    require __DIR__ . '/inc/views/setup.php';
    exit;
}

if (!current_user()) {
    $view = (string)($_GET['view'] ?? 'login');

    if ($view === 'register') {
        $error = null;
        $success = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'register') {
            csrf_check();
            $display = trim((string)($_POST['display_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $password2 = (string)($_POST['password2'] ?? '');
            $honeypot = trim((string)($_POST['website'] ?? ''));

            $throttle = $honeypot !== '' ? 'silent' : register_throttle_check(login_client_ip());
            if ($throttle === 'silent') {
                $success = true;
            } elseif ($throttle !== null) {
                $error = $throttle;
            } else {
                register_throttle_record(login_client_ip());
                if ($display === '') {
                    $display = $username;
                }
                $error = validate_new_user($display, $username, $password, $password2);
                if ($error === null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Bitte eine gültige E-Mail-Adresse angeben.';
                }
                if ($error === null && get_user_by_username($username)) {
                    $error = 'Dieser Benutzername ist schon vergeben.';
                }
                if ($error === null) {
                    $st = db()->prepare('SELECT id FROM users WHERE email = ? COLLATE NOCASE');
                    $st->execute([$email]);
                    if ($st->fetchColumn()) {
                        $error = 'Diese E-Mail-Adresse wird schon verwendet.';
                    }
                }
                if ($error === null) {
                    $colors = palette();
                    $color = $colors[array_rand($colors)];
                    $st = db()->prepare('INSERT INTO users (username, display_name, password_hash, color, email, notify_email, is_admin, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, 0, 0, ?)');
                    try {
                        $st->execute([$username, $display, password_hash($password, PASSWORD_DEFAULT), $color, $email, date('Y-m-d H:i:s')]);
                        $success = true;
                        notify_admins_new_user([
                            'username' => $username,
                            'display_name' => $display,
                            'email' => $email,
                        ]);
                    } catch (PDOException $e) {
                        $error = 'Die Registrierung konnte nicht gespeichert werden.';
                    }
                }
            }
        }
        if (!$success) {
            $_SESSION['register_form_at'] = time();
        }
        require __DIR__ . '/inc/views/register.php';
        exit;
    }

    if (isset($_GET['cancel'])) {
        twofa_clear_pending();
        redirect('index.php?view=login');
    }

    if ($view === '2fa') {
        $pendingUser = twofa_pending('2fa');
        if (!$pendingUser) {
            redirect('index.php?view=login');
        }
        if ((int)$pendingUser['totp_enabled'] !== 1) {
            redirect('index.php?view=2fa_setup');
        }
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === '2fa_verify') {
            csrf_check();
            $error = twofa_verify_submit($pendingUser, (string)($_POST['code'] ?? ''));
            if ($error === null) {
                redirect('index.php?view=home');
            }
        }
        require __DIR__ . '/inc/views/2fa.php';
        exit;
    }

    if ($view === '2fa_setup') {
        $pendingUser = twofa_pending('setup');
        if (!$pendingUser) {
            redirect('index.php?view=login');
        }
        if ((int)$pendingUser['totp_enabled'] === 1) {
            twofa_finish($pendingUser);
            redirect('index.php?view=home');
        }
        $setupSecret = (string)($_SESSION['pending_setup_secret'] ?? '');
        if ($setupSecret === '') {
            $setupSecret = totp_secret();
            $_SESSION['pending_setup_secret'] = $setupSecret;
        }
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === '2fa_setup_confirm') {
            csrf_check();
            $error = twofa_setup_submit($pendingUser, (string)($_POST['code'] ?? ''), $setupSecret);
            if ($error === null) {
                redirect('index.php?view=2fa_recovery');
            }
        }
        require __DIR__ . '/inc/views/2fa_setup.php';
        exit;
    }

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'login') {
        csrf_check();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip = login_client_ip();
        $throttle = login_throttle_state($username, $ip);
        if ($throttle['locked']) {
            $error = 'Zu viele Fehlversuche. Bitte in ' . max(1, (int)$throttle['retry_minutes']) . ' Minuten erneut versuchen.';
        } else {
            $st = db()->prepare('SELECT * FROM users WHERE username = ?');
            $st->execute([$username]);
            $row = $st->fetch();
            if ($row && password_verify($password, $row['password_hash'])) {
                if ((int)$row['is_active'] !== 1) {
                    $error = 'Dein Konto ist noch nicht freigeschaltet. Bitte warte auf die Bestätigung.';
                } else {
                    login_throttle_record($username, $ip, true);
                    twofa_begin($row);
                }
            } else {
                login_throttle_record($username, $ip, false);
                $error = 'Benutzername oder Passwort ist falsch.';
            }
        }
        usleep(400000);
    }
    require __DIR__ . '/inc/views/login.php';
    exit;
}

$user = require_login();
$view = (string)($_GET['view'] ?? 'board');

$keyParam = trim((string)($_GET['key'] ?? ''));
if ($keyParam !== '') {
    $parsedKey = ticket_parse_key($keyParam);
    if ($parsedKey !== null) {
        $_SESSION['project_id'] = $parsedKey['project_id'];
        $_GET['ticket'] = (string)$parsedKey['id'];
        $_GET['view'] = 'board';
        $view = 'board';
    } else {
        redirect('index.php?view=board');
    }
}

$rawTicketParam = trim((string)($_GET['ticket'] ?? ''));
if ($rawTicketParam !== '' && !ctype_digit($rawTicketParam)) {
    $parsedTicket = ticket_parse_key($rawTicketParam);
    if ($parsedTicket !== null) {
        $_SESSION['project_id'] = $parsedTicket['project_id'];
        $_GET['ticket'] = (string)$parsedTicket['id'];
        $_GET['view'] = 'board';
        $view = 'board';
    } else {
        unset($_GET['ticket']);
    }
}

if (isset($_GET['project'])) {
    $requestedProject = (int)$_GET['project'];
    if ($requestedProject > 0 && project_exists($requestedProject)) {
        $_SESSION['project_id'] = $requestedProject;
        unset($_SESSION['search_jql']);
        $switchParams = $_GET;
        $switchView = (string)($switchParams['view'] ?? '');
        unset(
            $switchParams['project'],
            $switchParams['f'],
            $switchParams['saved'],
            $switchParams['page'],
            $switchParams['ticket'],
            $switchParams['label'],
            $switchParams['view'],
            $switchParams['mode']
        );
        if ($switchView === 'settings') {
            $switchParams['view'] = 'settings';
        }
        redirect('index.php' . ($switchParams ? '?' . http_build_query($switchParams) : ''));
    }
}

if (!empty($_GET['ticket'])) {
    $ticketProjectStmt = db()->prepare('SELECT project_id FROM tickets WHERE id = ?');
    $ticketProjectStmt->execute([(int)$_GET['ticket']]);
    $ticketProjectId = (int)$ticketProjectStmt->fetchColumn();
    if ($ticketProjectId > 0 && $ticketProjectId !== (int)($_SESSION['project_id'] ?? 0)) {
        $_SESSION['project_id'] = $ticketProjectId;
    }
}
current_project_id();

if (!empty($_GET['note'])) {
    $noteId = (int)$_GET['note'];
    if ($noteId > 0) {
        $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $st->execute([$noteId, (int)$user['id']]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = (string)($_POST['form'] ?? '');
    if ($form === '2fa_recovery') {
        csrf_check();
        $current = (string)($_POST['current_password'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('error', 'Das aktuelle Passwort ist falsch.');
        } elseif ((int)$user['totp_enabled'] !== 1) {
            flash('error', '2FA ist für dieses Konto nicht aktiv.');
        } else {
            $codes = totp_recovery_generate();
            $hashJson = totp_recovery_hash_codes($codes);
            db()->prepare('UPDATE users SET totp_recovery = ? WHERE id = ?')
                ->execute([$hashJson, (int)$user['id']]);
            $_SESSION['new_recovery_codes'] = $codes;
            flash('ok', 'Neue Wiederherstellungscodes erzeugt. Bitte jetzt speichern.');
            redirect('index.php?view=2fa_recovery');
        }
    }
    if ($form === '2fa_recovery_done') {
        csrf_check();
        unset($_SESSION['new_recovery_codes']);
        redirect('index.php?view=home');
    }
    if ($form === '2fa_reset_user') {
        if (!is_admin($user)) {
            flash('error', 'Keine Berechtigung.');
            redirect('index.php?view=users');
        }
        csrf_check();
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId <= 0) {
            flash('error', 'Benutzer fehlt.');
            redirect('index.php?view=users');
        }
        db()->prepare('UPDATE users SET totp_secret = \'\', totp_enabled = 0, totp_recovery = \'\', totp_last_used = 0 WHERE id = ?')
            ->execute([$targetId]);
        flash('ok', '2FA wurde zurückgesetzt. Der Benutzer muss sie beim nächsten Login neu einrichten.');
        redirect('index.php?view=users');
    }
    if ($form === 'profile') {
        csrf_check();
        $display = trim((string)($_POST['display_name'] ?? ''));
        $color = (string)($_POST['color'] ?? '');
        $email = trim((string)($_POST['email'] ?? ''));
        $notifyEmail = isset($_POST['notify_email']) ? 1 : 0;
        if ($display === '' || mb_strlen($display) > 80) {
            flash('error', 'Bitte einen Anzeigenamen angeben (max. 80 Zeichen).');
        } elseif (!is_hex_color($color)) {
            flash('error', 'Bitte eine gültige Farbe wählen.');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Bitte eine gültige E-Mail-Adresse angeben.');
        } else {
            $st = db()->prepare('UPDATE users SET display_name = ?, color = ?, email = ?, notify_email = ? WHERE id = ?');
            $st->execute([$display, $color, $email !== '' ? $email : null, $notifyEmail, (int)$user['id']]);
            flash('ok', 'Profil gespeichert.');
        }
        redirect('index.php?view=profile');
    }
    if ($form === 'password') {
        csrf_check();
        $current = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $new2 = (string)($_POST['new_password2'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('error', 'Das aktuelle Passwort ist falsch.');
        } elseif (mb_strlen($new) < 8) {
            flash('error', 'Das neue Passwort muss mindestens 8 Zeichen haben.');
        } elseif ($new !== $new2) {
            flash('error', 'Die neuen Passwörter stimmen nicht überein.');
        } else {
            $st = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $st->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            flash('ok', 'Passwort geändert.');
        }
        redirect('index.php?view=profile');
    }
    if ($form === 'search') {
        csrf_check();
        $postedJql = '';
        $encodedJql = (string)($_POST['jql'] ?? '');
        if ($encodedJql !== '') {
            $normalized = strtr($encodedJql, '-_', '+/');
            $normalized .= str_repeat('=', (4 - strlen($normalized) % 4) % 4);
            $decoded = base64_decode($normalized, true);
            if ($decoded !== false) {
                $postedJql = trim($decoded);
            }
        }
        if (mb_strlen($postedJql) > 2000) {
            $postedJql = mb_substr($postedJql, 0, 2000);
        }
        $_SESSION['search_jql'] = $postedJql;
        redirect('index.php?view=search&mode=advanced');
    }
    if ($form === 'project.create') {
        csrf_check();
        $name = trim((string)($_POST['name'] ?? ''));
        $color = (string)($_POST['color'] ?? '#6264a7');
        $shortCode = trim((string)($_POST['short_code'] ?? ''));
        try {
            $newProjectId = project_create($name, $color, $shortCode, (int)$user['id']);
            $_SESSION['project_id'] = $newProjectId;
            unset($_SESSION['search_jql']);
            flash('ok', 'Projekt „' . $name . '“ angelegt.');
            redirect('index.php?view=board');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
            redirect('index.php?view=projects');
        }
    }
    if ($form === 'project.update') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $color = (string)($_POST['color'] ?? '#6264a7');
        if (!is_project_admin($user, $projectId)) {
            flash('error', 'Nur Projekt-Admins können das Projekt bearbeiten.');
            redirect('index.php?view=settings');
        }
        try {
            $folioSpace = null;
            if (is_admin($user) && isset($_POST['folio_space'])) {
                // nur System-Admin: sonst könnte ein Projekt-Admin fremde Wiki-Bereiche freischalten
                $folioSpace = trim((string)$_POST['folio_space']);
                if (!preg_match('/^[A-Za-z0-9._-]{0,80}$/', $folioSpace)) {
                    throw new InvalidArgumentException('Folio-Bereich: nur Buchstaben, Ziffern, Punkt, Binde- und Unterstrich.');
                }
            }
            project_update($projectId, $name, $color, isset($_POST['scrum_enabled']));
            if ($folioSpace !== null) {
                db()->prepare('UPDATE projects SET folio_space = ? WHERE id = ?')->execute([$folioSpace, $projectId]);
            }
            flash('ok', 'Projekt gespeichert.');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=settings');
    }
    if (in_array($form, ['sprint.create', 'sprint.start', 'sprint.complete', 'sprint.delete'], true)) {
        csrf_check();
        $sprintProjectId = current_project_id();
        if (!is_project_admin($user, $sprintProjectId)) {
            flash('error', 'Nur Projekt-Admins verwalten Sprints.');
            redirect('index.php?view=backlog');
        }
        try {
            if ($form === 'sprint.create') {
                $name = trim((string)($_POST['name'] ?? ''));
                $goal = trim((string)($_POST['goal'] ?? ''));
                $start = trim((string)($_POST['start_date'] ?? ''));
                $end = trim((string)($_POST['end_date'] ?? ''));
                foreach ([$start, $end] as $dateValue) {
                    if ($dateValue !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateValue)) {
                        throw new InvalidArgumentException('Datum bitte als JJJJ-MM-TT angeben.');
                    }
                }
                if ($start !== '' && $end !== '' && $end < $start) {
                    throw new InvalidArgumentException('Sprint-Ende liegt vor dem Start.');
                }
                if ($name === '' || mb_strlen($name) > 80) {
                    throw new InvalidArgumentException('Bitte einen Sprintnamen angeben (max. 80 Zeichen).');
                }
                db()->prepare("INSERT INTO sprints (project_id, name, goal, start_date, end_date, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, 'planned', ?, ?)")
                    ->execute([$sprintProjectId, $name, mb_substr($goal, 0, 500), $start !== '' ? $start : null, $end !== '' ? $end : null, (int)$user['id'], date('Y-m-d H:i:s')]);
                flash('ok', 'Sprint „' . $name . '“ angelegt.');
            } else {
                $sprintId = (int)($_POST['id'] ?? 0);
                $st = db()->prepare('SELECT * FROM sprints WHERE id = ? AND project_id = ?');
                $st->execute([$sprintId, $sprintProjectId]);
                $sprint = $st->fetch();
                if (!$sprint) {
                    throw new InvalidArgumentException('Sprint nicht gefunden.');
                }
                if ($form === 'sprint.start') {
                    if ($sprint['status'] !== 'planned') {
                        throw new InvalidArgumentException('Nur geplante Sprints können gestartet werden.');
                    }
                    if (sprint_active($sprintProjectId)) {
                        throw new InvalidArgumentException('Es läuft bereits ein Sprint. Schließe ihn zuerst ab.');
                    }
                    $startDate = (string)($sprint['start_date'] ?: date('Y-m-d'));
                    db()->prepare("UPDATE sprints SET status = 'active', start_date = ?, started_at = ? WHERE id = ?")
                        ->execute([$startDate, date('Y-m-d H:i:s'), $sprintId]);
                    flash('ok', 'Sprint „' . $sprint['name'] . '“ läuft jetzt – das Board zeigt nur noch diesen Sprint.');
                } elseif ($form === 'sprint.complete') {
                    if ($sprint['status'] !== 'active') {
                        throw new InvalidArgumentException('Nur der aktive Sprint kann abgeschlossen werden.');
                    }
                    db()->prepare("UPDATE sprints SET status = 'done', completed_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $sprintId]);
                    $moved = db()->prepare('UPDATE tickets SET sprint_id = NULL WHERE sprint_id = ? AND project_id = ? AND bucket_id IN (SELECT id FROM buckets WHERE project_id = ? AND is_done = 0)');
                    $moved->execute([$sprintId, $sprintProjectId, $sprintProjectId]);
                    flash('ok', 'Sprint „' . $sprint['name'] . '“ abgeschlossen; ' . $moved->rowCount() . ' offene Aufgaben zurück im Backlog.');
                } elseif ($form === 'sprint.delete') {
                    if ($sprint['status'] === 'active') {
                        throw new InvalidArgumentException('Der aktive Sprint kann nicht gelöscht werden – erst abschließen.');
                    }
                    db()->prepare('DELETE FROM sprints WHERE id = ?')->execute([$sprintId]);
                    flash('ok', 'Sprint „' . $sprint['name'] . '“ gelöscht.');
                }
            }
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=backlog');
    }
    if ($form === 'ticket.sprint') {
        csrf_check();
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $targetSprintId = (int)($_POST['sprint_id'] ?? 0);
        $sprintProjectId = current_project_id();
        try {
            $st = db()->prepare('SELECT id FROM tickets WHERE id = ? AND project_id = ? AND archived_at IS NULL');
            $st->execute([$ticketId, $sprintProjectId]);
            if (!$st->fetch()) {
                throw new InvalidArgumentException('Aufgabe nicht gefunden.');
            }
            if ($targetSprintId > 0) {
                $st = db()->prepare('SELECT id, status FROM sprints WHERE id = ? AND project_id = ?');
                $st->execute([$targetSprintId, $sprintProjectId]);
                $targetSprint = $st->fetch();
                if (!$targetSprint) {
                    throw new InvalidArgumentException('Sprint nicht gefunden.');
                }
                if ($targetSprint['status'] === 'done') {
                    throw new InvalidArgumentException('In einen abgeschlossenen Sprint kann nichts mehr verschoben werden.');
                }
            }
            db()->prepare('UPDATE tickets SET sprint_id = ?, updated_at = ? WHERE id = ?')
                ->execute([$targetSprintId > 0 ? $targetSprintId : null, date('Y-m-d H:i:s'), $ticketId]);
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=backlog');
    }
    if ($form === 'project.member.join') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        if (!is_admin($user)) {
            flash('error', 'Mitglieder fügt der Projekt-Admin hinzu.');
            redirect('index.php?view=projects');
        }
        try {
            project_member_add($projectId, (int)$user['id']);
            $nameStmt = db()->prepare('SELECT name FROM projects WHERE id = ?');
            $nameStmt->execute([$projectId]);
            $projectName = (string)$nameStmt->fetchColumn();
            flash('ok', 'Du bist jetzt Mitglied von „' . $projectName . '“.');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=projects#project-' . $projectId);
    }
    if ($form === 'project.member.leave') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        project_member_remove($projectId, (int)$user['id']);
        flash('ok', 'Du hast das Projekt verlassen.');
        redirect('index.php?view=projects#project-' . $projectId);
    }
    if ($form === 'project.member.add') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        $memberId = (int)($_POST['user_id'] ?? 0);
        if (!is_project_admin($user, $projectId)) {
            flash('error', 'Nur Projekt-Admins können Mitglieder hinzufügen.');
            redirect('index.php?view=settings');
        }
        try {
            project_member_add($projectId, $memberId);
            flash('ok', 'Mitglied hinzugefügt.');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=settings#mitglieder');
    }
    if ($form === 'project.member.remove') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        $memberId = (int)($_POST['user_id'] ?? 0);
        if (!is_project_admin($user, $projectId)) {
            flash('error', 'Nur Projekt-Admins können Mitglieder entfernen.');
            redirect('index.php?view=settings');
        }
        project_member_remove($projectId, $memberId);
        flash('ok', 'Mitglied entfernt.');
        redirect('index.php?view=settings#mitglieder');
    }
    if ($form === 'project.member.role') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        $memberId = (int)($_POST['user_id'] ?? 0);
        $role = (string)($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
        if (!is_project_admin($user, $projectId)) {
            flash('error', 'Nur Projekt-Admins können Rollen ändern.');
            redirect('index.php?view=settings');
        }
        try {
            project_member_set_role($projectId, $memberId, $role);
            flash('ok', $role === 'admin' ? 'Ist jetzt Projekt-Admin.' : 'Ist jetzt Mitglied.');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=settings#mitglieder');
    }
    if ($form === 'project.delete') {
        csrf_check();
        $projectId = (int)($_POST['id'] ?? 0);
        if (!is_project_admin($user, $projectId)) {
            flash('error', 'Nur Projekt-Admins können das Projekt löschen.');
            redirect('index.php?view=projects');
        }
        $projectNameStmt = db()->prepare('SELECT name FROM projects WHERE id = ?');
        $projectNameStmt->execute([$projectId]);
        $projectName = (string)$projectNameStmt->fetchColumn();
        try {
            project_delete($projectId);
            if ((int)($_SESSION['project_id'] ?? 0) === $projectId) {
                $nextProject = (int)db()->query('SELECT id FROM projects ORDER BY position, id LIMIT 1')->fetchColumn();
                if ($nextProject > 0) {
                    $_SESSION['project_id'] = $nextProject;
                } else {
                    unset($_SESSION['project_id']);
                }
                unset($_SESSION['search_jql']);
            }
            flash('ok', 'Projekt „' . $projectName . '“ gelöscht.');
        } catch (InvalidArgumentException $e) {
            flash('error', $e->getMessage());
        }
        redirect('index.php?view=projects');
    }
}

if ($view === 'login' || $view === 'setup' || $view === 'register') {
    redirect('index.php');
}
if (!in_array($view, ['home', 'board', 'projects', 'calendar', 'poker', 'users', 'profile', 'tags', 'relations', 'notifications', 'search', 'searches', 'settings', '2fa_recovery', 'archive', 'reports', 'wiki', 'backlog'], true)) {
    $view = 'board';
}
if ($view === 'users' && !is_admin($user)) {
    redirect('index.php');
}

$buckets = get_buckets();
$ticketsByBucket = [];
$checklistByTicket = [];
$labelsByTicket = [];
$activeLabel = null;
$q = '';
$mine = false;
$year = (int)date('Y');
$month = (int)date('n');
$byDate = [];
$overdue = [];
$weekTickets = [];
$users = [];
$activeAdmins = 0;
$pokerTickets = [];
$tags = [];
$unlabeledCount = 0;
$relationNodes = [];
$relationEdges = [];
$calendarEvents = [];
$calendarUsers = [];
$notifications = [];
$unreadNotificationIds = [];
$homeProjects = [];
$homeMine = [];
$homeWatched = [];
$homeCalByDate = [];
$homeCalEvents = [];
$homeCalUsers = [];
$homeCalYear = (int)date('Y');
$homeCalMonth = (int)date('n');
$homeStats = ['mine_open' => 0, 'overdue' => 0, 'soon' => 0, 'projects' => 0];

if ($view === 'home') {
    $uid = (int)$user['id'];
    $st = db()->prepare('SELECT p.id, p.name, p.short_code, p.color,
            COUNT(t.id) AS total,
            COALESCE(SUM(CASE WHEN t.id IS NOT NULL AND b.is_done = 0 THEN 1 ELSE 0 END), 0) AS open_count,
            COALESCE(SUM(CASE WHEN t.id IS NOT NULL AND b.is_done = 1 THEN 1 ELSE 0 END), 0) AS done_count,
            COALESCE(SUM(CASE WHEN t.id IS NOT NULL AND b.is_done = 0 AND t.assignee_id = ? THEN 1 ELSE 0 END), 0) AS mine_open,
            EXISTS (SELECT 1 FROM project_members pm WHERE pm.project_id = p.id AND pm.user_id = ?) AS is_member
        FROM projects p
        LEFT JOIN tickets t ON t.project_id = p.id AND t.archived_at IS NULL
        LEFT JOIN buckets b ON b.id = t.bucket_id
        WHERE ? = 1 OR EXISTS (SELECT 1 FROM project_members pv WHERE pv.project_id = p.id AND pv.user_id = ?)
        GROUP BY p.id
        ORDER BY is_member DESC, p.position, p.id');
    $st->execute([$uid, $uid, is_admin($user) ? 1 : 0, $uid]);
    $homeProjects = $st->fetchAll();
    $homeStats['projects'] = count($homeProjects);

    $calInput = trim((string)($_GET['cal'] ?? ''));
    $calFirst = new DateTimeImmutable('first day of this month');
    if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $calInput, $calMatch)) {
        $calFirst = new DateTimeImmutable($calMatch[1] . '-' . $calMatch[2] . '-01');
    }
    $homeCalYear = (int)$calFirst->format('Y');
    $homeCalMonth = (int)$calFirst->format('n');
    $calOffset = (int)$calFirst->format('N') - 1;
    $calRows = max(5, (int)ceil(($calOffset + (int)$calFirst->format('t')) / 7));
    $homeCalStart = $calFirst->modify('-' . $calOffset . ' days');
    $homeCalEnd = $homeCalStart->modify('+' . ($calRows * 7 - 1) . ' days');

    $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.start_date, t.due_date, t.assignee_id, t.is_epic,
            p.short_code, p.name AS project_name, p.color AS project_color,
            b.name AS bucket_name, b.color AS bucket_color,
            u.display_name AS assignee_name, u.color AS assignee_color
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        JOIN projects p ON p.id = t.project_id
        JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = ?
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE b.is_done = 0 AND t.archived_at IS NULL
          AND (t.start_date IS NOT NULL AND t.start_date <> \'\' OR t.due_date IS NOT NULL AND t.due_date <> \'\')
          AND COALESCE(NULLIF(t.start_date, \'\'), t.due_date) <= ?
          AND COALESCE(NULLIF(t.due_date, \'\'), t.start_date) >= ?
        ORDER BY COALESCE(NULLIF(t.start_date, \'\'), t.due_date), p.position, t.ticket_number');
    $st->execute([$uid, $homeCalEnd->format('Y-m-d'), $homeCalStart->format('Y-m-d')]);
    foreach ($st->fetchAll() as $calRow) {
        $calKey = ticket_key((int)$calRow['id'], (int)$calRow['project_id']);
        $homeCalEvents[] = [
            'id' => (int)$calRow['id'],
            'project_id' => (int)$calRow['project_id'],
            'title' => $calRow['title'],
            'label' => $calRow['title'],
            'start_date' => $calRow['start_date'],
            'due_date' => $calRow['due_date'],
            'color' => $calRow['project_color'],
            'assignee_id' => $calRow['assignee_id'] !== null ? (int)$calRow['assignee_id'] : null,
            'assignee_name' => $calRow['assignee_name'],
            'assignee_color' => $calRow['assignee_color'],
            'is_done' => 0,
            'url' => ticket_url((int)$calRow['id'], (int)$calRow['project_id']),
            'detail' => $calKey . ' · ' . $calRow['project_name'] . ' · ' . $calRow['bucket_name'] . ': ' . $calRow['title'],
        ];
    }
    $homeCalUsers = get_users(true);

    $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.due_date, t.is_epic,
            b.name AS bucket_name, b.color AS bucket_color, b.is_done,
            p.name AS project_name, p.short_code, p.color AS project_color,
            (t.assignee_id = ?) AS is_assigned
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        JOIN projects p ON p.id = t.project_id
        WHERE t.archived_at IS NULL AND (t.assignee_id = ?
           OR EXISTS (SELECT 1 FROM ticket_watchers w WHERE w.ticket_id = t.id AND w.user_id = ?))
        ORDER BY b.is_done ASC,
            CASE WHEN t.due_date IS NULL OR t.due_date = \'\' THEN 1 ELSE 0 END,
            t.due_date ASC, t.id DESC
        LIMIT 80');
    $st->execute([$uid, $uid, $uid]);
    $homeRows = $st->fetchAll();
    foreach ($homeRows as $row) {
        if ((int)$row['is_assigned'] === 1) {
            $homeMine[] = $row;
        } else {
            $homeWatched[] = $row;
        }
    }

    $today = date('Y-m-d');
    $soonLimit = date('Y-m-d', strtotime('+7 days'));
    foreach ($homeMine as $row) {
        if ((int)$row['is_done'] === 1) {
            continue;
        }
        $homeStats['mine_open']++;
        $due = (string)($row['due_date'] ?? '');
        if ($due !== '') {
            if ($due < $today) {
                $homeStats['overdue']++;
            } elseif ($due <= $soonLimit) {
                $homeStats['soon']++;
            }
        }
    }
}

if ($view === 'board') {
    $curBoardProject = current_project();
    $boardScrumOn = !empty($curBoardProject['scrum_enabled']);
    $boardSprint = $boardScrumOn ? sprint_active(current_project_id()) : null;
    $q = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($q) > 100) {
        $q = mb_substr($q, 0, 100);
    }
    $mineParam = ($_GET['mine'] ?? '') === '1';
    $boardFilters = board_filters_all();
    $boardFilterMap = [];
    foreach ($boardFilters as $boardFilter) {
        $boardFilterMap[(int)$boardFilter['id']] = $boardFilter;
    }
    $activeFilterIds = [];
    $filterErrors = [];
    if (isset($_GET['f'])) {
        foreach (explode(',', (string)$_GET['f']) as $rawFilterId) {
            $filterId = (int)$rawFilterId;
            if ($filterId > 0 && isset($boardFilterMap[$filterId])) {
                $activeFilterIds[$filterId] = $filterId;
            }
        }
    } elseif ($mineParam) {
        foreach ($boardFilters as $boardFilter) {
            if ($boardFilter['name'] === 'Meine Aufgaben') {
                $activeFilterIds[(int)$boardFilter['id']] = (int)$boardFilter['id'];
                break;
            }
        }
    }
    $activeFilterIds = array_values($activeFilterIds);
    $mine = $mineParam && !$activeFilterIds;

    // Personenfilter: who=3,5 – die 0 steht für „nicht zugewiesen“
    $whoFilter = [];
    foreach (explode(',', is_string($_GET['who'] ?? null) ? $_GET['who'] : '') as $rawWho) {
        if (ctype_digit($rawWho) && count($whoFilter) < 50) {
            $whoFilter[(int)$rawWho] = (int)$rawWho;
        }
    }
    $whoFilter = array_values($whoFilter);

    // Wer hat Karten auf dem Board, und wie voll sind die Spalten ohne Filter?
    $st = db()->prepare('SELECT t.assignee_id, t.bucket_id, t.is_epic, COUNT(*) AS cards FROM tickets t
        WHERE t.project_id = ? AND t.archived_at IS NULL' . ($boardSprint ? ' AND t.sprint_id = ?' : '') . '
        GROUP BY t.assignee_id, t.bucket_id, t.is_epic');
    $st->execute($boardSprint ? [current_project_id(), (int)$boardSprint['id']] : [current_project_id()]);
    $cardsByPerson = [];
    $boardTaskTotals = [];
    foreach ($st->fetchAll() as $row) {
        $personId = (int)($row['assignee_id'] ?? 0);
        $cardsByPerson[$personId] = ($cardsByPerson[$personId] ?? 0) + (int)$row['cards'];
        if ((int)$row['is_epic'] !== 1) {
            $boardTaskTotals[(int)$row['bucket_id']] = ($boardTaskTotals[(int)$row['bucket_id']] ?? 0) + (int)$row['cards'];
        }
    }
    $boardPeople = board_people($cardsByPerson, (int)$user['id']);

    $labelFilter = (int)($_GET['label'] ?? 0);
    if ($labelFilter > 0) {
        $st = db()->prepare('SELECT * FROM labels WHERE id = ? AND project_id = ?');
        $st->execute([$labelFilter, current_project_id()]);
        $activeLabel = $st->fetch() ?: null;
        if (!$activeLabel) {
            $labelFilter = 0;
        }
    }

    $sql = 'SELECT t.*, u.display_name AS assignee_name, u.color AS assignee_color,
            ep.title AS epic_title,
            (SELECT COUNT(*) FROM checklist_items ci WHERE ci.ticket_id = t.id) AS cl_total,
            (SELECT COUNT(*) FROM checklist_items ci WHERE ci.ticket_id = t.id AND ci.done = 1) AS cl_done,
            (SELECT COUNT(*) FROM comments co WHERE co.ticket_id = t.id AND co.deleted_at IS NULL) AS comment_count,
            (SELECT COUNT(*) FROM sketches sk WHERE sk.ticket_id = t.id) AS sketch_count,
            (SELECT sk.id FROM sketches sk WHERE sk.ticket_id = t.id AND sk.png IS NOT NULL ORDER BY sk.updated_at DESC, sk.id DESC LIMIT 1) AS sketch_id,
            (SELECT sk.png FROM sketches sk WHERE sk.ticket_id = t.id AND sk.png IS NOT NULL ORDER BY sk.updated_at DESC, sk.id DESC LIMIT 1) AS sketch_png,
            (SELECT COUNT(*) FROM tickets c WHERE c.epic_id = t.id AND c.archived_at IS NULL) AS child_count,
            (SELECT COUNT(*) FROM tickets c JOIN buckets cb ON cb.id = c.bucket_id WHERE c.epic_id = t.id AND c.archived_at IS NULL AND cb.is_done = 1) AS child_done,
            (SELECT COUNT(*) FROM ticket_dependencies d JOIN tickets dt ON dt.id = d.depends_on_id JOIN buckets db ON db.id = dt.bucket_id WHERE d.ticket_id = t.id AND dt.project_id = t.project_id AND db.is_done = 0) AS blockers_open,
            (SELECT COUNT(*) FROM ticket_dependencies d WHERE d.ticket_id = t.id AND EXISTS (SELECT 1 FROM tickets dt WHERE dt.id = d.depends_on_id AND dt.project_id = t.project_id)) AS dep_out,
            (SELECT COUNT(*) FROM ticket_dependencies d WHERE d.depends_on_id = t.id AND EXISTS (SELECT 1 FROM tickets st WHERE st.id = d.ticket_id AND st.project_id = t.project_id)) AS dep_in,
            rt.rating_count, rt.abstain_count, rt.avg_impact, rt.avg_value, rt.avg_criticality, rt.avg_risk
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        LEFT JOIN tickets ep ON ep.id = t.epic_id
        LEFT JOIN (
            SELECT ticket_id,
                   SUM(CASE WHEN abstained = 0 THEN 1 ELSE 0 END) AS rating_count,
                   SUM(CASE WHEN abstained = 1 THEN 1 ELSE 0 END) AS abstain_count,
                   AVG(CASE WHEN abstained = 0 THEN impact END) AS avg_impact,
                   AVG(CASE WHEN abstained = 0 THEN value END) AS avg_value,
                   AVG(CASE WHEN abstained = 0 THEN criticality END) AS avg_criticality,
                   AVG(CASE WHEN abstained = 0 THEN risk END) AS avg_risk
            FROM ticket_ratings GROUP BY ticket_id
        ) rt ON rt.ticket_id = t.id';
    $where = [];
    $params = [];
    $where[] = 't.project_id = ?';
    $params[] = current_project_id();
    $where[] = 't.archived_at IS NULL';
    if ($boardSprint) {
        $where[] = 't.sprint_id = ?';
        $params[] = (int)$boardSprint['id'];
    }
    if ($q !== '') {
        $ftsQuery = fts_query($q);
        $where[] = '(t.title LIKE ? OR t.description LIKE ? OR t.summary LIKE ?'
            . ($ftsQuery !== null ? ' OR t.id IN (SELECT rowid FROM tickets_fts WHERE tickets_fts MATCH ?)' : '') . ')';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
        if ($ftsQuery !== null) {
            $params[] = $ftsQuery;
        }
    }
    if ($mine) {
        $where[] = 't.assignee_id = ?';
        $params[] = (int)$user['id'];
    }
    if ($whoFilter) {
        $whoIds = array_values(array_filter($whoFilter));
        $whoParts = $whoIds ? ['t.assignee_id IN (' . implode(',', array_fill(0, count($whoIds), '?')) . ')'] : [];
        if (in_array(0, $whoFilter, true)) {
            $whoParts[] = 't.assignee_id IS NULL';
        }
        $where[] = '(' . implode(' OR ', $whoParts) . ')';
        array_push($params, ...$whoIds);
    }
    if ($labelFilter > 0) {
        $where[] = 'EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id AND tl.label_id = ?)';
        $params[] = $labelFilter;
    }
    if ($activeFilterIds) {
        $filterContext = board_filter_context((int)$user['id']);
        foreach ($activeFilterIds as $filterId) {
            $filter = $boardFilterMap[$filterId] ?? null;
            if (!$filter) {
                continue;
            }
            try {
                $parsedFilter = jql_parse((string)$filter['jql'], $filterContext);
                $where[] = '(' . $parsedFilter['where'] . ')';
                foreach ($parsedFilter['params'] as $filterParam) {
                    $params[] = $filterParam;
                }
            } catch (InvalidArgumentException $e) {
                $filterErrors[] = 'Filter „' . $filter['name'] . '“: ' . $e->getMessage();
            }
        }
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY t.position, t.id';
    $st = db()->prepare($sql);
    $st->execute($params);
    foreach ($st->fetchAll() as $row) {
        $ticketsByBucket[(int)$row['bucket_id']][] = $row;
    }

    if ($ticketsByBucket) {
        $ticketIds = [];
        foreach ($ticketsByBucket as $list) {
            foreach ($list as $row) {
                $ticketIds[] = (int)$row['id'];
            }
        }
        $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
        $cst = db()->prepare('SELECT id, ticket_id, text, done FROM checklist_items WHERE ticket_id IN (' . $placeholders . ') ORDER BY position, id');
        $cst->execute($ticketIds);
        foreach ($cst->fetchAll() as $item) {
            $checklistByTicket[(int)$item['ticket_id']][] = $item;
        }

        $lst = db()->prepare('SELECT tl.ticket_id, l.id, l.name, l.color FROM ticket_labels tl JOIN labels l ON l.id = tl.label_id WHERE tl.ticket_id IN (' . $placeholders . ') ORDER BY l.name COLLATE DE');
        $lst->execute($ticketIds);
        foreach ($lst->fetchAll() as $labelRow) {
            $labelsByTicket[(int)$labelRow['ticket_id']][] = $labelRow;
        }
    }
}

if ($view === 'tags') {
    $tags = labels_all();
    $st = db()->prepare('SELECT COUNT(*) FROM tickets t WHERE t.project_id = ? AND t.archived_at IS NULL AND NOT EXISTS (SELECT 1 FROM ticket_labels tl WHERE tl.ticket_id = t.id)');
    $st->execute([current_project_id()]);
    $unlabeledCount = (int)$st->fetchColumn();
}

if ($view === 'relations') {
    $projectId = current_project_id();
    $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.is_epic, t.epic_id, t.bucket_id,
            b.name AS bucket_name, b.color AS bucket_color, b.is_done,
            u.display_name AS assignee_name
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE t.project_id = ? AND t.archived_at IS NULL
        ORDER BY t.id');
    $st->execute([$projectId]);
    $relationRows = $st->fetchAll();
    $nodeLabels = [];
    $lst = db()->prepare('SELECT tl.ticket_id, l.name, l.color FROM ticket_labels tl
        JOIN labels l ON l.id = tl.label_id
        JOIN tickets t ON t.id = tl.ticket_id
        WHERE t.project_id = ?
        ORDER BY l.name COLLATE DE');
    $lst->execute([$projectId]);
    foreach ($lst->fetchAll() as $labelRow) {
        $nodeLabels[(int)$labelRow['ticket_id']][] = ['name' => $labelRow['name'], 'color' => $labelRow['color']];
    }
    foreach ($relationRows as $row) {
        $relationNodes[] = [
            'id' => (int)$row['id'],
            'key' => ticket_key((int)$row['id'], (int)$row['project_id']),
            'title' => $row['title'],
            'is_epic' => (int)$row['is_epic'],
            'epic_id' => $row['epic_id'] !== null ? (int)$row['epic_id'] : null,
            'bucket_id' => (int)$row['bucket_id'],
            'bucket_name' => $row['bucket_name'],
            'bucket_color' => $row['bucket_color'],
            'is_done' => (int)$row['is_done'],
            'assignee' => $row['assignee_name'],
            'labels' => $nodeLabels[(int)$row['id']] ?? [],
        ];
    }
    $relationEdges = [];
    $st = db()->prepare('SELECT d.id, d.ticket_id, d.depends_on_id FROM ticket_dependencies d
        JOIN tickets t ON t.id = d.ticket_id
        JOIN tickets dt ON dt.id = d.depends_on_id
        WHERE t.project_id = ? AND t.archived_at IS NULL AND dt.archived_at IS NULL
        ORDER BY d.id');
    $st->execute([$projectId]);
    foreach ($st->fetchAll() as $row) {
        $relationEdges[] = [
            'id' => 'd' . (int)$row['id'],
            'from' => (int)$row['depends_on_id'],
            'to' => (int)$row['ticket_id'],
            'type' => 'dependency',
        ];
    }
    $st = db()->prepare('SELECT id, epic_id FROM tickets WHERE epic_id IS NOT NULL AND project_id = ? AND archived_at IS NULL ORDER BY id');
    $st->execute([$projectId]);
    foreach ($st->fetchAll() as $row) {
        $relationEdges[] = [
            'id' => 'e' . (int)$row['id'],
            'from' => (int)$row['epic_id'],
            'to' => (int)$row['id'],
            'type' => 'epic',
        ];
    }
}

if ($view === 'calendar') {
    $year = (int)($_GET['y'] ?? date('Y'));
    $month = (int)($_GET['m'] ?? date('n'));
    if ($month < 1 || $month > 12) {
        $month = (int)date('n');
    }
    if ($year < 2000 || $year > 2100) {
        $year = (int)date('Y');
    }

    $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
    $monthStart = $first->format('Y-m-d');
    $monthEnd = $first->format('Y-m-t');
    $today = date('Y-m-d');
    $weekEnd = date('Y-m-d', strtotime('+6 days'));

    $gridOffset = (int)$first->format('N') - 1;
    $gridStart = $first->modify('-' . $gridOffset . ' days')->format('Y-m-d');
    $lastDay = new DateTimeImmutable($monthEnd);
    $gridEnd = $lastDay->modify('+' . (7 - (int)$lastDay->format('N')) . ' days')->format('Y-m-d');

    $baseSql = 'SELECT t.id, t.project_id, t.title, t.start_date, t.due_date, t.assignee_id, t.is_epic,
            b.color AS bucket_color, b.name AS bucket_name, b.is_done,
            u.display_name AS assignee_name, u.color AS assignee_color
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE t.project_id = ? AND t.archived_at IS NULL
          AND (t.start_date IS NOT NULL AND t.start_date <> \'\' OR t.due_date IS NOT NULL AND t.due_date <> \'\')
          AND COALESCE(NULLIF(t.start_date, \'\'), t.due_date) <= ?
          AND COALESCE(NULLIF(t.due_date, \'\'), t.start_date) >= ?
        ORDER BY COALESCE(NULLIF(t.start_date, \'\'), t.due_date), t.id';

    $st = db()->prepare($baseSql);
    $st->execute([current_project_id(), $gridEnd, $gridStart]);
    foreach ($st->fetchAll() as $row) {
        $calendarEvents[] = [
            'id' => (int)$row['id'],
            'project_id' => (int)$row['project_id'],
            'title' => $row['title'],
            'label' => $row['title'],
            'start_date' => $row['start_date'],
            'due_date' => $row['due_date'],
            'color' => $row['bucket_color'],
            'assignee_id' => $row['assignee_id'] !== null ? (int)$row['assignee_id'] : null,
            'assignee_name' => $row['assignee_name'],
            'assignee_color' => $row['assignee_color'],
            'is_done' => (int)$row['is_done'],
            'url' => ticket_url((int)$row['id'], (int)$row['project_id']),
            'detail' => ticket_key((int)$row['id'], (int)$row['project_id']) . ' · ' . $row['bucket_name'] . ': ' . $row['title'],
        ];
    }
    $calendarUsers = array_values(array_filter(project_users(current_project_id()), function ($u) { return (int)$u['is_active'] === 1; }));

    $dueSql = 'SELECT t.id, t.project_id, t.title, t.due_date, t.assignee_id, b.color AS bucket_color, b.name AS bucket_name
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        WHERE t.project_id = ? AND t.archived_at IS NULL AND t.due_date IS NOT NULL AND t.due_date <> \'\' AND t.due_date >= ? AND t.due_date <= ?
        ORDER BY t.due_date, t.id';

    $st = db()->prepare($dueSql);
    $st->execute([current_project_id(), '0000-00-00', date('Y-m-d', strtotime('-1 day'))]);
    $overdue = $st->fetchAll();

    $st = db()->prepare($dueSql);
    $st->execute([current_project_id(), $today, $weekEnd]);
    $weekTickets = $st->fetchAll();
}

if ($view === 'users') {
    $users = get_users();
    foreach ($users as $u) {
        if ((int)$u['is_admin'] === 1 && (int)$u['is_active'] === 1) {
            $activeAdmins++;
        }
    }
}

if ($view === 'poker') {
    $pokerProjectId = current_project_id();
    $st = db()->prepare('SELECT t.id, t.title, t.bucket_id, b.name AS bucket_name, b.color AS bucket_color,
            rt.rating_count, rt.abstain_count, rt.avg_impact, rt.avg_value, rt.avg_criticality, rt.avg_risk
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN (
            SELECT tr.ticket_id,
                   SUM(CASE WHEN tr.abstained = 0 THEN 1 ELSE 0 END) AS rating_count,
                   SUM(CASE WHEN tr.abstained = 1 THEN 1 ELSE 0 END) AS abstain_count,
                   AVG(CASE WHEN tr.abstained = 0 THEN tr.impact END) AS avg_impact,
                   AVG(CASE WHEN tr.abstained = 0 THEN tr.value END) AS avg_value,
                   AVG(CASE WHEN tr.abstained = 0 THEN tr.criticality END) AS avg_criticality,
                   AVG(CASE WHEN tr.abstained = 0 THEN tr.risk END) AS avg_risk
            FROM ticket_ratings tr
            JOIN project_members pm ON pm.project_id = ? AND pm.user_id = tr.user_id
            JOIN users ru ON ru.id = tr.user_id AND ru.is_active = 1
            GROUP BY tr.ticket_id
        ) rt ON rt.ticket_id = t.id
        WHERE t.project_id = ? AND t.archived_at IS NULL AND b.is_done = 0');
    $st->execute([$pokerProjectId, $pokerProjectId]);
    $pokerTickets = $st->fetchAll();

    $myRatings = [];
    $st = db()->prepare('SELECT ticket_id, value, impact, criticality, risk, abstained FROM ticket_ratings WHERE user_id = ?');
    $st->execute([(int)$user['id']]);
    foreach ($st->fetchAll() as $row) {
        $myRatings[(int)$row['ticket_id']] = [
            'value' => (int)$row['value'],
            'impact' => (int)$row['impact'],
            'criticality' => (int)$row['criticality'],
            'risk' => (int)$row['risk'],
            'abstained' => (int)$row['abstained'],
        ];
    }

    foreach ($pokerTickets as &$pokerTicket) {
        $pokerTicket['score'] = rating_score($pokerTicket['avg_impact'], $pokerTicket['avg_value'], $pokerTicket['avg_criticality'], $pokerTicket['avg_risk']);
        $pokerTicket['my_rating'] = $myRatings[(int)$pokerTicket['id']] ?? null;
    }
    unset($pokerTicket);

    usort($pokerTickets, function (array $a, array $b): int {
        $scoreA = $a['score'];
        $scoreB = $b['score'];
        if ($scoreA === null && $scoreB === null) {
            return strcmp($a['title'], $b['title']);
        }
        if ($scoreA === null) {
            return 1;
        }
        if ($scoreB === null) {
            return -1;
        }
        if ($scoreA === $scoreB) {
            return strcmp($a['title'], $b['title']);
        }
        return $scoreB <=> $scoreA;
    });
}

$report = null;
if ($view === 'reports') {
    $reportProjectId = current_project_id();
    $today = new DateTimeImmutable('today');
    // Erledigt-Spalten des Projekts
    $doneNames = [];
    $doneIds = [];
    foreach (get_buckets() as $reportBucket) {
        if ((int)$reportBucket['is_done'] === 1) {
            $doneNames[] = (string)$reportBucket['name'];
            $doneIds[(int)$reportBucket['id']] = true;
        }
    }
    // Zeitpunkt „erledigt“: letzter Wechsel in eine Erledigt-Spalte (sonst letzte Änderung)
    $doneAt = [];
    $doneEvents = [];
    if ($doneNames) {
        $ph = implode(',', array_fill(0, count($doneNames), '?'));
        $st = db()->prepare('SELECT e.ticket_id, e.created_at FROM ticket_events e
            JOIN tickets t ON t.id = e.ticket_id
            WHERE t.project_id = ? AND t.is_epic = 0 AND e.kind = \'update\' AND e.field = \'bucket\' AND e.new_value IN (' . $ph . ')
            ORDER BY e.id');
        $st->execute(array_merge([$reportProjectId], $doneNames));
        foreach ($st->fetchAll() as $ev) {
            $doneEvents[] = $ev;
            $doneAt[(int)$ev['ticket_id']] = (string)$ev['created_at'];
        }
    }
    $st = db()->prepare('SELECT t.id, t.title, t.bucket_id, t.assignee_id, t.due_date, t.created_at, t.updated_at, t.archived_at
        FROM tickets t WHERE t.project_id = ? AND t.is_epic = 0');
    $st->execute([$reportProjectId]);
    $reportTickets = $st->fetchAll();

    // Wochen (Montag als Wochenanfang), letzte 12
    $weekStart = $today->modify('monday this week');
    $weeks = [];
    for ($i = 11; $i >= 0; $i--) {
        $ws = $weekStart->modify('-' . $i . ' weeks');
        $weeks[$ws->format('Y-m-d')] = ['label' => 'KW ' . (int)$ws->format('W'), 'from' => $ws->format('d.m.'), 'created' => 0, 'done' => 0];
    }
    $firstWeek = array_key_first($weeks);
    $weekOf = function (string $datetime) use ($firstWeek): ?string {
        $d = new DateTimeImmutable(substr($datetime, 0, 10));
        $key = $d->modify('monday this week')->format('Y-m-d');
        return $key >= $firstWeek ? $key : null;
    };
    foreach ($reportTickets as $rt) {
        $k = $weekOf((string)$rt['created_at']);
        if ($k !== null && isset($weeks[$k])) {
            $weeks[$k]['created']++;
        }
    }
    $countedDone = [];
    foreach ($doneEvents as $ev) {
        $k = $weekOf((string)$ev['created_at']);
        $tag = $ev['ticket_id'] . '@' . $k;
        if ($k !== null && isset($weeks[$k]) && !isset($countedDone[$tag])) {
            $weeks[$k]['done']++;
            $countedDone[$tag] = true;
        }
    }

    // Durchlaufzeit (angelegt → erledigt) der erledigten Aufgaben
    $leadDays = [];
    $openCount = 0;
    $overdueCount = 0;
    $done30 = 0;
    $limit30 = $today->modify('-30 days')->format('Y-m-d');
    $people = [];
    foreach (project_users($reportProjectId) as $pu) {
        $people[(int)$pu['id']] = ['name' => (string)$pu['display_name'], 'color' => (string)$pu['color'], 'open' => 0, 'overdue' => 0, 'done30' => 0];
    }
    $people[0] = ['name' => 'Niemand', 'color' => '#8a8886', 'open' => 0, 'overdue' => 0, 'done30' => 0];
    foreach ($reportTickets as $rt) {
        $isDone = isset($doneIds[(int)$rt['bucket_id']]);
        $who = (int)($rt['assignee_id'] ?? 0);
        if (!isset($people[$who])) {
            $who = 0;
        }
        if ($isDone) {
            $finished = $doneAt[(int)$rt['id']] ?? (string)$rt['updated_at'];
            $days = max(0, (int)floor((strtotime($finished) - strtotime((string)$rt['created_at'])) / 86400));
            $leadDays[] = $days;
            if (substr($finished, 0, 10) >= $limit30) {
                $done30++;
                $people[$who]['done30']++;
            }
        } elseif ($rt['archived_at'] === null) {
            $openCount++;
            $people[$who]['open']++;
            if (!empty($rt['due_date']) && $rt['due_date'] < $today->format('Y-m-d')) {
                $overdueCount++;
                $people[$who]['overdue']++;
            }
        }
    }
    sort($leadDays);
    $median = null;
    if ($leadDays) {
        $mid = intdiv(count($leadDays), 2);
        $median = count($leadDays) % 2 ? $leadDays[$mid] : ($leadDays[$mid - 1] + $leadDays[$mid]) / 2;
    }
    $leadBins = ['0–1 Tag' => 0, '2–3 Tage' => 0, '4–7 Tage' => 0, '8–14 Tage' => 0, '15–30 Tage' => 0, 'über 30 Tage' => 0];
    foreach ($leadDays as $d) {
        $key = $d <= 1 ? '0–1 Tag' : ($d <= 3 ? '2–3 Tage' : ($d <= 7 ? '4–7 Tage' : ($d <= 14 ? '8–14 Tage' : ($d <= 30 ? '15–30 Tage' : 'über 30 Tage'))));
        $leadBins[$key]++;
    }
    $people = array_filter($people, function ($p) { return $p['open'] + $p['overdue'] + $p['done30'] > 0; });
    uasort($people, function ($a, $b) { return $b['open'] <=> $a['open'] ?: strcmp($a['name'], $b['name']); });
    $report = [
        'weeks' => array_values($weeks),
        'lead_bins' => $leadBins,
        'lead_count' => count($leadDays),
        'median' => $median,
        'open' => $openCount,
        'overdue' => $overdueCount,
        'done30' => $done30,
        'people' => array_values($people),
        'has_done_bucket' => (bool)$doneNames,
    ];
}

$archiveRows = [];
if ($view === 'archive') {
    $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.is_epic, t.issue_type, t.archived_at, t.created_by,
            b.name AS bucket_name, b.color AS bucket_color,
            u.display_name AS archived_by_name
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.archived_by
        WHERE t.project_id = ? AND t.archived_at IS NOT NULL
        ORDER BY t.archived_at DESC, t.id DESC');
    $st->execute([current_project_id()]);
    $archiveRows = $st->fetchAll();
}

if ($view === 'notifications') {
    $st = db()->prepare('SELECT n.*, t.title AS ticket_title, t.is_epic, t.project_id, p.short_code AS project_code,
            u.display_name AS actor_name, u.color AS actor_color
        FROM notifications n
        LEFT JOIN tickets t ON t.id = n.ticket_id
        LEFT JOIN projects p ON p.id = t.project_id
        LEFT JOIN users u ON u.id = n.actor_id
        WHERE n.user_id = ?
        ORDER BY n.id DESC LIMIT 120');
    $st->execute([(int)$user['id']]);
    foreach ($st->fetchAll() as $row) {
        $isUnread = (int)$row['is_read'] === 0;
        if ($isUnread) {
            $unreadNotificationIds[(int)$row['id']] = true;
        }
        $notifications[] = [
            'id' => (int)$row['id'],
            'ticket_id' => $row['ticket_id'] !== null ? (int)$row['ticket_id'] : null,
            'ticket_title' => $row['ticket_title'],
            'is_epic' => (int)($row['is_epic'] ?? 0),
            'project_id' => $row['project_id'] !== null ? (int)$row['project_id'] : null,
            'project_code' => $row['project_code'],
            'text' => $row['text'],
            'kind' => $row['kind'],
            'actor_name' => $row['actor_name'],
            'actor_color' => $row['actor_color'],
            'created_at' => $row['created_at'],
            'ago' => time_ago($row['created_at']),
            'unread' => $isUnread,
        ];
    }
    $st = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $st->execute([(int)$user['id']]);
}

$searchMode = 'standard';
$searchFilters = [
    'q' => '',
    'assignee' => '',
    'bucket' => '',
    'priority' => '',
    'label' => '',
    'epic' => '',
    'due' => '',
    'type' => '',
    'sort' => 'board',
    'dir' => '',
];
$jql = '';
$jqlError = '';
$saveJql = '';
$searchResults = [];
$searchTotal = 0;
$searchPage = 1;
$searchPages = 1;
$searchPerPage = 50;
$searchLabelsByTicket = [];
$searchUsers = [];
$searchBuckets = [];
$searchLabels = [];
$searchEpics = [];

if ($view === 'search') {
    $savedSearchId = (int)($_GET['saved'] ?? 0);
    if ($savedSearchId > 0) {
        $st = db()->prepare('SELECT jql FROM saved_searches WHERE id = ? AND project_id = ?');
        $st->execute([$savedSearchId, current_project_id()]);
        $savedJql = $st->fetchColumn();
        if ($savedJql !== false) {
            $_SESSION['search_jql'] = (string)$savedJql;
            redirect('index.php?view=search&mode=advanced');
        }
    }

    $searchMode = (string)($_GET['mode'] ?? 'standard') === 'advanced' ? 'advanced' : 'standard';
    $searchUsers = project_users(current_project_id());
    $searchBuckets = get_buckets();
    $searchLabels = labels_all();
    $searchEpics = [];
    $st = db()->prepare('SELECT id, title FROM tickets WHERE is_epic = 1 AND project_id = ? AND archived_at IS NULL ORDER BY title COLLATE DE');
    $st->execute([current_project_id()]);
    $searchEpics = $st->fetchAll();
    $searchContext = [
        'users' => $searchUsers,
        'buckets' => $searchBuckets,
        'labels' => $searchLabels,
        'epics' => $searchEpics,
        'current_user_id' => (int)$user['id'],
    ];

    if ($searchMode === 'advanced') {
        $jql = trim((string)($_SESSION['search_jql'] ?? ''));
        if (isset($_GET['jql'])) {
            $jql = trim((string)$_GET['jql']);
            $_SESSION['search_jql'] = $jql;
        }
        if (mb_strlen($jql) > 2000) {
            $jql = mb_substr($jql, 0, 2000);
        }
        try {
            $searchBuilt = jql_parse($jql, $searchContext);
        } catch (InvalidArgumentException $e) {
            $jqlError = $e->getMessage();
            $searchBuilt = ['where' => '1=0', 'params' => [], 'order' => search_order('board')];
        }
    } else {
        $searchFilters['q'] = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($searchFilters['q']) > 200) {
            $searchFilters['q'] = mb_substr($searchFilters['q'], 0, 200);
        }

        $rawAssignee = (string)($_GET['assignee'] ?? '');
        if ($rawAssignee === 'none') {
            $searchFilters['assignee'] = 'none';
        } elseif (ctype_digit($rawAssignee) && (int)$rawAssignee > 0) {
            foreach ($searchUsers as $searchUser) {
                if ((int)$searchUser['id'] === (int)$rawAssignee) {
                    $searchFilters['assignee'] = (string)(int)$rawAssignee;
                    break;
                }
            }
        }

        $rawBucket = (string)($_GET['bucket'] ?? '');
        if (ctype_digit($rawBucket) && (int)$rawBucket > 0) {
            foreach ($searchBuckets as $searchBucket) {
                if ((int)$searchBucket['id'] === (int)$rawBucket) {
                    $searchFilters['bucket'] = (string)(int)$rawBucket;
                    break;
                }
            }
        }

        $rawPriority = (string)($_GET['priority'] ?? '');
        if ($rawPriority !== '' && array_key_exists($rawPriority, priorities())) {
            $searchFilters['priority'] = $rawPriority;
        }

        $rawLabel = (string)($_GET['label'] ?? '');
        if ($rawLabel === 'none') {
            $searchFilters['label'] = 'none';
        } elseif (ctype_digit($rawLabel) && (int)$rawLabel > 0) {
            foreach ($searchLabels as $searchLabel) {
                if ((int)$searchLabel['id'] === (int)$rawLabel) {
                    $searchFilters['label'] = (string)(int)$rawLabel;
                    break;
                }
            }
        }

        $rawEpic = (string)($_GET['epic'] ?? '');
        if ($rawEpic === 'none') {
            $searchFilters['epic'] = 'none';
        } elseif (ctype_digit($rawEpic) && (int)$rawEpic > 0) {
            foreach ($searchEpics as $searchEpic) {
                if ((int)$searchEpic['id'] === (int)$rawEpic) {
                    $searchFilters['epic'] = (string)(int)$rawEpic;
                    break;
                }
            }
        }

        $rawDue = (string)($_GET['due'] ?? '');
        if (in_array($rawDue, ['overdue', 'today', 'week', 'month', 'none'], true)) {
            $searchFilters['due'] = $rawDue;
        }

        $rawType = (string)($_GET['type'] ?? '');
        if (in_array($rawType, ['task', 'story', 'epic'], true)) {
            $searchFilters['type'] = $rawType;
        }

        $rawSort = (string)($_GET['sort'] ?? 'board');
        if (in_array($rawSort, search_sort_keys(), true)) {
            $searchFilters['sort'] = $rawSort;
        }

        $rawDir = strtolower((string)($_GET['dir'] ?? ''));
        if (in_array($rawDir, ['asc', 'desc'], true)) {
            $searchFilters['dir'] = $rawDir;
        }

        $searchBuilt = search_build_filters($searchFilters, $searchContext);
    }

    if ($searchMode === 'advanced') {
        $rawSort = (string)($_GET['sort'] ?? '');
        if (in_array($rawSort, search_sort_keys(), true)) {
            $rawDir = strtolower((string)($_GET['dir'] ?? ''));
            $searchBuilt['order'] = search_order($rawSort, in_array($rawDir, ['asc', 'desc'], true) ? $rawDir : '');
        }
    }

    $saveJql = $searchMode === 'advanced'
        ? ($jqlError === '' ? trim($jql) : '')
        : search_filters_to_jql($searchFilters, $searchContext);

    $searchBuilt['where'] = 't.project_id = ? AND t.archived_at IS NULL AND (' . $searchBuilt['where'] . ')';
    array_unshift($searchBuilt['params'], current_project_id());

    $searchPage = max(1, (int)($_GET['page'] ?? 1));
    $searchPerPage = (int)($_GET['per'] ?? 50);
    if (!in_array($searchPerPage, [25, 50, 100, 200], true)) {
        $searchPerPage = 50;
    }
    $searchBaseSql = 'FROM tickets t JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.assignee_id
        LEFT JOIN tickets ep ON ep.id = t.epic_id
        LEFT JOIN (
            SELECT ticket_id,
                   SUM(CASE WHEN abstained = 0 THEN 1 ELSE 0 END) AS rating_count,
                   SUM(CASE WHEN abstained = 1 THEN 1 ELSE 0 END) AS abstain_count,
                   AVG(CASE WHEN abstained = 0 THEN impact END) AS avg_impact,
                   AVG(CASE WHEN abstained = 0 THEN value END) AS avg_value,
                   AVG(CASE WHEN abstained = 0 THEN criticality END) AS avg_criticality,
                   AVG(CASE WHEN abstained = 0 THEN risk END) AS avg_risk
            FROM ticket_ratings GROUP BY ticket_id
        ) rt ON rt.ticket_id = t.id';
    $searchExtraSelect = ',
                rt.rating_count, rt.abstain_count, rt.avg_impact, rt.avg_value, rt.avg_criticality, rt.avg_risk,
                CASE WHEN rt.rating_count IS NULL THEN NULL ELSE
                    MAX(0, MIN(100, ROUND(((0.30 * rt.avg_impact + 0.25 * rt.avg_value + 0.30 * rt.avg_criticality + 0.15 * (6.0 - rt.avg_risk)) - 1.0) / 4.0 * 100.0)))
                END AS score_value,
                (SELECT COUNT(*) FROM checklist_items ci WHERE ci.ticket_id = t.id) AS checklist_total,
                (SELECT COUNT(*) FROM checklist_items ci WHERE ci.ticket_id = t.id AND ci.done = 1) AS checklist_done,
                (SELECT COUNT(*) FROM comments cm WHERE cm.ticket_id = t.id AND cm.deleted_at IS NULL) AS comment_count,
                (SELECT COUNT(*) FROM ticket_files tf WHERE tf.ticket_id = t.id) AS file_count,
                (SELECT COUNT(*) FROM ticket_dependencies td
                    JOIN tickets dt ON dt.id = td.depends_on_id
                    WHERE td.ticket_id = t.id AND dt.project_id = t.project_id)
                + (SELECT COUNT(*) FROM ticket_dependencies td
                    JOIN tickets st ON st.id = td.ticket_id
                    WHERE td.depends_on_id = t.id AND st.project_id = t.project_id) AS relation_count,
                (SELECT COUNT(*) FROM ticket_dependencies td
                    JOIN tickets dt ON dt.id = td.depends_on_id
                    JOIN buckets db ON db.id = dt.bucket_id
                    WHERE td.ticket_id = t.id AND dt.project_id = t.project_id AND db.is_done = 0) AS blockers_open';

    if (($_GET['export'] ?? '') === 'csv' && $jqlError === '') {
        $allColumns = search_columns();
        $exportColumns = [];
        foreach (explode(',', (string)($_GET['cols'] ?? '')) as $rawColumn) {
            $rawColumn = trim($rawColumn);
            if ($rawColumn !== '' && isset($allColumns[$rawColumn]) && !in_array($rawColumn, $exportColumns, true)) {
                $exportColumns[] = $rawColumn;
            }
        }
        if (!$exportColumns) {
            $exportColumns = search_column_defaults();
        }

        $exportSql = 'SELECT t.*, b.name AS bucket_name, b.color AS bucket_color, b.is_done,
                u.display_name AS assignee_name, u.color AS assignee_color,
                ep.title AS epic_title' . $searchExtraSelect . ',
                (SELECT GROUP_CONCAT(l.name, \', \') FROM ticket_labels tl
                    JOIN labels l ON l.id = tl.label_id WHERE tl.ticket_id = t.id) AS label_names
            ' . $searchBaseSql . '
            WHERE ' . $searchBuilt['where'] . '
            ORDER BY ' . implode(', ', $searchBuilt['order']) . '
            LIMIT 10000';
        $exportStmt = db()->prepare($exportSql);
        $exportStmt->execute($searchBuilt['params']);
        $exportRows = $exportStmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="kanban-suche-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        echo "\xEF\xBB\xBF";
        $exportHead = [];
        foreach ($exportColumns as $exportColumn) {
            $exportHead[] = $allColumns[$exportColumn]['label'];
        }
        echo search_csv_line($exportHead);
        foreach ($exportRows as $exportRow) {
            $exportLine = [];
            foreach ($exportColumns as $exportColumn) {
                $exportLine[] = search_csv_value($exportColumn, $exportRow);
            }
            echo search_csv_line($exportLine);
        }
        exit;
    }

    $countStmt = db()->prepare('SELECT COUNT(*) ' . $searchBaseSql . ' WHERE ' . $searchBuilt['where']);
    $countStmt->execute($searchBuilt['params']);
    $searchTotal = (int)$countStmt->fetchColumn();
    $searchPages = max(1, (int)ceil($searchTotal / $searchPerPage));
    if ($searchPage > $searchPages) {
        $searchPage = $searchPages;
    }
    $searchOffset = ($searchPage - 1) * $searchPerPage;

    if ($searchTotal > 0 && $jqlError === '') {
        $sql = 'SELECT t.*, b.name AS bucket_name, b.color AS bucket_color, b.is_done,
                u.display_name AS assignee_name, u.color AS assignee_color,
                ep.title AS epic_title' . $searchExtraSelect . '
            ' . $searchBaseSql . '
            WHERE ' . $searchBuilt['where'] . '
            ORDER BY ' . implode(', ', $searchBuilt['order']) . '
            LIMIT ' . $searchPerPage . ' OFFSET ' . $searchOffset;
        $st = db()->prepare($sql);
        $st->execute($searchBuilt['params']);
        $searchResults = $st->fetchAll();

        if ($searchResults) {
            $searchIds = [];
            foreach ($searchResults as $searchRow) {
                $searchIds[] = (int)$searchRow['id'];
            }
            $placeholders = implode(',', array_fill(0, count($searchIds), '?'));
            $st = db()->prepare('SELECT tl.ticket_id, l.* FROM ticket_labels tl
                JOIN labels l ON l.id = tl.label_id
                WHERE tl.ticket_id IN (' . $placeholders . ')
                ORDER BY l.name COLLATE DE');
            $st->execute($searchIds);
            foreach ($st->fetchAll() as $labelRow) {
                $searchLabelsByTicket[(int)$labelRow['ticket_id']][] = $labelRow;
            }
        }
    }
}

$backlogScrumOn = false;
$backlogSprints = [];
$backlogTickets = [];
if ($view === 'backlog') {
    $curBacklogProject = current_project();
    $backlogScrumOn = !empty($curBacklogProject['scrum_enabled']);
    if ($backlogScrumOn) {
        $backlogProjectId = current_project_id();
        $backlogSprints = project_sprints($backlogProjectId);
        $st = db()->prepare('SELECT t.id, t.project_id, t.title, t.priority, t.is_epic, t.issue_type, t.sprint_id, t.position,
                b.name AS bucket_name, b.color AS bucket_color, b.is_done, u.display_name AS assignee_name
            FROM tickets t JOIN buckets b ON b.id = t.bucket_id LEFT JOIN users u ON u.id = t.assignee_id
            WHERE t.project_id = ? AND t.archived_at IS NULL AND (b.is_done = 0 OR t.sprint_id IS NOT NULL)
            ORDER BY t.position, t.id');
        $st->execute([$backlogProjectId]);
        $backlogTickets = $st->fetchAll();
    }
}

$titles = ['home' => 'Übersicht', 'board' => 'Board', 'backlog' => 'Backlog', 'projects' => 'Projekte', 'search' => 'Suche', 'searches' => 'Gespeicherte Suchen', 'calendar' => 'Kalender', 'tags' => 'Tags', 'relations' => 'Beziehungen', 'notifications' => 'Benachrichtigungen', 'poker' => 'Poker', 'users' => 'Benutzer', 'profile' => 'Profil', 'settings' => 'Projekt-Einstellungen', '2fa_recovery' => 'Wiederherstellungscodes', 'archive' => 'Archiv', 'reports' => 'Berichte', 'wiki' => 'Wiki'];

layout_top($titles[$view], $view, $user);
require __DIR__ . '/inc/views/' . $view . '.php';
layout_bottom();
