<?php
declare(strict_types=1);

/** Datenbank-Backups und Restore-Test (SQLite). */

function backup_dir(): string
{
    return DATA_DIR . '/backups';
}

function backup_ensure_dir(): string
{
    $dir = backup_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/** @return array{users:int, projects:int, tickets:int, members:int} */
function backup_counts(PDO $pdo): array
{
    return [
        'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'projects' => (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
        'tickets' => (int)$pdo->query('SELECT COUNT(*) FROM tickets')->fetchColumn(),
        'members' => (int)$pdo->query('SELECT COUNT(*) FROM project_members')->fetchColumn(),
    ];
}

/** @return array<string,mixed> */
function backup_verify(string $file): array
{
    if (!is_file($file)) {
        return ['ok' => false, 'error' => 'Backup-Datei fehlt.'];
    }
    try {
        $pdo = new PDO('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $integrity = (string)$pdo->query('PRAGMA integrity_check')->fetchColumn();
        $counts = backup_counts($pdo);
        return [
            'ok' => $integrity === 'ok',
            'integrity' => $integrity,
            'counts' => $counts,
            'size' => filesize($file),
        ];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/** @return array<string,mixed> */
function backup_create(): array
{
    $dir = backup_ensure_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return ['ok' => false, 'error' => 'Backup-Ordner ist nicht beschreibbar: ' . $dir];
    }
    $file = $dir . '/kanban-' . date('Ymd-His') . '.sqlite';
    $pdo = db();
    try {
        $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        $pdo->exec('VACUUM INTO ' . $pdo->quote($file));
    } catch (Throwable $e) {
        // Ältere SQLite-Version ohne VACUUM INTO: nach Checkpoint reicht eine Kopie.
        if (!@copy(DB_FILE, $file)) {
            return ['ok' => false, 'error' => 'Backup konnte nicht erstellt werden: ' . $e->getMessage()];
        }
    }
    @chmod($file, 0600);
    $verify = backup_verify($file);
    if (empty($verify['ok'])) {
        return ['ok' => false, 'error' => 'Backup-Prüfung fehlgeschlagen.', 'file' => $file, 'verify' => $verify];
    }
    $pruned = backup_prune(30);
    return ['ok' => true, 'file' => $file, 'size' => filesize($file), 'verify' => $verify, 'pruned' => $pruned];
}

function backup_prune(int $days = 30): int
{
    $dir = backup_dir();
    if (!is_dir($dir)) {
        return 0;
    }
    $limit = time() - max(1, $days) * 86400;
    $removed = 0;
    foreach (glob($dir . '/kanban-*.sqlite') ?: [] as $file) {
        if (is_file($file) && filemtime($file) < $limit && @unlink($file)) {
            $removed++;
        }
    }
    return $removed;
}

function backup_latest(): ?string
{
    $files = glob(backup_dir() . '/kanban-*.sqlite') ?: [];
    if (!$files) {
        return null;
    }
    usort($files, static function (string $a, string $b): int {
        return filemtime($b) <=> filemtime($a);
    });
    return $files[0] ?? null;
}

/** @return array<string,mixed> */
function backup_restore_test(?string $file = null): array
{
    $file = $file ?? backup_latest();
    if ($file === null || !is_file($file)) {
        return ['ok' => false, 'error' => 'Kein Backup zum Testen gefunden.'];
    }
    $tmp = backup_dir() . '/.restore-test-' . bin2hex(random_bytes(4)) . '.sqlite';
    if (!@copy($file, $tmp)) {
        return ['ok' => false, 'error' => 'Testkopie konnte nicht angelegt werden.'];
    }
    @chmod($tmp, 0600);
    try {
        $verify = backup_verify($tmp);
        $live = backup_counts(db());
        $match = $verify['counts'] === $live;
        return [
            'ok' => !empty($verify['ok']) && $match,
            'file' => $file,
            'test_copy' => $tmp,
            'verify' => $verify,
            'live' => $live,
            'counts_match' => $match,
        ];
    } finally {
        @unlink($tmp);
    }
}
