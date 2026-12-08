<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

const APP_NAME = 'Kanban';
const APP_VERSION = '1.32.2';
const MAIL_FROM = 'kanban@example.com';
const MAIL_FROM_NAME = 'Kanban';
const SMTP_HOST = '127.0.0.1';
const SMTP_PORT = 25;
const SMTP_TIMEOUT = 8;

define('ROOT_DIR', dirname(__DIR__));

$dataDir = getenv('KANBAN_DATA');
if (!$dataDir && is_file(__DIR__ . '/local.php')) {
    $local = require __DIR__ . '/local.php';
    if (is_array($local) && !empty($local['data_dir'])) {
        $dataDir = (string)$local['data_dir'];
    }
}
if (!$dataDir) {
    $outside = dirname(ROOT_DIR, 2) . DIRECTORY_SEPARATOR . 'kanban-data';
    $dataDir = is_dir($outside) ? $outside : ROOT_DIR . DIRECTORY_SEPARATOR . 'data';
}
define('DATA_DIR', $dataDir);
define('DB_FILE', rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'kanban.sqlite');

if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0775, true);
}

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    session_name('kanban_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
