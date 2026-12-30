<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';

db();
require_login();

$st = db()->prepare('SELECT f.*, t.project_id FROM ticket_files f JOIN tickets t ON t.id = f.ticket_id WHERE f.id = ? AND t.deleted_at IS NULL');
$st->execute([(int)($_GET['id'] ?? 0)]);
$file = $st->fetch();
file_send($file && can_access_project(current_user(), (int)$file['project_id']) ? $file : null, !empty($_GET['thumb']));
