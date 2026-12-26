<?php
/** @var array $note Eintrag aus my_notifications() */
$noteText = h($note['text']);
$noteActor = (string)$note['actor_name'];
if ($noteActor !== '' && str_starts_with($note['text'], $noteActor)) {
    $noteText = '<strong>' . h($noteActor) . '</strong>' . h(substr($note['text'], strlen($noteActor)));
}
$noteProject = (int)$note['project_id'];
$noteUnread = !(int)$note['is_read'];
?>
<li class="note<?= $noteUnread ? ' unread' : '' ?>" data-note="<?= (int)$note['id'] ?>"<?= $noteProject ? ' data-note-ticket="' . (int)$note['ticket_id'] . '"' : '' ?>>
  <button type="button" class="note-dot" data-note-toggle title="<?= $noteUnread ? 'Als gelesen markieren' : 'Als ungelesen markieren' ?>"></button>
  <?php if ($noteProject): ?><a class="note-open" href="<?= h(ticket_url((int)$note['ticket_id'], $noteProject)) ?>" data-open="<?= (int)$note['ticket_id'] ?>" data-project="<?= $noteProject ?>"><?php else: ?><span class="note-open"><?php endif; ?>
    <?= avatar(['display_name' => $noteActor ?: 'Kanban', 'color' => $note['actor_color'] ?: '#8a8886'], 'sm') ?>
    <span class="note-text"><?= $noteText ?></span>
    <span class="note-meta" title="<?= h(fmt_datetime($note['created_at'])) ?>"><?= h(time_ago($note['created_at'])) ?><?= $noteProject ? ' · ' . h(ticket_key((int)$note['ticket_id'], $noteProject)) : '' ?></span>
  <?= $noteProject ? '</a>' : '</span>' ?>
</li>
