<?php
declare(strict_types=1);

/*
 * Papierkorb: Eine gelöschte Aufgabe bleibt TRASH_DAYS Tage mit Kommentaren und Dateien erhalten und lässt sich zurückholen.
 * Sie gilt so lange auch als archiviert. Wo Archiviertes fehlt (Board, Liste, Kalender, Zahlen …), fehlt sie deshalb von selbst;
 * sind beide Zeiten gleich, lag sie vorher nicht im Archiv.
 */
const TRASH_DAYS = 30;

/** Bedingung für Einträge n im Briefkasten: Was zu einer gelöschten Aufgabe gehört, bleibt bis zum Zurückholen weg */
const NOTES_NOT_IN_TRASH = 'NOT EXISTS (SELECT 1 FROM tickets gone WHERE gone.id = n.ticket_id AND gone.deleted_at IS NOT NULL)';

/** Löschen dürfen die Person, die eine Aufgabe angelegt hat, und Projekt-Admins */
function may_delete_ticket(array $user, array $ticket): bool
{
    return (int)$ticket['created_by'] === (int)$user['id'] || is_project_admin($user, (int)$ticket['project_id']);
}

function ticket_in_trash(int $ticketId): bool
{
    $st = db()->prepare('SELECT 1 FROM tickets WHERE id = ? AND deleted_at IS NOT NULL');
    $st->execute([$ticketId]);
    return (bool)$st->fetchColumn();
}

/** Archiv oder Papierkorb eines Projekts, zuletzt Weggelegtes oben */
function put_away_tickets(int $projectId, bool $trash): array
{
    $how = $trash ? 'deleted' : 'archived';
    $st = db()->prepare("SELECT t.id, t.project_id, t.title, t.is_epic, t.issue_type, t.created_by, t.{$how}_at AS away_at,
            b.name AS bucket_name, b.color AS bucket_color, u.display_name AS away_by
        FROM tickets t
        JOIN buckets b ON b.id = t.bucket_id
        LEFT JOIN users u ON u.id = t.{$how}_by
        WHERE t.project_id = ? AND t.{$how}_at IS NOT NULL" . ($trash ? '' : ' AND t.deleted_at IS NULL') . '
        ORDER BY away_at DESC, t.id DESC');
    $st->execute([$projectId]);
    return $st->fetchAll();
}

/** Aufgaben in den Papierkorb legen. Ein Epic gibt seine Aufgaben frei und merkt sich, welche es waren. */
function trash_put(array $ids, int $userId): int
{
    $pdo = db();
    $now = date('Y-m-d H:i:s');
    $put = $pdo->prepare("UPDATE tickets SET deleted_at = ?, deleted_by = ?, archived_at = COALESCE(archived_at, ?), updated_at = ?,
            deleted_children = COALESCE((SELECT group_concat(c.id) FROM tickets c WHERE c.epic_id = tickets.id), '')
        WHERE id = ? AND deleted_at IS NULL");
    $release = $pdo->prepare('UPDATE tickets SET epic_id = NULL WHERE epic_id = ?');
    $count = 0;
    $pdo->beginTransaction();
    try {
        foreach ($ids as $id) {
            $put->execute([$now, $userId, $now, $now, $id]);
            if ($put->rowCount() > 0) {
                $release->execute([$id]);
                ticket_event_log((int)$id, $userId, 'deleted');
                $count++;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $count;
}

/** Zurück an den alten Platz, auf dem Board oder im Archiv. Ein Epic bekommt seine Aufgaben wieder, soweit sie noch keins haben. */
function trash_restore(array $ids, int $userId): int
{
    $pdo = db();
    $read = $pdo->prepare('SELECT project_id, deleted_children FROM tickets WHERE id = ? AND deleted_at IS NOT NULL');
    $restore = $pdo->prepare("UPDATE tickets SET archived_at = CASE WHEN archived_at = deleted_at THEN NULL ELSE archived_at END,
            deleted_at = NULL, deleted_by = NULL, deleted_children = '', updated_at = ? WHERE id = ?");
    $adopt = $pdo->prepare('UPDATE tickets SET epic_id = ? WHERE id = ? AND epic_id IS NULL AND is_epic = 0 AND project_id = ?');
    $count = 0;
    $pdo->beginTransaction();
    try {
        foreach ($ids as $id) {
            $read->execute([$id]);
            $ticket = $read->fetch();
            if (!$ticket) {
                continue;
            }
            $restore->execute([date('Y-m-d H:i:s'), $id]);
            foreach (array_filter(explode(',', $ticket['deleted_children'])) as $childId) {
                $adopt->execute([$id, $childId, $ticket['project_id']]);
            }
            ticket_event_log((int)$id, $userId, 'undeleted');
            $count++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $count;
}

/** Endgültig löschen, mit Kommentaren und Dateien; nur was schon im Papierkorb liegt */
function trash_purge(array $ids): int
{
    $pdo = db();
    $st = $pdo->prepare('DELETE FROM tickets WHERE id = ? AND deleted_at IS NOT NULL');
    $gone = [];
    $pdo->beginTransaction();
    try {
        foreach ($ids as $id) {
            $st->execute([$id]);
            if ($st->rowCount() > 0) {
                $gone[] = (int)$id;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    // Dateien erst löschen, wenn die Datenbank sicher geändert ist
    foreach ($gone as $id) {
        remove_tree(file_storage_dir($id));
    }
    return count($gone);
}

/** Aus allen Projekten entfernen, was seine Zeit im Papierkorb abgesessen hat */
function trash_clean(): int
{
    $st = db()->prepare('SELECT id FROM tickets WHERE deleted_at < ?');
    $st->execute([date('Y-m-d H:i:s', strtotime('-' . TRASH_DAYS . ' days'))]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    return $ids ? trash_purge($ids) : 0;
}
