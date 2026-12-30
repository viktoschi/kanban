<?php
/**
 * Seiten für Leute ohne Konto: das Formular eines Projekts (?f=…, inc/form.php) und die Seite jeder Anfrage mit Stand und
 * Antworten (?a=…, inc/request.php). Ohne Anmeldung, ohne Cookie; hinein kommt man nur mit dem geheimen Link.
 */
declare(strict_types=1);

define('KANBAN_NO_SESSION', true);
$_SESSION = [];
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/jql.php';
require __DIR__ . '/inc/auth.php';
require __DIR__ . '/inc/security.php';
require __DIR__ . '/inc/form.php';

header('X-Robots-Tag: noindex, nofollow');

$form = isset($_GET['a']) ? null : form_by_token($_GET['f'] ?? '');
$request = isset($_GET['a']) ? request_by_token($_GET['a']) : null;
if ($request && isset($_GET['file'])) {
    file_send(request_file($request, (int)$_GET['file']), false);
}

$values = form_values($_POST);
$files = uploads('files');
$error = null;
$receipt = null;
if (!$form && !$request) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = match (true) {
        !$_POST => 'Das war zusammen zu groß. Bitte weniger oder kleinere Dateien anhängen.', // über post_max_size wirft PHP alles weg
        $form !== null => form_error($form, $values, $_POST),
        default => request_error($values['text'], $_POST, $files),
    } ?? request_files_problem($files);
    if ($error === null) {
        try {
            if ($form) {
                $ticketId = form_submit($form, $values, $_POST['n'], login_client_ip(), $files);
                if ($ticketId !== null) {
                    after_response(static fn() => form_notify($form, $ticketId));
                }
                header('Location: form.php?f=' . $form['token'] . '&n=' . $_POST['n'], true, 303);
            } else {
                request_reply($request, $values['text'], $_POST['n'], login_client_ip(), $files);
                header('Location: form.php?a=' . $request['token'] . '#neu', true, 303);
            }
            exit;
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }
    }
    if ($files) {
        $error .= ' Die Dateien danach bitte noch einmal auswählen.'; // die behält kein Browser
    }
} elseif ($form && isset($_GET['n'])) {
    $receipt = form_receipt($form, $_GET['n']);
}
require __DIR__ . '/inc/views/form.php';
