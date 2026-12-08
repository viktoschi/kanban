<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';

db();
$user = require_login();

$raw = trim((string)($_GET['id'] ?? ''));
if ($raw === '') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Karte nicht gefunden.');
}

if (ctype_digit($raw)) {
    $id = (int)$raw;
    $ticket = $id > 0 ? get_ticket($id) : null;
    if (!$ticket) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Karte nicht gefunden.');
    }
    redirect(ticket_url($id, (int)$ticket['project_id']));
}

$parsedKey = ticket_parse_key($raw);
if ($parsedKey === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Karte nicht gefunden.');
}
$_SESSION['project_id'] = $parsedKey['project_id'];
redirect(ticket_url($parsedKey['id'], $parsedKey['project_id']));
