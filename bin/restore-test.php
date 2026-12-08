<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('not found');
}

require dirname(__DIR__) . '/inc/config.php';
require dirname(__DIR__) . '/inc/db.php';
require dirname(__DIR__) . '/inc/backup.php';

$file = $argv[1] ?? null;
$result = backup_restore_test($file);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
exit(!empty($result['ok']) ? 0 : 1);
