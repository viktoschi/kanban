<?php
/** @var array $user */
/** @var array $archiveRows */
$archiveProjectId = current_project_id();
$canPurgeAll = is_project_admin($user, $archiveProjectId);
?>
<div class="page-toolbar">
  <p class="muted">Archivierte Aufgaben sind vom Board, aus Suche und Kalender verschwunden, aber nicht gelöscht. Hier holst du sie zurück. Endgültig löschen dürfen die Person, die die Aufgabe angelegt hat, und Projekt-Admins.</p>
</div>

<?php if (!$archiveRows): ?>
  <div class="card-panel"><p class="muted">Das Archiv ist leer.</p></div>
<?php else: ?>
  <div class="card-panel archive-list">
    <?php foreach ($archiveRows as $row): ?>
      <?php
      $rowId = (int)$row['id'];
      $canPurge = $canPurgeAll || ((int)($row['created_by'] ?? 0) === (int)$user['id']);
      ?>
      <div class="archive-row" data-archive-row="<?= $rowId ?>">
        <div class="archive-main">
          <span class="archive-key"><?= h(ticket_key($rowId, (int)$row['project_id'])) ?></span>
          <?php if ((int)$row['is_epic'] === 1): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php else: ?><?= issue_type_icon((string)($row['issue_type'] ?? 'task')) ?><?php endif; ?>
          <a class="archive-title" data-open="<?= $rowId ?>" data-project="<?= (int)$row['project_id'] ?>" href="<?= h(ticket_url($rowId, (int)$row['project_id'])) ?>"><?= h($row['title']) ?></a>
          <span class="status-pill" style="--c:<?= h($row['bucket_color']) ?>"><?= h($row['bucket_name']) ?></span>
        </div>
        <div class="archive-meta muted">Archiviert <?= h(fmt_datetime($row['archived_at'])) ?><?= $row['archived_by_name'] ? ' von ' . h($row['archived_by_name']) : '' ?></div>
        <div class="archive-actions">
          <button type="button" class="btn small" data-archive-restore="<?= $rowId ?>">Zurückholen</button>
          <?php if ($canPurge): ?>
            <button type="button" class="btn small danger ghost" data-archive-purge="<?= $rowId ?>">Endgültig löschen</button>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
