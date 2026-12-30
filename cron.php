<?php
/**
 * Was nach der Uhr läuft, auch wenn niemand das Kanban offen hat: Zeitregeln der Automatiken, Bescheid über erledigte Anfragen, Aufräumen.
 * Nur über die Kommandozeile, z. B. als cPanel-Cronjob alle 10 Minuten:
 *   /usr/local/bin/ea-php86 /home/<konto>/public_html/kanban/cron.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('KANBAN_NO_SESSION', true);
$_SESSION = [];
$_SERVER['HTTPS'] ??= 'on';
$_SERVER['SCRIPT_NAME'] = '/' . basename(__DIR__) . '/cron.php'; // hier stünde sonst der Pfad auf dem Server, und der käme in die Links

require __DIR__ . '/inc/config.php';
$_SERVER['HTTP_HOST'] ??= APP_HOST;
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/form.php';

form_posts_clean();
trash_clean();
$count = automation_run_all_scheduled();
echo date('c') . ' Automatik-Zeitregeln: ' . $count . ' Projekt(e) geprüft, Anfragen erledigt gemeldet: ' . request_done_mails() . "\n";
