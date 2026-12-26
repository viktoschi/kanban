<?php
/**
 * Zeitregeln der Automatiken ohne offenen Browser ausführen.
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
$_SERVER['SCRIPT_NAME'] ??= '/kanban/cron.php';

require __DIR__ . '/inc/config.php';
$_SERVER['HTTP_HOST'] ??= APP_HOST;
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/notify.php';
require __DIR__ . '/inc/form.php';

form_posts_clean();
$count = automation_run_all_scheduled();
echo date('c') . ' Automatik-Zeitregeln: ' . $count . " Projekt(e) geprüft\n";
