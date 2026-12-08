<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';

db();
require_login();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM ticket_files WHERE id = ?');
$st->execute([$id]);
$file = $st->fetch();

if (!$file) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Datei nicht gefunden.');
}

$fileTicket = get_ticket((int)$file['ticket_id']);
if (!$fileTicket || !can_access_project(current_user(), (int)$fileTicket['project_id'])) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Datei nicht gefunden.');
}

$path = file_storage_dir((int)$file['ticket_id']) . '/' . $file['stored_name'];
// Vorschaubild (WebP), wenn vorhanden
if (!empty($_GET['thumb']) && is_file(image_thumb_path($path))) {
    $thumbPath = image_thumb_path($path);
    header('Content-Type: image/webp');
    header('Content-Length: ' . (string)filesize($thumbPath));
    header('Content-Disposition: inline; filename="vorschau.webp"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=86400');
    readfile($thumbPath);
    exit;
}
if (!is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Datei nicht gefunden.');
}

$mime = (string)$file['mime'];
$inline = in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'], true);
if (!$inline) {
    $mime = 'application/octet-stream';
}

$name = (string)$file['name'];
$ascii = (string)preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
if ($ascii === '') {
    $ascii = 'datei';
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($path));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
