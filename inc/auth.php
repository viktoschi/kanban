<?php
declare(strict_types=1);

function current_user(): ?array
{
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

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php?view=login');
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
