<?php
/**
 * Öffentliches Formular eines Projekts: Leute ohne Konto schicken eine Anfrage, daraus wird eine Aufgabe.
 * Ohne Anmeldung, ohne Cookie; eingeschaltet wird es in den Einstellungen des Projekts (inc/form.php).
 */
declare(strict_types=1);

define('KANBAN_NO_SESSION', true);
$_SESSION = [];
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/notify.php';
require __DIR__ . '/inc/security.php';
require __DIR__ . '/inc/form.php';

header('X-Robots-Tag: noindex, nofollow');

$form = form_by_token($_GET['f'] ?? '');
$values = form_values($_POST);
$error = null;
$sent = null;
if (!$form) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = form_error($form, $values, $_POST);
    if ($error === null) {
        try {
            $ticketId = form_submit($form, $values, $_POST['n'], login_client_ip());
            header('Location: form.php?f=' . $form['token'] . '&n=' . $_POST['n'], true, 303);
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request(); // Meldungen und E-Mails erst nach der Antwort
            }
            if ($ticketId !== null) {
                form_notify($form, $ticketId);
            }
            exit;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
} elseif (isset($_GET['n'])) {
    $sent = form_receipt($form, $_GET['n']);
}
require __DIR__ . '/inc/views/form.php';
