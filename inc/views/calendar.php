<?php
/** @var int $year */
/** @var int $month */
/** @var array $calendarEvents */
/** @var array $calendarUsers */
/** @var array $overdue */
/** @var array $weekTickets */
$first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
$daysInMonth = (int)$first->format('t');
$offset = (int)$first->format('N') - 1;
$rows = max(5, (int)ceil(($offset + $daysInMonth) / 7));
$totalCells = $rows * 7;
$start = $first->modify('-' . $offset . ' days');
$today = date('Y-m-d');
$prev = $first->modify('-1 month');
$next = $first->modify('+1 month');
$weekdays = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];
?>
<div class="cal-toolbar">
  <a class="icon-btn" href="index.php?view=calendar&amp;v=2&amp;y=<?= (int)$prev->format('Y') ?>&amp;m=<?= (int)$prev->format('n') ?>" title="Vorheriger Monat"><?= icon('left') ?></a>
  <h2><?= h(de_month($month) . ' ' . $year) ?></h2>
  <a class="icon-btn" href="index.php?view=calendar&amp;v=2&amp;y=<?= (int)$next->format('Y') ?>&amp;m=<?= (int)$next->format('n') ?>" title="Nächster Monat"><?= icon('right') ?></a>
  <a class="btn ghost small" href="index.php?view=calendar&amp;v=2">Heute</a>
</div>

<div class="cal-layout">
  <div class="calendar">
    <?php
    $tcEvents = $calendarEvents;
    $tcYear = $year;
    $tcMonth = $month;
    $tcToday = date('Y-m-d');
    $tcAddTicket = true;
    $tcUsers = $calendarUsers;
    $tcCurrentUser = $user;
    require __DIR__ . '/_timeline_calendar.php';
    ?>
  </div>

  <aside class="cal-side">
    <section>
      <h3>Überfällig <span class="count"><?= count($overdue) ?></span></h3>
      <?php if (!$overdue): ?>
        <p class="muted small-pad">Nichts überfällig.</p>
      <?php else: ?>
        <?php foreach ($overdue as $item): ?>
          <button type="button" class="cal-list-item" data-ticket="<?= (int)$item['id'] ?>" title="<?= h(ticket_key((int)$item['id'], (int)$item['project_id'])) ?>">
            <span class="dot" style="--c:<?= h($item['bucket_color']) ?>"></span>
            <span class="cli-title"><?= h($item['title']) ?></span>
            <span class="cli-date overdue"><?= h(date('d.m.', strtotime($item['due_date']))) ?></span>
          </button>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
    <section>
      <h3>Nächste 7 Tage <span class="count"><?= count($weekTickets) ?></span></h3>
      <?php if (!$weekTickets): ?>
        <p class="muted small-pad">Nichts geplant.</p>
      <?php else: ?>
        <?php foreach ($weekTickets as $item): ?>
          <?php $isToday = $item['due_date'] === $today; ?>
          <button type="button" class="cal-list-item" data-ticket="<?= (int)$item['id'] ?>" title="<?= h(ticket_key((int)$item['id'], (int)$item['project_id'])) ?>">
            <span class="dot" style="--c:<?= h($item['bucket_color']) ?>"></span>
            <span class="cli-title"><?= h($item['title']) ?></span>
            <span class="cli-date"><?= $isToday ? 'Heute' : h(date('d.m.', strtotime($item['due_date']))) ?></span>
          </button>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  </aside>
</div>
