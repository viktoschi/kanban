<?php
/** @var array $notifications aus my_notifications() */
/** @var int $unreadNotes */
/** @var bool $onlyUnread */
$noteDays = [];
foreach ($notifications as $note) {
    $noteDays[substr((string)$note['created_at'], 0, 10)][] = $note;
}
$noteDayLabel = static function (string $date): string {
    $ts = strtotime($date);
    $days = (int)round((strtotime('today') - $ts) / 86400);
    return ['Heute', 'Gestern'][$days] ?? de_weekday($ts, true) . date(', j. ', $ts) . de_month((int)date('n', $ts)) . ($days > 300 ? date(' Y', $ts) : '');
};
?>
<div class="inbox" data-panel-page data-part="inbox">
  <div class="inbox-bar">
    <a class="chip<?= $onlyUnread ? '' : ' active' ?>" href="index.php?view=notifications">Alle</a>
    <a class="chip<?= $onlyUnread ? ' active' : '' ?>" href="index.php?view=notifications&amp;filter=unread">Ungelesen <?= nav_number('chip-count', 'unread', $unreadNotes) ?></a>
    <span class="grow"></span>
    <button type="button" class="btn small ghost" data-notes-read<?= $unreadNotes ? '' : ' hidden' ?>><?= icon('check') ?><span>Alle gelesen</span></button>
  </div>
  <?php foreach ($noteDays as $date => $notes): ?>
    <h2><?= h($noteDayLabel($date)) ?></h2>
    <ul class="notes"><?php foreach ($notes as $note) { require __DIR__ . '/_note.php'; } ?></ul>
  <?php endforeach; ?>
  <?php if (!$notifications): ?>
    <p class="inbox-empty"><?= $onlyUnread ? 'Alles gelesen.' : 'Noch nichts da. Hier steht, wenn dich jemand mit @name erwähnt, dir etwas zuweist oder eine Aufgabe ändert, die du beobachtest.' ?></p>
  <?php endif; ?>
</div>
