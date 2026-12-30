<?php
declare(strict_types=1);

/* Kopien von Aufgaben: „Duplizieren“ und die nächste Aufgabe einer Wiederholung */

/** Aufgabe mit dem, was eine Kopie von ihr noch übernehmen kann: aktive Person, offenes Epic, nicht abgeschlossener Sprint */
function ticket_to_copy(int $id): ?array
{
    $st = db()->prepare("SELECT t.*, b.is_done,
            (SELECT u.id FROM users u WHERE u.id = t.assignee_id AND u.is_active = 1) AS copy_assignee_id,
            (SELECT e.id FROM tickets e WHERE e.id = t.epic_id AND e.archived_at IS NULL) AS copy_epic_id,
            (SELECT s.id FROM sprints s WHERE s.id = t.sprint_id AND s.status <> 'done') AS copy_sprint_id
        FROM tickets t JOIN buckets b ON b.id = t.bucket_id WHERE t.id = ? AND t.deleted_at IS NULL");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** Neue Aufgabe mit Texten, Angaben, Labels, offener Checkliste und Weblinks der alten; $fields ist, was anders sein soll. Gehört in eine Transaktion. */
function ticket_copy_insert(array $ticket, int $bucketId, array $fields): int
{
    $pdo = db();
    $id = (int)$ticket['id'];
    $now = date('Y-m-d H:i:s');
    $newId = ticket_insert((int)$ticket['project_id'], $bucketId, $fields + [
        'title' => $ticket['title'], 'description' => $ticket['description'], 'summary' => $ticket['summary'],
        'priority' => $ticket['priority'], 'issue_type' => $ticket['issue_type'],
        'assignee_id' => $ticket['copy_assignee_id'], 'epic_id' => $ticket['copy_epic_id'],
    ]);
    $pdo->prepare('INSERT INTO ticket_labels (ticket_id, label_id) SELECT ?, label_id FROM ticket_labels WHERE ticket_id = ?')->execute([$newId, $id]);
    $pdo->prepare('INSERT INTO checklist_items (ticket_id, text, position, created_at) SELECT ?, text, position, ? FROM checklist_items WHERE ticket_id = ? ORDER BY position, id')->execute([$newId, $now, $id]);
    $pdo->prepare('INSERT INTO ticket_wiki_links (ticket_id, url, title, created_by, created_at) SELECT ?, url, title, created_by, ? FROM ticket_wiki_links WHERE ticket_id = ? ORDER BY id')->execute([$newId, $now, $id]);
    return $newId;
}

/**
 * Duplizieren, auch mit Dateien und Zeichnungen. Nicht dabei sind Kommentare, Verlauf, Bewertungen, Abhängigkeiten,
 * Wiederholung, Anfragende und die Aufgaben eines Epics.
 */
function ticket_copy(int $id, int $userId): int
{
    $pdo = db();
    $ticket = ticket_to_copy($id) ?? throw new InvalidArgumentException('Aufgabe nicht gefunden.');
    $projectId = (int)$ticket['project_id'];
    $bucketId = open_bucket($projectId, (int)$ticket['bucket_id']);
    $fields = [
        'title' => mb_substr((string)$ticket['title'], 0, 192) . ' (Kopie)', 'is_epic' => $ticket['is_epic'], 'created_by' => $userId,
        'start_date' => $ticket['start_date'], 'due_date' => $ticket['due_date'],
    ];
    if ($ticket['sprint_id'] === null || $ticket['copy_sprint_id'] !== null) {
        $fields['sprint_id'] = $ticket['copy_sprint_id']; // sonst kommt sie in den laufenden Sprint
    }

    // Dateien vorher kopieren: Das kann dauern, und so lange soll niemand mit dem Speichern warten
    $oldDir = file_storage_dir($id);
    $newDir = DATA_DIR . '/files/kopie-' . bin2hex(random_bytes(8));
    $files = [];
    try {
        foreach (array_reverse(ticket_files($id)) as $file) {
            $from = $oldDir . '/' . $file['stored_name'];
            if (!is_file($from)) {
                continue;
            }
            $file['copy_name'] = bin2hex(random_bytes(16)) . '.bin';
            $to = $newDir . '/' . $file['copy_name'];
            if ((!is_dir($newDir) && !@mkdir($newDir, 0775, true)) || !@copy($from, $to)) {
                throw new RuntimeException('Datei ' . $file['id'] . ' lässt sich nicht kopieren');
            }
            if (is_file(image_thumb_path($from))) {
                @copy(image_thumb_path($from), image_thumb_path($to));
            }
            $files[] = $file;
        }

        $pdo->beginTransaction();
        $newId = ticket_copy_insert($ticket, $bucketId, $fields);
        $now = date('Y-m-d H:i:s');
        if ($bucketId === (int)$ticket['bucket_id']) {
            // gleich unter die alte: gleiche Stelle, höhere ID
            $pdo->prepare('UPDATE tickets SET position = ? WHERE id = ?')->execute([$ticket['position'], $newId]);
        }
        $addFile = $pdo->prepare('INSERT INTO ticket_files (ticket_id, user_id, name, stored_name, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $links = [];
        foreach ($files as $file) {
            $addFile->execute([$newId, $userId, $file['name'], $file['copy_name'], $file['mime'], $file['size'], $now]);
            $links['(file.php?id=' . $file['id'] . ')'] = '(file.php?id=' . $pdo->lastInsertId() . ')';
        }
        $summary = strtr((string)$ticket['summary'], $links);
        if ($summary !== $ticket['summary']) {
            // Bilder in der Beschreibung kommen aus den eigenen Dateien
            $pdo->prepare('UPDATE tickets SET summary = ? WHERE id = ?')->execute([$summary, $newId]);
        }
        $pdo->prepare('INSERT INTO sketches (ticket_id, name, data, png, created_by, created_at, updated_at)
            SELECT ?, name, data, png, ?, ?, ? FROM sketches WHERE ticket_id = ? ORDER BY updated_at, id')->execute([$newId, $userId, $now, $now, $id]);
        if ($files) {
            if (!rename($newDir, file_storage_dir($newId))) {
                throw new RuntimeException('Ordner für die Dateien lässt sich nicht anlegen');
            }
            $newDir = file_storage_dir($newId);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        remove_tree($newDir);
        throw $e;
    }

    add_watcher($newId, $userId);
    ticket_event_log($newId, $userId, 'created', 'copy', null, ticket_key($id, $projectId));
    $assigneeId = (int)$ticket['copy_assignee_id'];
    if ($assigneeId > 0) {
        add_watcher($newId, $assigneeId);
        if ($assigneeId !== $userId) {
            notify_ticket_event($newId, $userId, 'created', (int)$ticket['is_epic'] === 1 ? 'Das Epic wurde erstellt und dir zugewiesen.' : 'Die Aufgabe wurde erstellt und dir zugewiesen.');
        }
    }
    return $newId;
}
