<?php
declare(strict_types=1);

/** Ablauf der Zwei-Faktor-Anmeldung. Wird nur von index.php eingebunden. */

function twofa_clear_pending(): void
{
    unset(
        $_SESSION['pending_2fa_uid'],
        $_SESSION['pending_2fa_at'],
        $_SESSION['pending_setup_uid'],
        $_SESSION['pending_setup_at'],
        $_SESSION['pending_setup_secret']
    );
}

/** @return array|null Benutzer, wenn eine gültige, nicht abgelaufene Anmeldung aussteht. */
function twofa_pending(string $kind): ?array
{
    $prefix = $kind === 'setup' ? 'pending_setup' : 'pending_2fa';
    $id = (int)($_SESSION[$prefix . '_uid'] ?? 0);
    $at = (int)($_SESSION[$prefix . '_at'] ?? 0);
    if ($id <= 0 || $at <= 0 || time() - $at > 600) {
        twofa_clear_pending();
        return null;
    }
    $user = get_user_by_id($id);
    if (!$user || (int)$user['is_active'] !== 1) {
        twofa_clear_pending();
        return null;
    }
    return $user;
}

/** Zurück zur Anmeldung: abgebrochen oder abgelaufen, das Ziel bleibt */
function twofa_restart(): never
{
    twofa_clear_pending();
    redirect(login_page_url(push_b64u_encode((string)($_SESSION['login_next'] ?? ''))));
}

/** Angemeldet: weiter zu der Seite, die eigentlich geöffnet werden sollte */
function twofa_done(): never
{
    $url = (string)($_SESSION['login_next'] ?? 'index.php?view=home');
    unset($_SESSION['login_next']);
    redirect($url);
}

function twofa_begin(array $user): void
{
    twofa_clear_pending();
    session_regenerate_id(true);
    $_SESSION['login_next'] = login_next_url(login_next());
    if ((int)$user['totp_enabled'] === 1) {
        $_SESSION['pending_2fa_uid'] = (int)$user['id'];
        $_SESSION['pending_2fa_at'] = time();
        redirect('index.php?view=2fa');
    }
    $_SESSION['pending_setup_uid'] = (int)$user['id'];
    $_SESSION['pending_setup_at'] = time();
    redirect('index.php?view=2fa_setup');
}

function twofa_finish(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    twofa_clear_pending();
}

/** @return string|null Fehlermeldung oder null bei Erfolg. */
function twofa_verify_submit(array $user, string $code): ?string
{
    $ip = login_client_ip();
    $state = login_throttle_state((string)$user['username'], $ip);
    if ($state['locked']) {
        return 'Zu viele Fehlversuche. Bitte in ' . max(1, (int)$state['retry_minutes']) . ' Minuten erneut versuchen.';
    }

    $code = trim($code);
    $slice = totp_verify(secret_open((string)$user['totp_secret']), $code);
    $recoveryOk = false;
    if ($slice === null) {
        [$recoveryOk, $newJson] = totp_recovery_verify((string)$user['totp_recovery'], $code);
        if ($recoveryOk) {
            db()->prepare('UPDATE users SET totp_recovery = ? WHERE id = ?')
                ->execute([$newJson, (int)$user['id']]);
        }
    }

    if ($slice === null && !$recoveryOk) {
        login_throttle_record((string)$user['username'], $ip, false);
        return 'Der Code ist ungültig. Bitte prüfe die Uhrzeit in deiner Authenticator-App.';
    }

    if ($slice !== null) {
        if ((int)$user['totp_last_used'] >= $slice) {
            login_throttle_record((string)$user['username'], $ip, false);
            return 'Dieser Code wurde bereits verwendet. Bitte warte auf den nächsten.';
        }
        db()->prepare('UPDATE users SET totp_last_used = ? WHERE id = ?')
            ->execute([$slice, (int)$user['id']]);
    }

    login_throttle_record((string)$user['username'], $ip, true);
    twofa_finish($user);
    return null;
}

/** @return string|null Fehlermeldung oder null bei Erfolg. */
function twofa_setup_submit(array $user, string $code, string $secret): ?string
{
    $slice = totp_verify($secret, $code);
    if ($slice === null) {
        return 'Der Code ist ungültig. Bitte prüfe die Uhrzeit in deiner Authenticator-App und versuche es erneut.';
    }

    $codes = totp_recovery_generate();
    $hashJson = totp_recovery_hash_codes($codes);
    db()->prepare('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_recovery = ?, totp_last_used = ? WHERE id = ?')
        ->execute([secret_seal($secret), $hashJson, $slice, (int)$user['id']]);

    $_SESSION['new_recovery_codes'] = $codes;
    twofa_finish($user);
    return null;
}
