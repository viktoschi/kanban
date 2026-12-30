<?php
declare(strict_types=1);

/**
 * Web-Push ohne externe Bibliothek (RFC 8291 aes128gcm + VAPID RFC 8292).
 * Schlüssel liegen in DATA_DIR/vapid.json (Rechte 0600), außerhalb des Webroots.
 */

const PUSH_SUBJECT = 'mailto:' . MAIL_FROM;
const PUSH_HOSTS = [
    'fcm.googleapis.com',
    'updates.push.services.mozilla.com',
    'web.push.apple.com',
];
const PUSH_HOST_SUFFIXES = ['.push.apple.com', '.notify.windows.com', '.push.services.mozilla.com'];

function push_b64u_encode(string $raw): string
{
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function push_b64u_decode(string $text): string
{
    $text = strtr($text, '-_', '+/');
    $text .= str_repeat('=', (4 - strlen($text) % 4) % 4);
    $raw = base64_decode($text, true);
    if ($raw === false) {
        throw new InvalidArgumentException('Ungültige Base64-Daten.');
    }
    return $raw;
}

/** Roher öffentlicher P-256-Schlüssel (0x04 || X || Y) aus einem OpenSSL-Schlüssel. */
function push_raw_public($key): string
{
    $details = openssl_pkey_get_details($key);
    if (!$details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
        throw new RuntimeException('EC-Schlüssel unlesbar.');
    }
    return "\x04" . str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
}

/** PEM für einen rohen öffentlichen P-256-Schlüssel. */
function push_public_pem(string $raw65): string
{
    if (strlen($raw65) !== 65 || $raw65[0] !== "\x04") {
        throw new InvalidArgumentException('Ungültiger öffentlicher Schlüssel.');
    }
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw65;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function push_new_ec_key()
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if ($key === false) {
        throw new RuntimeException('EC-Schlüssel konnte nicht erzeugt werden.');
    }
    return $key;
}

/** VAPID-Schlüssel laden oder beim ersten Mal anlegen. */
function push_vapid(): array
{
    static $vapid = null;
    if ($vapid !== null) {
        return $vapid;
    }
    $file = rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'vapid.json';
    if (is_file($file)) {
        $data = json_decode((string)file_get_contents($file), true);
        if (is_array($data) && !empty($data['private_pem']) && !empty($data['public'])) {
            $vapid = $data;
            return $vapid;
        }
    }
    $key = push_new_ec_key();
    openssl_pkey_export($key, $pem);
    $vapid = ['public' => push_b64u_encode(push_raw_public($key)), 'private_pem' => $pem, 'created_at' => date('c')];
    file_put_contents($file, json_encode($vapid), LOCK_EX);
    @chmod($file, 0600);
    return $vapid;
}

/** DER-ECDSA-Signatur in rohes r||s (je 32 Byte) umwandeln. */
function push_der_to_raw(string $der): string
{
    $pos = 2;
    if (ord($der[1]) & 0x80) {
        $pos += ord($der[1]) & 0x7f;
    }
    $parts = [];
    for ($i = 0; $i < 2; $i++) {
        $pos++; // 0x02 INTEGER
        $len = ord($der[$pos]);
        $pos++;
        $int = ltrim(substr($der, $pos, $len), "\0");
        $parts[] = str_pad($int, 32, "\0", STR_PAD_LEFT);
        $pos += $len;
    }
    return $parts[0] . $parts[1];
}

function push_vapid_jwt(string $endpoint): string
{
    $vapid = push_vapid();
    $parts = parse_url($endpoint);
    $audience = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    $header = push_b64u_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $claims = push_b64u_encode(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => PUSH_SUBJECT], JSON_UNESCAPED_SLASHES));
    $input = $header . '.' . $claims;
    if (!openssl_sign($input, $der, $vapid['private_pem'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('VAPID-Signatur fehlgeschlagen.');
    }
    return $input . '.' . push_b64u_encode(push_der_to_raw($der));
}

/** Nutzdaten nach RFC 8291 (aes128gcm) für ein Abo verschlüsseln. */
function push_encrypt(string $payload, string $p256dhB64u, string $authB64u): string
{
    $uaPublic = push_b64u_decode($p256dhB64u);
    $authSecret = push_b64u_decode($authB64u);
    $uaKey = openssl_pkey_get_public(push_public_pem($uaPublic));
    if ($uaKey === false) {
        throw new InvalidArgumentException('Ungültiger Geräteschlüssel.');
    }
    $eph = push_new_ec_key();
    $ephPublic = push_raw_public($eph);
    $shared = openssl_pkey_derive($uaKey, $eph, 32);
    if ($shared === false) {
        throw new RuntimeException('Schlüsselaustausch fehlgeschlagen.');
    }
    $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $ephPublic, $authSecret);
    $salt = random_bytes(16);
    $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
    $tag = '';
    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false) {
        throw new RuntimeException('Verschlüsselung fehlgeschlagen.');
    }
    return $salt . pack('N', 4096) . chr(65) . $ephPublic . $cipher . $tag;
}

/** Nur bekannte Push-Dienste anschreiben (kein Weiterleiten an beliebige Adressen). */
function push_endpoint_allowed(string $endpoint): bool
{
    $host = null;
    if (class_exists('Uri\\Rfc3986\\Uri')) {
        // PHP 8.5+: standardkonformer URL-Parser statt parse_url()
        try {
            $uri = \Uri\Rfc3986\Uri::parse($endpoint);
            if ($uri === null || strtolower((string)$uri->getScheme()) !== 'https' || (string)$uri->getHost() === ''
                || $uri->getUserInfo() !== null || $uri->getPort() !== null) {
                return false;
            }
            $host = strtolower((string)$uri->getHost());
        } catch (Throwable $e) {
            $host = null;
        }
    }
    if ($host === null) {
        $parts = parse_url($endpoint);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['port'])) {
            return false;
        }
        $host = strtolower($parts['host']);
    }
    if (in_array($host, PUSH_HOSTS, true)) {
        return true;
    }
    foreach (PUSH_HOST_SUFFIXES as $suffix) {
        if (substr($host, -strlen($suffix)) === $suffix) {
            return true;
        }
    }
    return false;
}

/** Eine Nachricht an ein Abo senden. Gibt den HTTP-Status zurück (0 = Netzfehler). */
function push_send(array $sub, array $message): int
{
    if (!push_endpoint_allowed((string)$sub['endpoint'])) {
        return 0;
    }
    $body = push_encrypt(json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (string)$sub['p256dh'], (string)$sub['auth']);
    $headers = [
        'Content-Type: application/octet-stream',
        'Content-Encoding: aes128gcm',
        'TTL: 86400',
        'Urgency: normal',
        'Authorization: vapid t=' . push_vapid_jwt((string)$sub['endpoint']) . ', k=' . push_vapid()['public'],
    ];
    if (!function_exists('curl_init')) {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $body,
            'timeout' => 5,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        @file_get_contents((string)$sub['endpoint'], false, $context);
        $statusLine = $http_response_header[0] ?? '';
        return preg_match('/\s(\d{3})\s?/', $statusLine, $m) ? (int)$m[1] : 0;
    }
    $ch = curl_init((string)$sub['endpoint']);
    if (function_exists('curl_share_init_persistent')) {
        // PHP 8.5+: DNS- und TLS-Sitzungen zu den Push-Diensten über Anfragen hinweg wiederverwenden
        static $share = null;
        try {
            if ($share === null) {
                $share = curl_share_init_persistent([CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION, CURL_LOCK_DATA_CONNECT]);
            }
            curl_setopt($ch, CURLOPT_SHARE, $share);
        } catch (Throwable $e) {
            $share = false; // ohne Teilen weiter
        }
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return $code;
}

/** Eintrag aus dem Briefkasten nach der Antwort auch auf die Geräte der Person schicken */
function push_later(int $noteId): void
{
    if (empty($GLOBALS['KANBAN_PUSH_NOTES'])) {
        after_response('push_send_notes');
    }
    $GLOBALS['KANBAN_PUSH_NOTES'][] = $noteId;
}

function push_send_notes(): void
{
    $ids = array_unique($GLOBALS['KANBAN_PUSH_NOTES'] ?? []);
    $GLOBALS['KANBAN_PUSH_NOTES'] = [];
    $st = db()->prepare('SELECT * FROM notifications WHERE id = ?');
    foreach ($ids as $id) {
        $st->execute([$id]);
        $note = $st->fetch();
        if (!$note) {
            continue; // zurückgenommen, etwa mit einer gescheiterten Regel
        }
        $url = $note['ticket_id'] !== null ? 'index.php?view=board&ticket=' . $note['ticket_id'] . '&note=' . $id : 'index.php?view=notifications';
        push_notify_user((int)$note['user_id'], 'Kanban', (string)$note['text'], $url, 'note-' . ($note['ticket_id'] ?? $id));
    }
}

/** Alle Geräte eines Benutzers benachrichtigen; abgelaufene Abos löschen. */
function push_notify_user(int $userId, string $title, string $body, string $url = 'index.php?view=notifications', string $tag = ''): array
{
    $st = db()->prepare('SELECT * FROM push_subscriptions WHERE user_id = ?');
    $st->execute([$userId]);
    $results = [];
    foreach ($st->fetchAll() as $sub) {
        try {
            $code = push_send($sub, ['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag]);
        } catch (Throwable $e) {
            $code = -1;
        }
        if ($code === 404 || $code === 410) {
            db()->prepare('DELETE FROM push_subscriptions WHERE id = ?')->execute([(int)$sub['id']]);
        } elseif ($code >= 200 && $code < 300) {
            db()->prepare('UPDATE push_subscriptions SET last_ok_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int)$sub['id']]);
        }
        $results[] = $code;
    }
    return $results;
}
