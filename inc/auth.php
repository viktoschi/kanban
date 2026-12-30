<?php
declare(strict_types=1);

function current_user(): ?array
{
    if (isset($GLOBALS['KANBAN_TOKEN_USER']) && is_array($GLOBALS['KANBAN_TOKEN_USER'])) {
        return $GLOBALS['KANBAN_TOKEN_USER'];
    }
    static $user = false;
    if ($user === false) {
        $user = null;
        $uid = (int)($_SESSION['uid'] ?? 0);
        if ($uid > 0) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
            $st->execute([$uid]);
            $row = $st->fetch();
            if ($row) {
                $user = $row;
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function users_exist(): bool
{
    return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
}

function is_admin(?array $user): bool
{
    return $user !== null && (int)$user['is_admin'] === 1;
}

/**
 * Seite, die jemand ohne Anmeldung öffnen wollte, etwa die Aufgabe aus einer E-Mail. Verpackt wie bei jql_decode(),
 * denn sie wandert durch das Anmeldeformular: Jeder Tab behält so sein eigenes Ziel.
 */
function login_next(): string
{
    $next = $_POST['next'] ?? $_GET['next'] ?? null;
    if (is_string($next)) {
        return $next;
    }
    $isLogin = in_array($_GET['view'] ?? '', ['login', 'register', 'setup', '2fa', '2fa_setup', '2fa_recovery'], true);
    return $_GET && !$isLogin ? push_b64u_encode(basename((string)$_SERVER['SCRIPT_NAME']) . '?' . http_build_query($_GET)) : '';
}

/** Nur eigene Seiten, nie eine fremde Adresse */
function login_next_url(string $next): string
{
    $url = (string)base64_decode(strtr($next, '-_', '+/'));
    return preg_match('/^(index|ticket|file|draw)\.php\?[!-~]{1,4000}$/D', $url) ? $url : 'index.php?view=home';
}

function login_page_url(string $next): string
{
    return 'index.php?view=login' . ($next !== '' ? '&next=' . rawurlencode($next) : '');
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect(login_page_url(login_next()));
    }
    if ((int)($user['totp_enabled'] ?? 0) !== 1) {
        // Bestehende Sitzungen ohne 2FA beenden; beim nächsten Login wird die Einrichtung erzwungen.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        redirect(login_page_url(login_next()) . '&2fa=required');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Sitzung abgelaufen. Bitte die Seite neu laden.');
    }
}
