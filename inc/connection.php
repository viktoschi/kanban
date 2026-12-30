<?php
declare(strict_types=1);

/*
 * Verbindung zu SQLite, auf die sich mehrere zugleich verlassen können.
 *
 * SQLite lässt immer nur einen schreiben, die anderen stellen sich an. Das Anstellen klappt aber nur, wenn die eigene
 * Verbindung nicht selbst noch mitten im Lesen ist: Hat inzwischen jemand anderes geschrieben, kommt sonst ohne jedes
 * Warten „database is locked“. Deshalb
 *  - nimmt eine Transaktion die Schreibsperre gleich am Anfang (BEGIN IMMEDIATE) statt erst beim ersten Schreiben,
 *  - schließt jedes Schreiben vorher die angefangenen Abfragen dieser Verbindung. Wer danach darin weiterlesen will,
 *    bekommt einen Fehler statt halber Ergebnisse; wer beim Durchgehen schreibt, holt vorher alles mit fetchAll().
 */

const DB_WAIT_SECONDS = 15;

/** Was Verbindung und Abfragen voneinander wissen müssen */
final class DbLock
{
    /** Eine Transaktion läuft, die Schreibsperre gehört uns */
    public bool $held = false;

    /** @var WeakMap<DbStatement, true> Abfragen, aus denen vielleicht noch gelesen wird */
    public WeakMap $reading;

    public function __construct()
    {
        $this->reading = new WeakMap();
    }

    public function stopReading(): void
    {
        if ($this->held) {
            return; // in der eigenen Transaktion kann nichts veralten
        }
        foreach ($this->reading as $statement => $_) {
            $statement->stop();
        }
        $this->reading = new WeakMap();
    }
}

final class DbStatement extends PDOStatement
{
    private bool $stopped = false;

    protected function __construct(private DbLock $lock)
    {
    }

    public function execute(?array $params = null): bool
    {
        $this->stopped = false;
        if (preg_match('/^\s*(?:INSERT|UPDATE|DELETE|REPLACE)\b/i', $this->queryString) === 1) {
            $this->lock->stopReading();
        } else {
            $this->lock->reading[$this] = true;
        }
        return parent::execute($params);
    }

    public function stop(): void
    {
        $this->closeCursor();
        $this->stopped = true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        $this->check();
        return parent::fetch($mode, $cursorOrientation, $cursorOffset);
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $this->check();
        return parent::fetchColumn($column);
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        $this->check();
        return parent::fetchAll($mode, ...$args);
    }

    private function check(): void
    {
        if ($this->stopped) {
            throw new LogicException('Zwischen Abfragen und Lesen wurde geschrieben: ' . mb_substr($this->queryString, 0, 200));
        }
    }
}

trait DbConnection
{
    private DbLock $lock;

    public function __construct(string $file)
    {
        parent::__construct('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->lock = new DbLock();
        $this->setAttribute(PDO::ATTR_STATEMENT_CLASS, [DbStatement::class, [$this->lock]]);
        parent::exec('PRAGMA busy_timeout = ' . DB_WAIT_SECONDS * 1000);
        parent::exec('PRAGMA journal_mode = WAL');
        // Bei WAL sicher und viel schneller: Nicht jedes Speichern wartet auf die Festplatte, die Sperre ist gleich wieder frei
        parent::exec('PRAGMA synchronous = NORMAL');
        parent::exec('PRAGMA foreign_keys = ON');
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $statement = $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$fetchModeArgs);
        $this->lock->reading[$statement] = true;
        return $statement;
    }

    public function exec(string $statement): int|false
    {
        $this->lock->stopReading();
        return parent::exec($statement);
    }

    public function beginTransaction(): bool
    {
        if ($this->lock->held) {
            throw new PDOException('Es läuft schon eine Transaktion.');
        }
        $this->lock->stopReading();
        parent::exec('BEGIN IMMEDIATE');
        return $this->lock->held = true;
    }

    public function commit(): bool
    {
        parent::exec('COMMIT');
        $this->lock->held = false;
        return true;
    }

    public function rollBack(): bool
    {
        $this->lock->held = false;
        try {
            parent::exec('ROLLBACK');
        } catch (PDOException) {
            // Nach manchen Fehlern hat SQLite schon selbst zurückgenommen
        }
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->lock->held;
    }
}

// Ab PHP 8.4 gibt es eine eigene Klasse für SQLite
if (class_exists('Pdo\\Sqlite')) {
    final class Db extends Pdo\Sqlite
    {
        use DbConnection;
    }
} else {
    final class Db extends PDO
    {
        use DbConnection;
    }
}
