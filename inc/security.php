<?php
declare(strict_types=1);

/** Login-Bremse: zählt Fehlversuche je Benutzername und IP. */

function login_client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return $ip !== '' ? $ip : '0.0.0.0';
}

function login_throttle_window(): int
{
    return 15 * 60;
}

/**
 * @return array{locked: bool, retry_minutes: int, user_fails: int, ip_fails: int}
 */
function login_throttle_state(string $username, string $ip): array
{
    $pdo = db();
    $since = time() - login_throttle_window();

    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND username = ? COLLATE NOCASE AND ip = ?');
    $st->execute([$since, $username, $ip]);
    $pairFails = (int)$st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND ip = ?');
    $st->execute([$since, $ip]);
    $ipFails = (int)$st->fetchColumn();

    $locked = $pairFails >= 10 || $ipFails >= 30;
    $retry = 0;
    if ($locked) {
        $st = $pdo->prepare('SELECT MIN(attempted_at) FROM login_attempts
            WHERE success = 0 AND attempted_at >= ? AND (username = ? COLLATE NOCASE AND ip = ? OR ip = ?)');
        $st->execute([$since, $username, $ip, $ip]);
        $oldest = (int)$st->fetchColumn();
        if ($oldest > 0) {
            $retry = (int)ceil((($oldest + login_throttle_window()) - time()) / 60);
        }
        $retry = max(1, $retry);
    }

    return [
        'locked' => $locked,
        'retry_minutes' => $retry,
        'user_fails' => $pairFails,
        'ip_fails' => $ipFails,
    ];
}

function login_throttle_record(string $username, string $ip, bool $success): void
{
    $pdo = db();
    $pdo->prepare('INSERT INTO login_attempts (username, ip, attempted_at, success) VALUES (?, ?, ?, ?)')
        ->execute([$username, $ip, time(), $success ? 1 : 0]);

    if ($success) {
        $pdo->prepare('DELETE FROM login_attempts WHERE success = 0 AND username = ? COLLATE NOCASE AND ip = ?')
            ->execute([$username, $ip]);
    }

    // Alte Einträge regelmäßig aufräumen (ein Tag reicht für die Bremse).
    if (random_int(1, 20) === 1) {
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([time() - 86400]);
    }
}

/**
 * Bremse für Konto-Anträge: höchstens 3 je IP in 24 h, höchstens 20 offene
 * (nicht freigeschaltete) Anträge insgesamt, Formular frühestens nach 3 s.
 * Gibt eine Fehlermeldung zurück oder null. 'silent' = still verwerfen (Bot).
 */
function register_throttle_check(string $ip): ?string
{
    $pdo = db();
    $pdo->exec('CREATE TABLE IF NOT EXISTS register_attempts (ip TEXT NOT NULL, attempted_at INTEGER NOT NULL)');
    $pdo->prepare('DELETE FROM register_attempts WHERE attempted_at < ?')->execute([time() - 7 * 86400]);

    $shownAt = (int)($_SESSION['register_form_at'] ?? 0);
    if ($shownAt === 0 || time() - $shownAt < 3) {
        return 'silent';
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM register_attempts WHERE ip = ? AND attempted_at >= ?');
    $st->execute([$ip, time() - 86400]);
    if ((int)$st->fetchColumn() >= 3) {
        return 'Von deinem Anschluss kamen heute schon mehrere Anträge. Bitte versuche es morgen wieder.';
    }
    $pending = $pdo->prepare('SELECT COUNT(*) FROM users WHERE is_active = 0 AND created_at >= ?');
    $pending->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]);
    $pending = (int)$pending->fetchColumn();
    if ($pending >= 20) {
        return 'Gerade warten zu viele Anträge auf Freischaltung. Bitte versuche es später wieder.';
    }
    return null;
}

function register_throttle_record(string $ip): void
{
    db()->prepare('INSERT INTO register_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, time()]);
}

