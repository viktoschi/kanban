<?php
/** @var array $user */
/** @var bool $inTrash */
/** @var array $trashRows */
/** @var array $awayRows aus put_away_tickets(): Archiv oder Papierkorb */
?>
<div data-part="archive">
  <div class="chip-bar">
    <a class="chip<?= $inTrash ? '' : ' active' ?>" href="<?= h(project_url('archive')) ?>">Archiv</a>
    <a class="chip<?= $inTrash ? ' active' : '' ?>" href="<?= h(project_url('archive', ['filter' => 'trash'])) ?>">Papierkorb<?php if ($trashRows): ?> <span class="chip-count"><?= count($trashRows) ?></span><?php endif; ?></a>
    <span class="grow"></span>
    <?php if ($inTrash && $trashRows && is_project_admin($user, current_project_id())): ?>
      <button type="button" class="btn small ghost" data-away="empty" data-count="<?= count($trashRows) ?>"><?= icon('trash') ?><span>Papierkorb leeren</span></button>
    <?php endif; ?>
  </div>
  <?php if (!$awayRows): ?>
    <p class="page-empty"><?= $inTrash ? 'Der Papierkorb ist leer. Gelöschte Aufgaben liegen hier ' . TRASH_DAYS . ' Tage und lassen sich so lange zurückholen.' : 'Das Archiv ist leer. Hierher kommt, was vom Board verschwinden, aber erhalten bleiben soll.' ?></p>
  <?php else: ?>
    <p class="muted"><?= $inTrash ? 'Gelöschte Aufgaben bleiben hier ' . TRASH_DAYS . ' Tage mit Kommentaren und Dateien. Danach sind sie endgültig weg.' : 'Archivierte Aufgaben fehlen auf dem Board, in Liste und Kalender, bleiben aber erhalten.' ?></p>
    <div class="card-panel archive-list">
      <?php foreach ($awayRows as $row): ?>
        <?php
        $rowId = (int)$row['id'];
        $rowKey = ticket_key($rowId, (int)$row['project_id']);
        $mayDelete = may_delete_ticket($user, $row);
        $deleteLabel = $inTrash ? 'Endgültig löschen' : 'Löschen';
        $daysLeft = max(1, TRASH_DAYS - intdiv(time() - strtotime($row['away_at']), 86400));
        ?>
        <div class="archive-row" data-id="<?= $rowId ?>" data-key="<?= h($rowKey) ?>">
          <div class="archive-main">
            <span class="archive-key"><?= h($rowKey) ?></span>
            <?php if ((int)$row['is_epic'] === 1): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php else: ?><?= issue_type_icon((string)$row['issue_type']) ?><?php endif; ?>
            <?php if ($inTrash): ?>
              <span class="archive-title"><?= h($row['title']) ?></span>
            <?php else: ?>
              <a class="archive-title" data-open="<?= $rowId ?>" data-project="<?= (int)$row['project_id'] ?>" href="<?= h(ticket_url($rowId, (int)$row['project_id'])) ?>"><?= h($row['title']) ?></a>
            <?php endif; ?>
            <span class="status-pill" style="--c:<?= h($row['bucket_color']) ?>"><?= h($row['bucket_name']) ?></span>
          </div>
          <div class="archive-meta muted"><?= $inTrash ? 'Gelöscht' : 'Archiviert' ?> <?= h(fmt_datetime($row['away_at'])) ?><?= $row['away_by'] ? ' von ' . h($row['away_by']) : '' ?><?= $inTrash ? ' · noch ' . $daysLeft . ($daysLeft === 1 ? ' Tag' : ' Tage') : '' ?></div>
          <div class="archive-actions">
            <button type="button" class="btn small" data-away="<?= $inTrash ? 'undelete' : 'restore' ?>">Zurückholen</button>
            <?php if ($mayDelete): ?>
              <button type="button" class="icon-btn" data-away="<?= $inTrash ? 'purge' : 'delete' ?>" title="<?= $deleteLabel ?>" aria-label="<?= h($rowKey) . ' ' . $deleteLabel ?>"><?= icon('trash') ?></button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
