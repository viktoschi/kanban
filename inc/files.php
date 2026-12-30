<?php
declare(strict_types=1);

/* Dateien an Aufgaben: prüfen, ablegen, ausliefern */

const FILE_MAX_MB = 5;
const PHOTO_MAX_MB = 15; // Fotos werden nach dem Hochladen verkleinert
const FILE_MAX_TEXT = 'Erlaubt sind ' . FILE_MAX_MB . ' MB, bei Fotos ' . PHOTO_MAX_MB . ' MB.';

/** Diese Bilder zeigt der Browser in der Seite */
const SHOWN_IMAGES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

/** Größe aus der php.ini („20M“) in Bytes; 0 und -1 heißen unbegrenzt */
function ini_bytes(string $name): int
{
    $value = trim((string)ini_get($name));
    return (int)$value * (['K' => 1 << 10, 'M' => 1 << 20, 'G' => 1 << 30][strtoupper(substr($value, -1))] ?? 1);
}

function file_mime(string $path): string
{
    return (string)(new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
}

/** Hochgeladene Dateien eines Feldes mit Mehrfachauswahl (name="files[]"), jede wie sonst in $_FILES */
function uploads(string $field): array
{
    $sent = $_FILES[$field] ?? [];
    $files = [];
    foreach ((is_array($sent['name'] ?? null) ? $sent['name'] : []) as $i => $name) {
        if (is_string($name) && $sent['error'][$i] !== UPLOAD_ERR_NO_FILE) {
            $files[] = ['name' => mb_scrub($name), 'tmp_name' => $sent['tmp_name'][$i], 'size' => $sent['size'][$i], 'error' => $sent['error'][$i]];
        }
    }
    return $files;
}

/** Was gegen eine hochgeladene Datei spricht ($file wie in $_FILES), oder null */
function file_problem(array $file): ?string
{
    $error = (int)$file['error'];
    if ($error === UPLOAD_ERR_NO_FILE) {
        return 'Keine Datei ausgewählt.';
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        $server = ini_bytes('upload_max_filesize') >> 20;
        return 'Die Datei ist zu groß. ' . ($server < PHOTO_MAX_MB ? 'Dieser Server nimmt höchstens ' . $server . ' MB an.' : FILE_MAX_TEXT);
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Das Hochladen hat nicht geklappt (Code ' . $error . '). Bitte noch einmal versuchen.';
    }
    if ((int)$file['size'] === 0) {
        return 'Die Datei ist leer.';
    }
    $max = preg_match('#^image/(jpeg|png|webp)$#', file_mime($file['tmp_name'])) === 1 ? PHOTO_MAX_MB : FILE_MAX_MB;
    return $file['size'] > $max << 20 ? 'Die Datei ist zu groß. ' . FILE_MAX_TEXT : null;
}

/**
 * Datei zu einer Aufgabe legen und in den Verlauf schreiben; vorher mit file_problem() prüfen.
 * $userId null und $channel 'in': kommt von Anfragenden (inc/request.php).
 * @return array{id: int, name: string, mime: string}
 */
function file_store(int $ticketId, ?int $userId, string $path, string $name, string $channel = ''): array
{
    // keine Steuerzeichen und nichts, was die Leserichtung umdreht und so eine andere Endung vortäuscht
    $name = (string)preg_replace('/\p{Cc}|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', mb_scrub($name));
    $name = mb_substr(basename(str_replace('\\', '/', $name)), 0, 120) ?: 'Datei';
    $mime = file_mime($path);
    // Ohne Endung ablegen, damit der Webserver nie etwas davon als Skript ausführt; den Namen setzt file_send() wieder ein
    $stored = bin2hex(random_bytes(16)) . '.bin';
    $dir = file_storage_dir($ticketId);
    $target = $dir . '/' . $stored;
    if ((!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) || !(is_uploaded_file($path) ? move_uploaded_file($path, $target) : rename($path, $target))) {
        throw new RuntimeException('Datei lässt sich nicht ablegen: ' . $target);
    }
    // Fotos: richtig drehen, verkleinern, WebP, Vorschaubild
    $image = image_optimize($target, $mime);
    if ($image['converted']) {
        $name = preg_replace('/\.(jpe?g|png|webp)$/i', '', $name) . '.webp';
    }
    try {
        db()->prepare('INSERT INTO ticket_files (ticket_id, user_id, name, stored_name, mime, size, created_at, channel) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$ticketId, $userId, $name, $stored, $image['mime'], $image['size'], date('Y-m-d H:i:s'), $channel]);
    } catch (Throwable $e) {
        @unlink($target);
        @unlink(image_thumb_path($target));
        throw $e;
    }
    $id = (int)db()->lastInsertId();
    ticket_event_log($ticketId, $userId, 'file_add', $channel === '' ? null : $channel, null, $name);
    return ['id' => $id, 'name' => $name, 'mime' => $image['mime']];
}

/** Datei ausliefern und aufhören. $file ist eine Zeile aus ticket_files; fehlt sie, kommt 404. $thumb: das Vorschaubild, wenn es eins gibt */
function file_send(?array $file, bool $thumb): never
{
    $path = $file === null ? '' : file_storage_dir((int)$file['ticket_id']) . '/' . $file['stored_name'];
    if (!is_file($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Datei nicht gefunden.');
    }
    [$name, $mime] = [(string)$file['name'], (string)$file['mime']];
    if ($thumb && is_file(image_thumb_path($path))) {
        [$path, $name, $mime] = [image_thumb_path($path), 'vorschau.webp', 'image/webp'];
    }
    $shown = in_array($mime, [...SHOWN_IMAGES, 'application/pdf'], true);
    header('Content-Type: ' . ($shown ? $mime : 'application/octet-stream'));
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($shown ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name)
        . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=' . ($thumb ? 86400 : 3600));
    readfile($path);
    exit;
}
