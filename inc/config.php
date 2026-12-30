<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Berlin');
mb_internal_encoding('UTF-8');

// Keine Adresse und kein Formular schickt Listen: ?q[]=x fällt weg, statt überall als „Array“ aufzutauchen
$_GET = array_filter($_GET, 'is_string');
$_POST = array_filter($_POST, 'is_string');

const APP_NAME = 'Kanban';
const APP_VERSION = '1.59.0';
const MAIL_FROM_NAME = 'Kanban';
const SMTP_HOST = '127.0.0.1';
const SMTP_PORT = 25;
const SMTP_TIMEOUT = 8;

define('ROOT_DIR', dirname(__DIR__));

// Serverabhaengige Einstellungen kommen aus inc/local.php (nicht im Repo):
//   'data_dir' => Pfad zum Datenordner, 'host' => Domain, 'mail_from' => Absender
$local = [];
if (is_file(__DIR__ . '/local.php')) {
    $loaded = require __DIR__ . '/local.php';
    if (is_array($loaded)) {
        $local = $loaded;
    }
}

$dataDir = getenv('KANBAN_DATA');
if (!$dataDir && !empty($local['data_dir'])) {
    $dataDir = (string)$local['data_dir'];
}
if (!$dataDir) {
    $outside = dirname(ROOT_DIR, 2) . DIRECTORY_SEPARATOR . 'kanban-data';
    $dataDir = is_dir($outside) ? $outside : ROOT_DIR . DIRECTORY_SEPARATOR . 'data';
}
define('DATA_DIR', $dataDir);
define('DB_FILE', rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'kanban.sqlite');

// Domain der Instanz (fuer CLI-Laeufe und absolute Links) und Absenderadresse
define('APP_HOST', (string)($local['host'] ?? (getenv('KANBAN_HOST') ?: 'localhost')));
define('MAIL_FROM', (string)($local['mail_from'] ?? ('kanban@' . APP_HOST)));
// Optionale KI fuer Automatik-Aktionen: OpenAI-kompatibler Chat-Completions-Endpunkt
// (z. B. lokales Llama Control oder ein Cloud-Anbieter); ai_url = volle Endpunkt-Adresse.
define('AI_URL', (string)($local['ai_url'] ?? (getenv('KANBAN_AI_URL') ?: '')));
define('AI_KEY', (string)($local['ai_key'] ?? (getenv('KANBAN_AI_KEY') ?: '')));
define('AI_MODEL', (string)($local['ai_model'] ?? (getenv('KANBAN_AI_MODEL') ?: '')));
// Folio-Wiki (REST, Token folio_pat_…): Basis-URL, Token und optional Standard-Space
define('FOLIO_URL', rtrim((string)($local['folio_url'] ?? (getenv('KANBAN_FOLIO_URL') ?: '')), '/'));
define('FOLIO_TOKEN', (string)($local['folio_token'] ?? (getenv('KANBAN_FOLIO_TOKEN') ?: '')));
define('FOLIO_SPACE', (string)($local['folio_space'] ?? (getenv('KANBAN_FOLIO_SPACE') ?: '')));

if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0775, true);
}

// Sitzungen: 4 Stunden ohne Aktivität (halber Arbeitstag), eigener Ordner statt gemeinsamem /tmp
const SESSION_IDLE_SECONDS = 4 * 3600;
const CSP_ENFORCE = true; // am 08.12. auf allen Seiten ohne Verstoß geprüft

// Schnittstellen mit API-Schlüssel (mcp.php) arbeiten ohne Cookie-Sitzung
if (!defined('KANBAN_NO_SESSION') && session_status() === PHP_SESSION_NONE) {
    $sessionDir = rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($sessionDir)) {
        @mkdir($sessionDir, 0700, true);
    }
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    }
    ini_set('session.gc_maxlifetime', (string)(SESSION_IDLE_SECONDS + 900));
    ini_set('session.use_strict_mode', '1');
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
    $lastSeen = (int)($_SESSION['last_seen'] ?? 0);
    if ($lastSeen > 0 && time() - $lastSeen > SESSION_IDLE_SECONDS) {
        $_SESSION = ['session_expired' => 1];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}

/** Zufälliger Wert pro Seitenaufruf für erlaubte Inline-Skripte. */
function csp_nonce(): string
{
    static $nonce = null;
    if ($nonce === null) {
        $nonce = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
    }
    return $nonce;
}

/** Content-Security-Policy setzen; $draw lockert sie für den Zeichen-Editor (Excalidraw). */
function csp_send(bool $draw = false): void
{
    $script = "'self' 'nonce-" . csp_nonce() . "'" . ($draw ? " 'wasm-unsafe-eval'" : '');
    $policy = [
        "default-src 'self'",
        'script-src ' . $script,
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data: blob:" . ($draw ? ' https:' : ''),
        "font-src 'self' data:",
        "connect-src 'self'" . ($draw ? ' https://libraries.excalidraw.com' : ''),
        "worker-src 'self' blob:",
        "manifest-src 'self'",
        "frame-src 'self'",
        "frame-ancestors 'self'",
        "form-action 'self'",
        "base-uri 'self'",
        "object-src 'none'",
    ];
    header((CSP_ENFORCE ? 'Content-Security-Policy: ' : 'Content-Security-Policy-Report-Only: ') . implode('; ', $policy));
}

csp_send();
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Unerwarteter Fehler: ins Protokoll, und statt einer weißen Seite ein Satz, was man tun kann
if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (Throwable $e): void {
        [$errorText, $status] = server_error($e, basename((string)$_SERVER['SCRIPT_NAME']));
        if (headers_sent()) {
            return;
        }
        while (ob_get_level() > 0) {
            ob_end_clean(); // was von der Seite schon da war
        }
        http_response_code($status);
        require __DIR__ . '/views/error.php';
    });
}
