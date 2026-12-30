<?php
declare(strict_types=1);

require_once __DIR__ . '/connection.php';

function db(): Db
{
    static $pdo = null;
    if ($pdo instanceof Db) {
        return $pdo;
    }
    if (!is_dir(DATA_DIR) || !is_writable(DATA_DIR)) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Der Datenordner ist nicht beschreibbar: ' . DATA_DIR);
    }
    try {
        $pdo = new Db(DB_FILE);
    } catch (PDOException $e) {
        error_log('Kanban, Datenbank öffnen: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Die Datenbank konnte nicht geöffnet werden. Ist die PHP-Erweiterung pdo_sqlite aktiv?');
    }
    db_register_collation($pdo);
    // Einrichtung nur nach einem Update oder bei neuer Datenbank, nicht bei jedem Aufruf
    $stampFile = DATA_DIR . '/schema.stamp';
    $stamp = APP_VERSION . '|' . (string)@filemtime(__FILE__) . '|' . (string)@fileinode(DB_FILE);
    $ready = static fn(): bool => @file_get_contents($stampFile) === $stamp && (int)$pdo->query('PRAGMA user_version')->fetchColumn() >= 14;
    if (!$ready()) {
        // Nach einem Update kommen oft mehrere Aufrufe zugleich: Einer baut um, die anderen warten so lange
        $lock = @fopen(DATA_DIR . '/schema.lock', 'c');
        if ($lock) {
            flock($lock, LOCK_EX);
        }
        try {
            if (!$ready()) {
                init_schema($pdo);
                @file_put_contents($stampFile, $stamp, LOCK_EX);
            }
        } finally {
            if ($lock) {
                fclose($lock);
            }
        }
    }
    return $pdo;
}

/**
 * Sortierregel „DE“: Ä bei A, Ö bei O, ß wie ss, Groß/klein egal (intl Collator de_DE).
 * Ohne intl: Umlaute umschreiben und ohne Groß/klein vergleichen.
 */
function db_register_collation(PDO $pdo): void
{
    $collator = class_exists('Collator') ? new Collator('de_DE') : null;
    if ($collator) {
        $collator->setStrength(Collator::SECONDARY);
    }
    $compare = function ($a, $b) use ($collator): int {
        $a = (string)$a;
        $b = (string)$b;
        if ($collator) {
            $r = $collator->compare($a, $b);
            if (is_int($r)) {
                return $r;
            }
        }
        $map = ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'Ä' => 'a', 'Ö' => 'o', 'Ü' => 'u', 'ß' => 'ss'];
        return strcmp(mb_strtolower(strtr($a, $map)), mb_strtolower(strtr($b, $map)));
    };
    if (method_exists($pdo, 'createCollation')) {
        $pdo->createCollation('DE', $compare);
    } else {
        $pdo->sqliteCreateCollation('DE', $compare);
    }
}

/**
 * Schlüssel für vertrauliche Felder (32 Byte, kanban-data/secret.key, Rechte 0600).
 * Liegt bewusst nicht in der Datenbank und nicht in den Backup-Kopien.
 */
function secret_key(): ?string
{
    static $key = false;
    if ($key !== false) {
        return $key;
    }
    $key = null;
    if (!function_exists('sodium_crypto_secretbox')) {
        return null;
    }
    $file = rtrim(DATA_DIR, '/\\') . DIRECTORY_SEPARATOR . 'secret.key';
    if (is_file($file)) {
        $raw = (string)file_get_contents($file);
        if (strlen($raw) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            $key = $raw;
        }
        return $key;
    }
    $raw = sodium_crypto_secretbox_keygen();
    if (@file_put_contents($file, $raw, LOCK_EX) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        @chmod($file, 0600);
        $key = $raw;
    }
    return $key;
}

/** Wert verschlüsseln („enc:v1:“ + Base64). Ohne sodium/Schlüssel bleibt er unverändert. */
function secret_seal(string $plain): string
{
    $key = secret_key();
    if ($plain === '' || $key === null || strncmp($plain, 'enc:v1:', 7) === 0) {
        return $plain;
    }
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'enc:v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
}

/** Wert entschlüsseln; unverschlüsselte Altwerte kommen unverändert zurück. */
function secret_open(string $stored): string
{
    if (strncmp($stored, 'enc:v1:', 7) !== 0) {
        return $stored;
    }
    $key = secret_key();
    $raw = base64_decode(substr($stored, 7), true);
    if ($key === null || $raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return '';
    }
    $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
    return $plain === false ? '' : $plain;
}

/** Spalte bei Bedarf anlegen; true = gerade neu angelegt. */
function ensure_column(PDO $pdo, string $table, string $column, string $definition): bool
{
    static $done = [];
    $key = $table . '.' . $column;
    if (!empty($done[$key])) {
        return false;
    }
    $exists = false;
    foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $info) {
        if (isset($info['name']) && strcasecmp((string)$info['name'], $column) === 0) {
            $exists = true;
            break;
        }
    }
    if (!$exists) {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }
    $done[$key] = true;
    return !$exists;
}

function project_code_base(string $name): string
{
    $name = trim($name);
    $name = strtr($name, [
        'Ä' => 'AE', 'Ö' => 'OE', 'Ü' => 'UE',
        'ä' => 'AE', 'ö' => 'OE', 'ü' => 'UE', 'ß' => 'SS',
    ]);
    $code = strtoupper($name);
    $code = preg_replace('/[^A-Z0-9]/', '', $code) ?? '';
    if ($code === '') {
        return 'PRJ';
    }
    if (!preg_match('/^[A-Z]/', $code)) {
        $code = 'P' . $code;
    }
    $code = substr($code, 0, 4);
    return str_pad($code, 2, 'X');
}

function init_schema(PDO $pdo): void
{    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE COLLATE NOCASE,
    display_name TEXT NOT NULL,
    password_hash TEXT NOT NULL,
    color TEXT NOT NULL DEFAULT '#6264a7',
    email TEXT,
    notify_email INTEGER NOT NULL DEFAULT 1,
    is_admin INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    totp_secret TEXT NOT NULL DEFAULT '',
    totp_enabled INTEGER NOT NULL DEFAULT 0,
    totp_recovery TEXT NOT NULL DEFAULT '',
    totp_last_used INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL,
    ip TEXT NOT NULL,
    attempted_at INTEGER NOT NULL,
    success INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_login_attempts_user ON login_attempts(username, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip, attempted_at);
CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    short_code TEXT NOT NULL DEFAULT '',
    ticket_counter INTEGER NOT NULL DEFAULT 0,
    color TEXT NOT NULL DEFAULT '#6264a7',
    position INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS project_members (
    project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL,
    PRIMARY KEY (project_id, user_id)
);
CREATE TABLE IF NOT EXISTS buckets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL DEFAULT 1,
    name TEXT NOT NULL,
    color TEXT NOT NULL DEFAULT '#6264a7',
    position INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS tickets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL DEFAULT 1,
    ticket_number INTEGER NOT NULL DEFAULT 0,
    bucket_id INTEGER NOT NULL REFERENCES buckets(id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    summary TEXT NOT NULL DEFAULT '',
    priority TEXT NOT NULL DEFAULT 'normal',
    assignee_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    due_date TEXT,
    start_date TEXT,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    position INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS checklist_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    text TEXT NOT NULL,
    done INTEGER NOT NULL DEFAULT 0,
    done_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    done_at TEXT,
    position INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    text TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS sketches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    name TEXT NOT NULL DEFAULT 'Zeichnung',
    data TEXT NOT NULL,
    png BLOB,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS ticket_watchers (
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL,
    PRIMARY KEY (ticket_id, user_id)
);
CREATE TABLE IF NOT EXISTS ticket_ratings (
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    value INTEGER NOT NULL,
    impact INTEGER NOT NULL DEFAULT 3,
    criticality INTEGER NOT NULL,
    risk INTEGER NOT NULL,
    abstained INTEGER NOT NULL DEFAULT 0,
    updated_at TEXT NOT NULL,
    PRIMARY KEY (ticket_id, user_id)
);
CREATE TABLE IF NOT EXISTS ticket_files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name TEXT NOT NULL,
    stored_name TEXT NOT NULL,
    mime TEXT NOT NULL,
    size INTEGER NOT NULL,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS ticket_events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    kind TEXT NOT NULL,
    field TEXT,
    old_value TEXT,
    new_value TEXT,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS labels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL DEFAULT 1,
    name TEXT NOT NULL COLLATE NOCASE,
    color TEXT NOT NULL DEFAULT '#6264a7',
    created_at TEXT NOT NULL,
    UNIQUE (project_id, name)
);
CREATE TABLE IF NOT EXISTS ticket_labels (
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    label_id INTEGER NOT NULL REFERENCES labels(id) ON DELETE CASCADE,
    PRIMARY KEY (ticket_id, label_id)
);
CREATE TABLE IF NOT EXISTS ticket_dependencies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    depends_on_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL,
    UNIQUE (ticket_id, depends_on_id)
);
CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    ticket_id INTEGER REFERENCES tickets(id) ON DELETE CASCADE,
    actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    kind TEXT NOT NULL,
    text TEXT NOT NULL,
    is_read INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS board_filters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL DEFAULT 1,
    name TEXT NOT NULL,
    jql TEXT NOT NULL,
    position INTEGER NOT NULL DEFAULT 0,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS saved_searches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL DEFAULT 1,
    name TEXT NOT NULL,
    jql TEXT NOT NULL,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_tickets_bucket ON tickets(bucket_id, position);
CREATE INDEX IF NOT EXISTS idx_tickets_due ON tickets(due_date);
CREATE INDEX IF NOT EXISTS idx_checklist_ticket ON checklist_items(ticket_id, position);
CREATE INDEX IF NOT EXISTS idx_comments_ticket ON comments(ticket_id, created_at);
CREATE INDEX IF NOT EXISTS idx_sketches_ticket ON sketches(ticket_id, updated_at);
CREATE INDEX IF NOT EXISTS idx_watchers_user ON ticket_watchers(user_id);
CREATE INDEX IF NOT EXISTS idx_ratings_ticket ON ticket_ratings(ticket_id);
CREATE INDEX IF NOT EXISTS idx_files_ticket ON ticket_files(ticket_id, created_at);
CREATE INDEX IF NOT EXISTS idx_events_ticket ON ticket_events(ticket_id, created_at);
CREATE INDEX IF NOT EXISTS idx_ticket_labels_label ON ticket_labels(label_id);
CREATE INDEX IF NOT EXISTS idx_deps_ticket ON ticket_dependencies(ticket_id);
CREATE INDEX IF NOT EXISTS idx_deps_target ON ticket_dependencies(depends_on_id);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, is_read, id);
CREATE INDEX IF NOT EXISTS idx_board_filters_position ON board_filters(position, id);
CREATE INDEX IF NOT EXISTS idx_saved_searches_created ON saved_searches(created_at, id);
SQL);

    ensure_column($pdo, 'users', 'email', 'TEXT');
    ensure_column($pdo, 'users', 'notify_email', 'INTEGER NOT NULL DEFAULT 1');
    ensure_column($pdo, 'ticket_ratings', 'impact', 'INTEGER NOT NULL DEFAULT 3');
    ensure_column($pdo, 'users', 'calendar_token', 'TEXT');
    ensure_column($pdo, 'checklist_items', 'done_by', 'INTEGER REFERENCES users(id) ON DELETE SET NULL');
    ensure_column($pdo, 'checklist_items', 'done_at', 'TEXT');
    ensure_column($pdo, 'tickets', 'is_epic', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'tickets', 'epic_id', 'INTEGER REFERENCES tickets(id) ON DELETE SET NULL');
    ensure_column($pdo, 'tickets', 'summary', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'ticket_ratings', 'abstained', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'buckets', 'is_done', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'buckets', 'wip_limit', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'buckets', 'project_id', 'INTEGER NOT NULL DEFAULT 1');
    ensure_column($pdo, 'tickets', 'project_id', 'INTEGER NOT NULL DEFAULT 1');
    ensure_column($pdo, 'board_filters', 'project_id', 'INTEGER NOT NULL DEFAULT 1');
    ensure_column($pdo, 'saved_searches', 'project_id', 'INTEGER NOT NULL DEFAULT 1');
    ensure_column($pdo, 'projects', 'short_code', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'projects', 'ticket_counter', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'tickets', 'ticket_number', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'tickets', 'start_date', 'TEXT');
    // Aufgabentyp: task oder story (Epic läuft über is_epic).
    // parent_id stammt aus dem kurz eingeführten Unteraufgaben-Versuch (08.12.2026) und wird nicht mehr benutzt.
    ensure_column($pdo, 'tickets', 'issue_type', "TEXT NOT NULL DEFAULT 'task'");
    ensure_column($pdo, 'tickets', 'parent_id', 'INTEGER REFERENCES tickets(id) ON DELETE CASCADE');
    // Projektrechte: Rolle je Mitglied (admin/member), Ersteller des Projekts
    ensure_column($pdo, 'project_members', 'role', "TEXT NOT NULL DEFAULT 'member'");
    ensure_column($pdo, 'projects', 'created_by', 'INTEGER REFERENCES users(id) ON DELETE SET NULL');
    // Archiv: archivierte Aufgaben bleiben erhalten, erscheinen aber nur auf der Archivseite
    ensure_column($pdo, 'comments', 'edited_at', 'TEXT');
    $pdo->exec('CREATE TABLE IF NOT EXISTS push_subscriptions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        endpoint TEXT NOT NULL UNIQUE,
        p256dh TEXT NOT NULL,
        auth TEXT NOT NULL,
        user_agent TEXT,
        created_at TEXT NOT NULL,
        last_ok_at TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_push_user ON push_subscriptions(user_id)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS board_lanes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        name TEXT NOT NULL,
        jql TEXT NOT NULL,
        position INTEGER NOT NULL DEFAULT 0,
        created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_board_lanes_project ON board_lanes(project_id, position)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS ticket_key_aliases (
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        ticket_number INTEGER NOT NULL,
        ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
        created_at TEXT NOT NULL,
        PRIMARY KEY (project_id, ticket_number)
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS automation_rules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        name TEXT NOT NULL,
        enabled INTEGER NOT NULL DEFAULT 1,
        position INTEGER NOT NULL DEFAULT 0,
        trigger_json TEXT NOT NULL,
        conditions_json TEXT NOT NULL,
        actions_json TEXT NOT NULL,
        created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL,
        run_count INTEGER NOT NULL DEFAULT 0,
        last_run_at TEXT,
        last_error TEXT,
        last_scheduled TEXT
    )');
    ensure_column($pdo, 'automation_rules', 'match_mode', "TEXT NOT NULL DEFAULT 'all'");
    ensure_column($pdo, 'automation_rules', 'last_slot', 'TEXT');
    $pdo->exec('CREATE TABLE IF NOT EXISTS automation_log (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
        project_id INTEGER NOT NULL,
        ticket_id INTEGER REFERENCES tickets(id) ON DELETE SET NULL,
        ok INTEGER NOT NULL,
        message TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_automation_log_project ON automation_log(project_id, id)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS automation_mail_count (
        rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
        day TEXT NOT NULL,
        sent INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (rule_id, day)
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS automation_daily (
        rule_id INTEGER NOT NULL REFERENCES automation_rules(id) ON DELETE CASCADE,
        ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
        day TEXT NOT NULL,
        PRIMARY KEY (rule_id, ticket_id, day)
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS api_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        name TEXT NOT NULL,
        token_hash TEXT NOT NULL UNIQUE,
        prefix TEXT NOT NULL,
        scope TEXT NOT NULL DEFAULT \'read\',
        created_at TEXT NOT NULL,
        expires_at TEXT,
        last_used_at TEXT,
        last_used_ip TEXT,
        revoked_at TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_api_tokens_user ON api_tokens(user_id)');
    ensure_column($pdo, 'tickets', 'archived_at', 'TEXT');
    ensure_column($pdo, 'tickets', 'archived_by', 'INTEGER REFERENCES users(id) ON DELETE SET NULL');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tickets_archived ON tickets(project_id, archived_at)');
    ensure_column($pdo, 'comments', 'parent_id', 'INTEGER REFERENCES comments(id) ON DELETE CASCADE');
    $pdo->exec('CREATE TABLE IF NOT EXISTS comment_reactions (
        comment_id INTEGER NOT NULL REFERENCES comments(id) ON DELETE CASCADE,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        emoji TEXT NOT NULL,
        created_at TEXT NOT NULL,
        PRIMARY KEY (comment_id, user_id, emoji)
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS ticket_wiki_links (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL REFERENCES tickets(id) ON DELETE CASCADE,
        url TEXT NOT NULL,
        title TEXT NOT NULL DEFAULT \'\',
        created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
        created_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_ticket_wiki_ticket ON ticket_wiki_links(ticket_id)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS sprints (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        name TEXT NOT NULL,
        goal TEXT NOT NULL DEFAULT \'\',
        start_date TEXT,
        end_date TEXT,
        status TEXT NOT NULL DEFAULT \'planned\',
        created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
        created_at TEXT NOT NULL,
        started_at TEXT,
        completed_at TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sprints_project ON sprints(project_id, status)');
    ensure_column($pdo, 'projects', 'scrum_enabled', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'tickets', 'sprint_id', 'INTEGER REFERENCES sprints(id) ON DELETE SET NULL');
    // Aufgaben, die mit einem fremden Sprint in ein anderes Projekt verschoben wurden, zurück ins Backlog
    $pdo->exec('UPDATE tickets SET sprint_id = NULL WHERE sprint_id IS NOT NULL
        AND NOT EXISTS (SELECT 1 FROM sprints s WHERE s.id = tickets.sprint_id AND s.project_id = tickets.project_id)');
    ensure_column($pdo, 'projects', 'folio_space', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'automation_mail_count', 'ai', 'INTEGER NOT NULL DEFAULT 0');
    ensure_column($pdo, 'comments', 'deleted_at', 'TEXT');
    // Wiederholung: Regel, Spalte für die nächste Aufgabe und die Aufgabe davor
    ensure_column($pdo, 'tickets', 'repeat_rule', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'tickets', 'repeat_bucket_id', 'INTEGER REFERENCES buckets(id) ON DELETE SET NULL');
    ensure_column($pdo, 'tickets', 'repeat_from_id', 'INTEGER REFERENCES tickets(id) ON DELETE SET NULL');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tickets_repeat_from ON tickets(repeat_from_id)');
    // Formular ohne Konto: ein geheimer Link je Projekt; form_posts merkt sich einen Tag lang, was abgeschickt wurde
    $pdo->exec("CREATE TABLE IF NOT EXISTS project_forms (
        project_id INTEGER PRIMARY KEY REFERENCES projects(id) ON DELETE CASCADE,
        token TEXT NOT NULL UNIQUE,
        is_active INTEGER NOT NULL DEFAULT 1,
        title TEXT NOT NULL,
        intro TEXT NOT NULL DEFAULT '',
        need_email INTEGER NOT NULL DEFAULT 0,
        bucket_id INTEGER REFERENCES buckets(id) ON DELETE SET NULL,
        label_id INTEGER REFERENCES labels(id) ON DELETE SET NULL,
        assignee_id INTEGER REFERENCES users(id) ON DELETE SET NULL
    )");
    $pdo->exec('CREATE TABLE IF NOT EXISTS form_posts (
        project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
        nonce TEXT NOT NULL,
        network TEXT NOT NULL,
        ticket_key TEXT NOT NULL,
        created_at INTEGER NOT NULL,
        PRIMARY KEY (project_id, nonce)
    )');
    ensure_column($pdo, 'tickets', 'requester_name', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'tickets', 'requester_email', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'form_posts', 'ticket_id', 'INTEGER');
    ensure_column($pdo, 'form_posts', 'bytes', 'INTEGER NOT NULL DEFAULT 0');
    // Gespräch mit Anfragenden (inc/request.php); channel: '' intern, 'out' an sie, 'in' von ihnen
    $pdo->exec("CREATE TABLE IF NOT EXISTS ticket_requests (
        ticket_id INTEGER PRIMARY KEY REFERENCES tickets(id) ON DELETE CASCADE,
        token TEXT NOT NULL UNIQUE,
        title TEXT NOT NULL,
        text TEXT NOT NULL DEFAULT '',
        done_sent_at TEXT
    )");
    ensure_column($pdo, 'comments', 'channel', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'ticket_files', 'channel', "TEXT NOT NULL DEFAULT ''");
    ensure_column($pdo, 'project_forms', 'done_mail', 'INTEGER NOT NULL DEFAULT 1');
    // Anfragen von vor 1.59 bekommen ihre Seite nachträglich: mit dem ersten Titel; was schon erledigt ist, löst keine E-Mail mehr aus
    $oldRequests = $pdo->query("SELECT t.id, b.is_done, COALESCE((SELECT e.old_value FROM ticket_events e
                WHERE e.ticket_id = t.id AND e.kind = 'update' AND e.field = 'title' ORDER BY e.id LIMIT 1), t.title) AS title
            FROM tickets t JOIN buckets b ON b.id = t.bucket_id
            WHERE t.requester_name <> '' AND NOT EXISTS (SELECT 1 FROM ticket_requests r WHERE r.ticket_id = t.id)")->fetchAll();
    $addRequest = $pdo->prepare('INSERT INTO ticket_requests (ticket_id, token, title, done_sent_at) VALUES (?, ?, ?, ?)');
    foreach ($oldRequests as $row) {
        $addRequest->execute([$row['id'], bin2hex(random_bytes(16)), $row['title'], (int)$row['is_done'] === 1 ? date('Y-m-d H:i:s') : null]);
    }
    // Papierkorb (inc/trash.php); deleted_children: IDs der Aufgaben, die ein gelöschtes Epic hatte
    ensure_column($pdo, 'tickets', 'deleted_at', 'TEXT');
    ensure_column($pdo, 'tickets', 'deleted_by', 'INTEGER REFERENCES users(id) ON DELETE SET NULL');
    ensure_column($pdo, 'tickets', 'deleted_children', "TEXT NOT NULL DEFAULT ''");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tickets_deleted ON tickets(deleted_at) WHERE deleted_at IS NOT NULL');
    // „Automatik“ eigens merken: user_id wird auch leer, wenn ein Konto gelöscht wird
    $newEventFlag = ensure_column($pdo, 'ticket_events', 'automated', 'INTEGER NOT NULL DEFAULT 0');
    $newCommentFlag = ensure_column($pdo, 'comments', 'automated', 'INTEGER NOT NULL DEFAULT 0');
    if ($newEventFlag || $newCommentFlag) {
        // Altbestand: ohne Person und (fast) gleichzeitig mit einem Automatik-Eintrag entstanden
        $times = "SELECT CAST(strftime('%s', a.created_at) AS INTEGER) FROM ticket_events a WHERE a.kind = 'automation'";
        foreach (['ticket_events', 'comments'] as $autoTable) {
            $sec = "CAST(strftime('%s', created_at) AS INTEGER)";
            $pdo->exec("UPDATE $autoTable SET automated = 1 WHERE user_id IS NULL
                AND ($sec IN ($times) OR $sec + 1 IN ($times) OR $sec - 1 IN ($times))");
        }
    }

    $schemaVersion = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($schemaVersion < 1) {
        $pdo->exec("INSERT INTO ticket_events (ticket_id, user_id, kind, created_at)
            SELECT t.id, t.created_by, 'created', t.created_at FROM tickets t
            WHERE NOT EXISTS (SELECT 1 FROM ticket_events e WHERE e.ticket_id = t.id)");
        $pdo->exec('PRAGMA user_version = 1');
        $schemaVersion = 1;
    }
    if ($schemaVersion < 2) {
        $hasDone = (int)$pdo->query('SELECT COUNT(*) FROM buckets WHERE is_done = 1')->fetchColumn();
        if ($hasDone === 0) {
            $pdo->exec("UPDATE buckets SET is_done = 1 WHERE name = 'Erledigt'");
        }
        $labelCount = (int)$pdo->query('SELECT COUNT(*) FROM labels')->fetchColumn();
        if ($labelCount === 0) {
            $now = date('Y-m-d H:i:s');
            $st = $pdo->prepare('INSERT INTO labels (name, color, created_at) VALUES (?, ?, ?)');
            $st->execute(['Wichtig', '#d13438', $now]);
            $st->execute(['Idee', '#8764b8', $now]);
            $st->execute(['Fehler', '#0f6cbd', $now]);
            $st->execute(['Doku', '#e3008c', $now]);
            $st->execute(['Wartet', '#ca5010', $now]);
        }
        $pdo->exec('PRAGMA user_version = 2');
        $schemaVersion = 2;
    }
    if ($schemaVersion < 3) {
        $limited = (int)$pdo->query('SELECT COUNT(*) FROM buckets WHERE wip_limit > 0')->fetchColumn();
        if ($limited === 0) {
            $pdo->exec("UPDATE buckets SET wip_limit = 6 WHERE name = 'To Do'");
            $pdo->exec("UPDATE buckets SET wip_limit = 3 WHERE name = 'In Arbeit'");
        }
        $pdo->exec('PRAGMA user_version = 3');
        $schemaVersion = 3;
    }
    if ($schemaVersion < 4) {
        $filterCount = (int)$pdo->query('SELECT COUNT(*) FROM board_filters')->fetchColumn();
        if ($filterCount === 0) {
            $now = date('Y-m-d H:i:s');
            $st = $pdo->prepare('INSERT INTO board_filters (name, jql, position, created_by, created_at, updated_at) VALUES (?, ?, ?, NULL, ?, ?)');
            $st->execute(['Meine Aufgaben', 'assignee = currentUser()', 10, $now, $now]);
            $st->execute(['Offene Aufgaben', 'status != "Erledigt"', 20, $now, $now]);
        }
        $pdo->exec('PRAGMA user_version = 4');
        $schemaVersion = 4;
    }
    if ($schemaVersion < 5) {
        $pdo->exec('PRAGMA user_version = 5');
    }
    if ($schemaVersion < 6) {
        $projectCount = (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($projectCount === 0) {
            $now = date('Y-m-d H:i:s');
            $st = $pdo->prepare('INSERT INTO projects (name, color, position, created_at) VALUES (?, ?, ?, ?)');
            $st->execute(['Allgemein', '#6264a7', 10, $now]);
            $defaultProjectId = (int)$pdo->lastInsertId();
        } else {
            $defaultProjectId = (int)$pdo->query('SELECT id FROM projects ORDER BY position, id LIMIT 1')->fetchColumn();
        }

        foreach (['buckets', 'tickets', 'board_filters', 'saved_searches'] as $table) {
            $st = $pdo->prepare('UPDATE ' . $table . ' SET project_id = ?');
            $st->execute([$defaultProjectId]);
        }

        $labelHasProject = false;
        foreach ($pdo->query('PRAGMA table_info(labels)')->fetchAll() as $info) {
            if (isset($info['name']) && strcasecmp((string)$info['name'], 'project_id') === 0) {
                $labelHasProject = true;
                break;
            }
        }
        if (!$labelHasProject) {
            $pdo->exec('PRAGMA foreign_keys = OFF');
            $pdo->beginTransaction();
            try {
                $pdo->exec("CREATE TABLE labels_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    project_id INTEGER NOT NULL DEFAULT 1,
                    name TEXT NOT NULL COLLATE NOCASE,
                    color TEXT NOT NULL DEFAULT '#6264a7',
                    created_at TEXT NOT NULL,
                    UNIQUE (project_id, name)
                )");
                $st = $pdo->prepare('INSERT INTO labels_new (id, project_id, name, color, created_at)
                    SELECT id, ?, name, color, created_at FROM labels');
                $st->execute([$defaultProjectId]);
                $pdo->exec('DROP TABLE labels');
                $pdo->exec('ALTER TABLE labels_new RENAME TO labels');
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                $pdo->exec('PRAGMA foreign_keys = ON');
                throw $e;
            }
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_buckets_project ON buckets(project_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tickets_project ON tickets(project_id, bucket_id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_labels_project ON labels(project_id, name)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_board_filters_project ON board_filters(project_id, position)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_saved_searches_project ON saved_searches(project_id, created_at)');
        $pdo->exec('PRAGMA user_version = 6');
    }
    if ($schemaVersion < 7) {
        $projects = $pdo->query('SELECT id, name, short_code FROM projects ORDER BY position, id')->fetchAll();
        $used = [];
        foreach ($projects as $project) {
            $code = strtoupper(trim((string)($project['short_code'] ?? '')));
            if ($code !== '') {
                $used[$code] = true;
            }
        }
        foreach ($projects as $project) {
            $code = strtoupper(trim((string)($project['short_code'] ?? '')));
            if ($code !== '') {
                continue;
            }
            $base = project_code_base((string)$project['name']);
            $code = $base;
            $suffix = 2;
            while (isset($used[$code])) {
                $code = $base . $suffix;
                $suffix++;
            }
            $used[$code] = true;
            $st = $pdo->prepare('UPDATE projects SET short_code = ? WHERE id = ?');
            $st->execute([$code, (int)$project['id']]);
        }
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_projects_short_code ON projects(short_code COLLATE NOCASE)');
        $pdo->exec('PRAGMA user_version = 7');
    }
    if ($schemaVersion < 8) {
        $defaultProjectId = (int)$pdo->query('SELECT id FROM projects ORDER BY id LIMIT 1')->fetchColumn();
        foreach ($pdo->query('SELECT id FROM projects ORDER BY id')->fetchAll() as $project) {
            $pid = (int)$project['id'];
            if ($pid === $defaultProjectId) {
                $pdo->prepare('UPDATE tickets SET ticket_number = id WHERE project_id = ?')->execute([$pid]);
            } else {
                $st = $pdo->prepare('SELECT id FROM tickets WHERE project_id = ? ORDER BY id');
                $st->execute([$pid]);
                $number = 0;
                $up = $pdo->prepare('UPDATE tickets SET ticket_number = ? WHERE id = ?');
                foreach ($st->fetchAll() as $ticket) {
                    $number++;
                    $up->execute([$number, (int)$ticket['id']]);
                }
            }
            $counter = $pdo->prepare('UPDATE projects SET ticket_counter =
                (SELECT COALESCE(MAX(ticket_number), 0) FROM tickets WHERE project_id = ?) WHERE id = ?');
            $counter->execute([$pid, $pid]);
        }
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_tickets_project_number ON tickets(project_id, ticket_number)');
        $pdo->exec('PRAGMA user_version = 8');
    }
    if ($schemaVersion < 9) {
        $now = date('Y-m-d H:i:s');
        $pdo->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, created_at)
            SELECT x.project_id, x.user_id, ?
            FROM (
                SELECT project_id, assignee_id AS user_id FROM tickets WHERE assignee_id IS NOT NULL
                UNION
                SELECT project_id, created_by AS user_id FROM tickets WHERE created_by IS NOT NULL
                UNION
                SELECT t.project_id, w.user_id FROM ticket_watchers w JOIN tickets t ON t.id = w.ticket_id
            ) x
            JOIN users u ON u.id = x.user_id
            WHERE u.is_active = 1')->execute([$now]);
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_project_members_user ON project_members(user_id)');
        $pdo->exec('PRAGMA user_version = 9');
    }
    if ($schemaVersion < 10) {
        $pdo->exec('PRAGMA user_version = 10');
    }
    if ($schemaVersion < 11) {
        // Bugs und Unteraufgaben gibt es nicht mehr: Reste werden normale Aufgaben ohne Eltern-Karte
        $pdo->exec("UPDATE tickets SET issue_type = 'task' WHERE issue_type NOT IN ('task', 'story')");
        $pdo->exec('UPDATE tickets SET parent_id = NULL WHERE parent_id IS NOT NULL');
        $pdo->exec('DROP INDEX IF EXISTS idx_tickets_parent');
        $pdo->exec('PRAGMA user_version = 11');
    }
    if ($schemaVersion < 12) {
        ensure_column($pdo, 'users', 'totp_secret', "TEXT NOT NULL DEFAULT ''");
        ensure_column($pdo, 'users', 'totp_enabled', 'INTEGER NOT NULL DEFAULT 0');
        ensure_column($pdo, 'users', 'totp_recovery', "TEXT NOT NULL DEFAULT ''");
        ensure_column($pdo, 'users', 'totp_last_used', 'INTEGER NOT NULL DEFAULT 0');
        $pdo->exec('PRAGMA user_version = 12');
    }
    if ($schemaVersion < 13) {
        // Volltextsuche: ein Eintrag je Aufgabe (rowid = tickets.id), Umlaute werden ignoriert („uber“ findet „über“)
        $pdo->exec("CREATE VIRTUAL TABLE IF NOT EXISTS tickets_fts USING fts5(title, body, extra, tokenize = 'unicode61 remove_diacritics 1')");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_tickets_ai AFTER INSERT ON tickets BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_tickets_au AFTER UPDATE OF title, description, summary ON tickets BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_tickets_ad AFTER DELETE ON tickets BEGIN
            DELETE FROM tickets_fts WHERE rowid = OLD.id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_c_ai AFTER INSERT ON comments BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.ticket_id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_c_au AFTER UPDATE OF text ON comments BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.ticket_id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_c_ad AFTER DELETE ON comments BEGIN
            DELETE FROM tickets_fts WHERE rowid = OLD.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = OLD.ticket_id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_cl_ai AFTER INSERT ON checklist_items BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.ticket_id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_cl_au AFTER UPDATE OF text ON checklist_items BEGIN
            DELETE FROM tickets_fts WHERE rowid = NEW.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = NEW.ticket_id;
        END");
        $pdo->exec("CREATE TRIGGER IF NOT EXISTS fts_cl_ad AFTER DELETE ON checklist_items BEGIN
            DELETE FROM tickets_fts WHERE rowid = OLD.ticket_id;
            INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t WHERE t.id = OLD.ticket_id;
        END");
        $pdo->exec('DELETE FROM tickets_fts');
        $pdo->exec("INSERT INTO tickets_fts (rowid, title, body, extra)
            SELECT t.id, t.title, COALESCE(t.description, '') || ' ' || COALESCE(t.summary, ''),
                COALESCE((SELECT group_concat(c.text, ' ') FROM comments c WHERE c.ticket_id = t.id), '') || ' ' ||
                COALESCE((SELECT group_concat(ci.text, ' ') FROM checklist_items ci WHERE ci.ticket_id = t.id), '')
            FROM tickets t");
        $pdo->exec('PRAGMA user_version = 13');
    }
    if ($schemaVersion < 14 && secret_key() !== null) {
        // 2FA-Geheimnisse verschlüsseln (bestehende Klartext-Werte einmalig umstellen)
        $rows = $pdo->query("SELECT id, totp_secret FROM users WHERE totp_secret <> '' AND totp_secret NOT LIKE 'enc:v1:%'")->fetchAll();
        $up = $pdo->prepare('UPDATE users SET totp_secret = ? WHERE id = ?');
        $allSealed = true;
        foreach ($rows as $row) {
            $plain = (string)$row['totp_secret'];
            $sealed = secret_seal($plain);
            // nur speichern, wenn die Rückrichtung exakt stimmt – sonst Klartext lassen (kein Aussperren)
            if ($sealed !== $plain && secret_open($sealed) === $plain) {
                $up->execute([$sealed, (int)$row['id']]);
            } else {
                $allSealed = false;
            }
        }
        if ($allSealed) {
            $pdo->exec('PRAGMA user_version = 14');
        }
    }

    $count = (int)$pdo->query('SELECT COUNT(*) FROM buckets')->fetchColumn();
    if ($count === 0) {
        $defaultProjectId = (int)$pdo->query('SELECT id FROM projects ORDER BY position, id LIMIT 1')->fetchColumn();
        if ($defaultProjectId > 0) {
            $st = $pdo->prepare('INSERT INTO buckets (project_id, name, color, position, is_done, wip_limit) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([$defaultProjectId, 'Backlog', '#8a8886', 10, 0, 0]);
            $st->execute([$defaultProjectId, 'To Do', '#0f6cbd', 20, 0, 6]);
            $st->execute([$defaultProjectId, 'In Arbeit', '#ca5010', 30, 0, 3]);
            $st->execute([$defaultProjectId, 'Erledigt', '#107c10', 40, 1, 0]);
        }
    }
}
