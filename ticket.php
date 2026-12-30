<?php
declare(strict_types=1);

/* Kurze Adresse ticket.php?id=42 oder ?id=WEB-9; den Rest prüft index.php */
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';

db();
require_login();
redirect('index.php?' . http_build_query(['key' => trim((string)($_GET['id'] ?? ''))]));
