<?php
/** @var array $t */
$due = due_info($t['due_date'] ?? null);
$prio = priority_meta((string)$t['priority']);
$desc = trim(preg_replace('/\s+/u', ' ', (string)$t['description']) ?? '');
if ($desc === '') {
    $desc = markdown_plain((string)($t['summary'] ?? ''));
}
?>
<article class="card<?= (int)$t['is_epic'] === 1 ? ' card-epic' : '' ?>" draggable="true" data-id="<?= (int)$t['id'] ?>" data-bucket="<?= (int)$t['bucket_id'] ?>" data-cl-total="<?= (int)$t['cl_total'] ?>" data-cl-done="<?= (int)$t['cl_done'] ?>">
  <div class="card-head">
    <?php if ($t['priority'] !== 'normal'): ?>
      <span class="prio" style="--p:<?= h($prio['color']) ?>" title="Priorität: <?= h($prio['label']) ?>"><?= h($prio['icon']) ?></span>
    <?php endif; ?>
    <?php if ((int)$t['is_epic'] === 1): ?>
      <span class="epic-badge" title="Epic" aria-label="Epic"><?= icon('epic') ?></span>
    <?php else: ?>
      <?= issue_type_icon((string)($t['issue_type'] ?? 'task')) ?>
    <?php endif; ?>
    <h3><?= h($t['title']) ?></h3>
    <?php $score = !empty($t['rating_count']) ? rating_score($t['avg_impact'], $t['avg_value'], $t['avg_criticality'], $t['avg_risk']) : null; ?>
    <?php if ($score !== null): ?>
      <span class="score-badge <?= h(score_class($score)) ?>" title="Score <?= (int)$score ?>/100 (<?= (int)$t['rating_count'] ?> Bewertungen)"><?= (int)$score ?></span>
    <?php endif; ?>
  </div>
  <?php if ($desc !== ''): ?>
    <p class="card-desc"><?= h(mb_substr($desc, 0, 90)) ?><?= mb_strlen($desc) > 90 ? '…' : '' ?></p>
  <?php endif; ?>
  <?php $cardLabels = $labelsByTicket[(int)$t['id']] ?? []; ?>
  <?php if ($cardLabels): ?>
    <div class="card-labels">
      <?php foreach (array_slice($cardLabels, 0, 4) as $label): ?>
        <span class="label-chip" style="--c:<?= h($label['color']) ?>" title="Label: <?= h($label['name']) ?>"><?= h($label['name']) ?></span>
      <?php endforeach; ?>
      <?php if (count($cardLabels) > 4): ?><span class="label-more" title="<?= h(implode(', ', array_column(array_slice($cardLabels, 4), 'name'))) ?>">+<?= count($cardLabels) - 4 ?></span><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($t['epic_id']) && !empty($t['epic_title'])): ?>
    <button type="button" class="card-epic-link" data-epic-open="<?= (int)$t['epic_id'] ?>" title="Epic öffnen: <?= h($t['epic_title']) ?>"><?= icon('epic') ?><span><?= h($t['epic_title']) ?></span></button>
  <?php endif; ?>
  <?php if ((int)$t['is_epic'] === 1): ?>
    <?php $childTotal = (int)($t['child_count'] ?? 0); $childDone = (int)($t['child_done'] ?? 0); $childPercent = $childTotal > 0 ? (int)round($childDone / $childTotal * 100) : 0; ?>
    <div class="epic-progress" title="Aufgaben im Epic: <?= $childDone ?>/<?= $childTotal ?> erledigt"><span style="width:<?= $childPercent ?>%"></span></div>
    <p class="epic-count"><?= $childTotal ?> <?= $childTotal === 1 ? 'Aufgabe' : 'Aufgaben' ?> · <?= $childDone ?> erledigt</p>
  <?php endif; ?>
  <?php if (!empty($t['sketch_id']) && !empty($t['sketch_png']) && strlen((string)$t['sketch_png']) > 100): ?>
    <button type="button" class="card-sketch" data-card-sketch="<?= (int)$t['id'] ?>" data-sketch-id="<?= (int)$t['sketch_id'] ?>" title="Zeichnung öffnen">
      <img src="data:image/png;base64,<?= base64_encode((string)$t['sketch_png']) ?>" alt="Zeichnung">
      <?php if ((int)$t['sketch_count'] > 1): ?><span class="card-sketch-count"><?= (int)$t['sketch_count'] ?></span><?php endif; ?>
    </button>
  <?php endif; ?>
  <?php $items = $checklistByTicket[(int)$t['id']] ?? []; ?>
  <?php if ($items): ?>
    <?php $clPercent = (int)$t['cl_total'] > 0 ? (int)round((int)$t['cl_done'] / (int)$t['cl_total'] * 100) : 0; ?>
    <div class="card-progress" data-cl-bar title="Checkliste: <?= (int)$t['cl_done'] ?>/<?= (int)$t['cl_total'] ?>"><span style="width:<?= $clPercent ?>%"></span></div>
    <ul class="card-checklist">
      <?php foreach ($items as $item): ?>
        <li class="card-check<?= (int)$item['done'] === 1 ? ' done' : '' ?>">
          <label>
            <input type="checkbox" data-check-id="<?= (int)$item['id'] ?>" <?= (int)$item['done'] === 1 ? 'checked' : '' ?>>
            <span class="card-check-text"><?= h($item['text']) ?></span><span class="card-check-tick" aria-hidden="true">✓</span>
          </label>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <div class="card-check-add">
    <button type="button" class="card-check-add-btn" data-check-add="<?= (int)$t['id'] ?>"><?= icon('plus') ?><span><?= $items ? 'Punkt' : 'Checkliste' ?></span></button>
    <form class="card-check-form" data-check-form="<?= (int)$t['id'] ?>" hidden>
      <input name="text" maxlength="300" placeholder="Checklisten-Punkt …" required>
      <button type="submit" title="Hinzufügen">+</button>
    </form>
  </div>
  <div class="card-meta">
    <span class="meta card-key" title="Ticket-ID"><?= h(ticket_key((int)$t['id'], (int)$t['project_id'])) ?></span>
    <?php
    $depOut = (int)($t['dep_out'] ?? 0);
    $depIn = (int)($t['dep_in'] ?? 0);
    $depTotal = $depOut + $depIn;
    $blockersOpen = (int)($t['blockers_open'] ?? 0);
    $depTitle = $depTotal . ' Verknüpfung' . ($depTotal === 1 ? '' : 'en') . ': wartet auf ' . $depOut . ', wird benötigt von ' . $depIn;
    if ($blockersOpen > 0) {
        $depTitle .= ' · ' . $blockersOpen . ($blockersOpen === 1 ? ' offener Blocker' : ' offene Blocker');
    }
    ?>
    <?php if ($depTotal > 0): ?>
      <span class="card-links<?= $blockersOpen > 0 ? ' blocked' : '' ?>" title="<?= h($depTitle) ?>"><?= icon('chain') ?><span><?= $depTotal ?></span></span>
    <?php endif; ?>
    <?php if ($due): ?>
      <span class="due <?= h($due['class']) ?>" title="Fällig am <?= h($due['title']) ?>"><?= icon('clock') ?><span><?= h($due['label']) ?></span></span>
    <?php endif; ?>
    <?php if ((int)$t['cl_total'] > 0): ?>
      <span class="meta" title="Checkliste" data-cl-meta><?= icon('check') ?><span><?= (int)$t['cl_done'] ?>/<?= (int)$t['cl_total'] ?></span></span>
    <?php endif; ?>
    <?php if ((int)$t['comment_count'] > 0): ?>
      <span class="meta" title="Kommentare"><?= icon('comment') ?><span><?= (int)$t['comment_count'] ?></span></span>
    <?php endif; ?>
    <span class="spacer"></span>
    <?php if (!empty($t['assignee_id'])): ?>
      <?= avatar(['display_name' => $t['assignee_name'], 'color' => $t['assignee_color']], 'sm') ?>
    <?php endif; ?>
  </div>
</article>
