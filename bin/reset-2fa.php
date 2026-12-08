<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('not found');
}

require dirname(__DIR__) . '/inc/config.php';
require dirname(__DIR__) . '/inc/db.php';

$username = trim((string)($argv[1] ?? ''));
if ($username === '') {
    fwrite(STDERR, "Aufruf: php bin/reset-2fa.php <benutzername>\n");
    exit(1);
}

$st = db()->prepare('SELECT id, display_name FROM users WHERE username = ? COLLATE NOCASE');
$st->execute([$username]);
$user = $st->fetch();
if (!$user) {
    fwrite(STDERR, "Benutzer nicht gefunden: $username\n");
    exit(1);
}

db()->prepare('UPDATE users SET totp_secret = \'\', totp_enabled = 0, totp_recovery = \'\', totp_last_used = 0 WHERE id = ?')
    ->execute([(int)$user['id']]);
echo '2FA zurückgesetzt für ' . $user['display_name'] . ' (@' . $username . ").\n";
