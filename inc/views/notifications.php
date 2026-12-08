<?php
/** @var array $notifications */
/** @var array $unreadNotificationIds */
?>
<div class="page-toolbar">
  <p class="muted">Erwähnungen, Kommentare und Änderungen an Aufgaben, die du beobachtest. Beim Öffnen dieses Briefkastens gelten die Einträge als gelesen.</p>
</div>

<?php if (!$notifications): ?>
  <div class="card-panel notification-empty">
    <p class="muted">Dein Briefkasten ist leer. Sobald dich jemand mit <strong>@username</strong> erwähnt oder jemand eine Aufgabe kommentiert, die du beobachtest, erscheint es hier.</p>
  </div>
<?php else: ?>
  <ul class="notification-list">
    <?php foreach ($notifications as $note): ?>
      <?php
      $unread = isset($unreadNotificationIds[(int)$note['id']]);
      $noteKey = $note['ticket_id'] !== null ? ticket_key((int)$note['ticket_id'], $note['project_id']) : '';
      $noteHref = $note['ticket_id'] !== null ? ticket_url((int)$note['ticket_id'], $note['project_id']) . '?note=' . (int)$note['id'] : '';
      ?>
      <li class="notification-item<?= $unread ? ' unread' : '' ?>">
        <span class="avatar sm" style="--c:<?= h($note['actor_color'] ?: '#8a8886') ?>"><?= h(initials((string)($note['actor_name'] ?: 'System'))) ?></span>
        <div class="notification-body">
          <p><?= h($note['text']) ?></p>
          <span class="notification-meta">
            <?= h($note['actor_name'] ?: 'System') ?> &middot; <?= h($note['ago']) ?>
            <?php if ($note['ticket_id'] !== null): ?>
              &middot; <?= (int)$note['is_epic'] === 1 ? 'Epic' : 'Aufgabe' ?> <?= h($noteKey) ?><?= $note['ticket_title'] !== null ? ' „' . h($note['ticket_title']) . '“' : '' ?>
            <?php endif; ?>
          </span>
        </div>
        <?php if ($note['ticket_id'] !== null): ?>
          <a class="btn small" href="<?= h($noteHref) ?>">Öffnen</a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
