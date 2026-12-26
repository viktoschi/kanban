<?php
/** @var array $tcEvents */
/** @var int $tcYear */
/** @var int $tcMonth */
/** @var bool $tcAddTicket */
/** @var array $tcUsers */
$tcToday = $tcToday ?? date('Y-m-d');
$tcAddTicket = !empty($tcAddTicket);
$tcCurrentUser = $tcCurrentUser ?? null;
$tcFirst = new DateTimeImmutable(sprintf('%04d-%02d-01', $tcYear, $tcMonth));
$tcOffset = (int)$tcFirst->format('N') - 1;
$tcRows = max(5, (int)ceil(($tcOffset + (int)$tcFirst->format('t')) / 7));
$tcGridStart = $tcFirst->modify('-' . $tcOffset . ' days');
$tcGridEnd = $tcGridStart->modify('+' . ($tcRows * 7 - 1) . ' days');
$tcWeekdays = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];

$tcNormalized = [];
foreach ($tcEvents as $tcEvent) {
    $tcStart = trim((string)($tcEvent['start_date'] ?? ''));
    $tcDue = trim((string)($tcEvent['due_date'] ?? ''));
    if ($tcStart === '' && $tcDue === '') {
        continue;
    }
    $tcEvent['_only'] = $tcStart === '' ? 'due' : ($tcDue === '' ? 'start' : '');
    if ($tcStart === '') {
        $tcStart = $tcDue;
    }
    if ($tcDue === '') {
        $tcDue = $tcStart;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tcStart) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tcDue)) {
        continue;
    }
    if ($tcStart > $tcDue) {
        $tcStart = $tcDue;
    }
    $tcEvent['_start'] = $tcStart;
    $tcEvent['_end'] = $tcDue;
    $tcNormalized[] = $tcEvent;
}

$tcDayCounts = [];
$tcMonthTotal = 0;
foreach ($tcNormalized as $tcEvent) {
    $tcCursor = new DateTimeImmutable(max($tcEvent['_start'], $tcGridStart->format('Y-m-d')));
    $tcLimit = new DateTimeImmutable(min($tcEvent['_end'], $tcGridEnd->format('Y-m-d')));
    if ($tcCursor > $tcLimit) {
        continue;
    }
    $tcTouchesMonth = $tcEvent['_start'] <= $tcFirst->format('Y-m-t') && $tcEvent['_end'] >= $tcFirst->format('Y-m-01');
    if ($tcTouchesMonth) {
        $tcMonthTotal++;
    }
    $tcGuard = 0;
    while ($tcCursor <= $tcLimit && $tcGuard < 500) {
        $tcDate = $tcCursor->format('Y-m-d');
        $tcDayCounts[$tcDate] = ($tcDayCounts[$tcDate] ?? 0) + 1;
        $tcCursor = $tcCursor->modify('+1 day');
        $tcGuard++;
    }
}
$tcMonthConflicts = 0;
foreach ($tcDayCounts as $tcDate => $tcCount) {
    if ($tcCount > 1 && substr($tcDate, 0, 7) === sprintf('%04d-%02d', $tcYear, $tcMonth)) {
        $tcMonthConflicts++;
    }
}
?>
<div class="tcal-filter" data-tcal-filter>
  <div class="tcal-filter-bar">
    <span class="tcal-filter-label"><?= icon('user') ?> Bearbeiter</span>
    <span class="tcal-chips" data-tcal-chips>
      <?php if ($tcCurrentUser): ?>
        <span class="tcal-filter-chip is-me" data-user-id="<?= (int)$tcCurrentUser['id'] ?>" data-user-label="<?= h($tcCurrentUser['display_name']) ?>" data-user-color="<?= h($tcCurrentUser['color']) ?>" style="--c:<?= h($tcCurrentUser['color']) ?>">
          <span class="tcal-chip-dot"></span><span><?= h($tcCurrentUser['display_name']) ?> · Du</span><button type="button" data-tcal-remove aria-label="<?= h($tcCurrentUser['display_name']) ?> entfernen">&times;</button>
        </span>
      <?php endif; ?>
    </span>
    <button type="button" class="tcal-add-user" data-tcal-add-user><?= icon('plus') ?> Person</button>
    <input type="search" class="tcal-filter-input" data-tcal-search placeholder="Weitere Person suchen und anklicken …" autocomplete="off" spellcheck="false">
  </div>
  <div class="tcal-suggest" data-tcal-suggest hidden>
    <?php foreach ($tcUsers as $tcUser): ?>
      <button type="button" class="tcal-suggest-item" data-user-id="<?= (int)$tcUser['id'] ?>" data-user-key="<?= h(mb_strtolower((string)$tcUser['display_name'] . ' ' . (string)$tcUser['username'])) ?>" data-user-label="<?= h($tcUser['display_name']) ?>" data-user-color="<?= h($tcUser['color']) ?>">
        <?= avatar($tcUser, 'sm') ?><span><?= h($tcUser['display_name']) ?></span>
      </button>
    <?php endforeach; ?>
    <button type="button" class="tcal-suggest-item" data-user-id="0" data-user-key="niemand ohne bearbeiter" data-user-label="Niemand" data-user-color="#8a8886">
      <span class="avatar sm empty">–</span><span>Niemand</span>
    </button>
  </div>
</div>

<div class="tcal" data-tcal data-part="calendar" data-month="<?= sprintf('%04d-%02d', $tcYear, $tcMonth) ?>">
  <div class="tcal-weekhead">
    <?php foreach ($tcWeekdays as $tcDay): ?><span><?= h($tcDay) ?></span><?php endforeach; ?>
  </div>
  <?php for ($tcWeek = 0; $tcWeek < $tcRows; $tcWeek++): ?>
    <?php
    $tcWeekStart = $tcGridStart->modify('+' . ($tcWeek * 7) . ' days');
    $tcWeekEnd = $tcWeekStart->modify('+6 days');
    $tcSegments = [];
    foreach ($tcNormalized as $tcEvent) {
        $tcSegStart = max($tcEvent['_start'], $tcWeekStart->format('Y-m-d'));
        $tcSegEnd = min($tcEvent['_end'], $tcWeekEnd->format('Y-m-d'));
        if ($tcSegStart > $tcSegEnd) {
            continue;
        }
        $tcColStart = (int)$tcWeekStart->diff(new DateTimeImmutable($tcSegStart))->days;
        $tcColEnd = (int)$tcWeekStart->diff(new DateTimeImmutable($tcSegEnd))->days;
        $tcSegments[] = ['event' => $tcEvent, 'col_start' => $tcColStart, 'col_end' => $tcColEnd, 'seg_start' => $tcSegStart, 'seg_end' => $tcSegEnd];
    }
    usort($tcSegments, function ($a, $b) {
        if ($a['col_start'] === $b['col_start']) {
            return $b['col_end'] <=> $a['col_end'];
        }
        return $a['col_start'] <=> $b['col_start'];
    });
    $tcLaneEnds = [];
    foreach ($tcSegments as $tcIndex => $tcSegment) {
        $tcLane = 0;
        while (isset($tcLaneEnds[$tcLane]) && $tcLaneEnds[$tcLane] >= $tcSegment['col_start']) {
            $tcLane++;
        }
        $tcLaneEnds[$tcLane] = $tcSegment['col_end'];
        $tcSegments[$tcIndex]['lane'] = $tcLane;
    }
    $tcLaneCount = $tcLaneEnds ? max(array_keys($tcLaneEnds)) + 1 : 1;
    ?>
    <div class="tcal-week" style="--lanes:<?= $tcLaneCount ?>">
      <div class="tcal-days">
        <?php for ($tcD = 0; $tcD < 7; $tcD++): ?>
          <?php
          $tcCell = $tcWeekStart->modify('+' . $tcD . ' days');
          $tcDate = $tcCell->format('Y-m-d');
          $tcCount = $tcDayCounts[$tcDate] ?? 0;
          $tcInMonth = (int)$tcCell->format('n') === $tcMonth;
          ?>
          <div class="tcal-cell<?= $tcInMonth ? '' : ' is-dim' ?><?= $tcDate === $tcToday ? ' is-today' : '' ?><?= $tcCount > 1 ? ' has-conflict' : '' ?>" data-date="<?= h($tcDate) ?>">
            <span class="tcal-num"><?= (int)$tcCell->format('j') ?></span>
            <span class="tcal-event-dot" data-event-dot<?= $tcCount > 0 ? '' : ' hidden' ?>></span>
            <span class="tcal-conflict" data-count="<?= $tcCount ?>"<?= $tcCount > 1 ? '' : ' hidden' ?>><?= $tcCount ?></span>
            <?php if ($tcAddTicket): ?><button type="button" class="tcal-add" data-action="new-ticket" data-due="<?= h($tcDate) ?>" title="Neue Aufgabe am <?= $tcCell->format('d.m.') ?>">+</button><?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
      <div class="tcal-bars">
        <?php foreach ($tcSegments as $tcSegment): ?>
          <?php
          $tcEvent = $tcSegment['event'];
          $tcSpan = $tcSegment['col_end'] - $tcSegment['col_start'] + 1;
          $tcLeft = 100 / 7 * $tcSegment['col_start'];
          $tcWidth = 100 / 7 * $tcSpan;
          $tcAssignee = $tcEvent['assignee_id'] !== null ? (int)$tcEvent['assignee_id'] : 0;
          $tcLabel = (string)($tcEvent['label'] ?? $tcEvent['title'] ?? '');
          ?>
          <a class="tcal-bar<?= !empty($tcEvent['is_done']) ? ' is-done' : '' ?>" style="--c:<?= h($tcEvent['color'] ?? '#6264a7') ?>;left:calc(<?= round($tcLeft, 4) ?>% + 2px);width:calc(<?= round($tcWidth, 4) ?>% - 4px);--lane:<?= (int)$tcSegment['lane'] ?>" href="<?= h($tcEvent['url']) ?>" data-open="<?= (int)$tcEvent['id'] ?>" data-project="<?= (int)$tcEvent['project_id'] ?>" data-key="<?= h($tcEvent['key']) ?>" data-start="<?= h($tcSegment['seg_start']) ?>" data-end="<?= h($tcSegment['seg_end']) ?>" data-event-start="<?= h($tcEvent['_start']) ?>" data-event-end="<?= h($tcEvent['_end']) ?>" data-only="<?= $tcEvent['_only'] ?>" data-assignee="<?= $tcAssignee ?>" data-event-id="<?= (int)$tcEvent['id'] ?>" title="<?= h($tcEvent['detail'] ?? $tcLabel) ?>" draggable="false">
            <span class="tcal-bar-label"><?= h($tcLabel) ?></span>
            <?php if ($tcSegment['seg_start'] === $tcEvent['_start']): ?><i data-edge="start"></i><?php endif; ?>
            <?php if ($tcSegment['seg_end'] === $tcEvent['_end']): ?><i data-edge="due"></i><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endfor; ?>
  <div class="tcal-mobile">
    <?php $tcMobileCount = 0; ?>
    <?php foreach ($tcNormalized as $tcEvent): ?>
      <?php
      if ($tcEvent['_start'] > $tcFirst->format('Y-m-t') || $tcEvent['_end'] < $tcFirst->format('Y-m-01')) {
          continue;
      }
      $tcMobileCount++;
      $tcMobileAssignee = $tcEvent['assignee_id'] !== null ? (int)$tcEvent['assignee_id'] : 0;
      $tcMobileDate = $tcEvent['_start'] === $tcEvent['_end']
          ? date('d.m.', strtotime($tcEvent['_start']))
          : date('d.m.', strtotime($tcEvent['_start'])) . ' – ' . date('d.m.', strtotime($tcEvent['_end']));
      ?>
      <a class="tcal-mobile-item<?= !empty($tcEvent['is_done']) ? ' is-done' : '' ?>" href="<?= h($tcEvent['url']) ?>" data-open="<?= (int)$tcEvent['id'] ?>" data-project="<?= (int)$tcEvent['project_id'] ?>" data-event-id="<?= (int)$tcEvent['id'] ?>" data-assignee="<?= $tcMobileAssignee ?>">
        <span class="tcal-mobile-date"><?= h($tcMobileDate) ?></span>
        <span class="tcal-mobile-title"><?= h((string)($tcEvent['label'] ?? $tcEvent['title'] ?? '')) ?></span>
        <span class="tcal-mobile-meta"><?= h((string)($tcEvent['detail'] ?? '')) ?></span>
      </a>
    <?php endforeach; ?>
    <?php if ($tcMobileCount === 0): ?><span class="tcal-mobile-empty">Keine Termine in diesem Monat.</span><?php endif; ?>
  </div>
</div>
<p class="hint tcal-hint">
  <span data-tcal-summary><?= $tcMonthTotal ?> Zeiträume · <?= $tcMonthConflicts === 1 ? '1 Tag' : $tcMonthConflicts . ' Tage' ?> mit Überschneidungen</span>
  <span class="for-mouse">Balken ziehen verschiebt die Aufgabe, an den Enden ziehen verlängert sie.</span>
  <span class="for-touch">Balken lange drücken und ziehen verschiebt die Aufgabe.</span>
</p>
