<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('not found');
}

require dirname(__DIR__) . '/inc/config.php';
require dirname(__DIR__) . '/inc/db.php';
require dirname(__DIR__) . '/inc/backup.php';

$result = backup_create();
$result['restore'] = !empty($result['ok'])
    ? backup_restore_test()
    : ['ok' => false, 'error' => 'Backup fehlgeschlagen, Restore-Test uebersprungen.'];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
exit(!empty($result['ok']) && !empty($result['restore']['ok']) ? 0 : 1);
