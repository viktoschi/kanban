<?php
declare(strict_types=1);

/**
 * TOTP (RFC 6238) ohne externe Abhängigkeiten.
 * Secret: Base32, 20 Byte (160 Bit), 6 Stellen, 30 Sekunden, SHA-1.
 */

function totp_base32_encode(string $data): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    $length = strlen($data);
    for ($i = 0; $i < $length; $i++) {
        $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $out .= $alphabet[bindec($chunk)];
    }
    return $out;
}

function totp_base32_decode(string $value): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $value = strtoupper((string)preg_replace('/[^A-Z2-7]/i', '', $value));
    $bits = '';
    $length = strlen($value);
    for ($i = 0; $i < $length; $i++) {
        $pos = strpos($alphabet, $value[$i]);
        if ($pos === false) {
            continue;
        }
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function totp_secret(): string
{
    return totp_base32_encode(random_bytes(20));
}

function totp_code(string $secret, ?int $timeSlice = null): string
{
    $slice = $timeSlice ?? intdiv(time(), 30);
    $key = totp_base32_decode($secret);
    $counter = pack('N*', 0) . pack('N*', $slice);
    $hash = hash_hmac('sha1', $counter, $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $value = ((ord($hash[$offset]) & 0x7F) << 24)
        | ((ord($hash[$offset + 1]) & 0xFF) << 16)
        | ((ord($hash[$offset + 2]) & 0xFF) << 8)
        | (ord($hash[$offset + 3]) & 0xFF);
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

/** @return int|null Zeitfenster bei Erfolg, sonst null. */
function totp_verify(string $secret, string $code, int $window = 1): ?int
{
    $code = (string)preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $code)) {
        return null;
    }
    $now = intdiv(time(), 30);
    for ($i = -$window; $i <= $window; $i++) {
        $slice = $now + $i;
        if (hash_equals(totp_code($secret, $slice), $code)) {
            return $slice;
        }
    }
    return null;
}

function totp_uri(string $secret, string $username, string $issuer = 'Kanban'): string
{
    $label = rawurlencode($issuer . ':' . $username);
    $query = http_build_query([
        'secret' => $secret,
        'issuer' => $issuer,
        'algorithm' => 'SHA1',
        'digits' => 6,
        'period' => 30,
    ]);
    return 'otpauth://totp/' . $label . '?' . $query;
}

/** @return string[] lesbare Einmal-Codes, z. B. ABCD-EFGH */
function totp_recovery_generate(int $count = 8): array
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;
    $codes = [];
    for ($i = 0; $i < $count; $i++) {
        $raw = '';
        for ($j = 0; $j < 8; $j++) {
            $raw .= $alphabet[random_int(0, $max)];
        }
        $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
    }
    return $codes;
}

function totp_recovery_normalize(string $code): string
{
    return strtoupper((string)preg_replace('/[^A-Z0-9]/i', '', $code));
}

/** @param string[] $codes */
function totp_recovery_hash_codes(array $codes): string
{
    $hashes = [];
    foreach ($codes as $code) {
        $hashes[] = password_hash(totp_recovery_normalize($code), PASSWORD_DEFAULT);
    }
    return (string)json_encode($hashes);
}

/** @return array{0: bool, 1: string} Erfolg und neuer JSON-Stand (verbrauchter Code entfernt). */
function totp_recovery_verify(string $storedJson, string $code): array
{
    $normalized = totp_recovery_normalize($code);
    if (strlen($normalized) !== 8) {
        return [false, $storedJson];
    }
    $hashes = json_decode($storedJson, true);
    if (!is_array($hashes)) {
        return [false, $storedJson];
    }
    foreach ($hashes as $index => $hash) {
        if (is_string($hash) && password_verify($normalized, $hash)) {
            unset($hashes[$index]);
            return [true, (string)json_encode(array_values($hashes))];
        }
    }
    return [false, $storedJson];
}
