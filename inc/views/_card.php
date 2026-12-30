<?php
/**
 * Eine Karte auf dem Board, bewusst kurz: Titel, eine Zeile mit Epic und Labels,
 * eine Zeile mit Nummer, Frist, Checkliste und Person.
 * Die Kurzbeschreibung steht im Hinweistext des Titels, die Checkliste klappt per Ring auf.
 *
 * @var array $t
 * @var array $bucket
 * @var array $labelsByTicket
 * @var array $checklistByTicket
 */
$cardId = (int)$t['id'];
$cardKey = ticket_key($cardId, (int)$t['project_id']);
$cardIsEpic = (int)$t['is_epic'] === 1;
$cardIsDone = (int)($bucket['is_done'] ?? 0) === 1;
$cardPrio = priority_meta((string)$t['priority']);
$cardLabels = $labelsByTicket[$cardId] ?? [];
$cardItems = $checklistByTicket[$cardId] ?? [];
$cardClTotal = (int)$t['cl_total'];
$cardClDone = (int)$t['cl_done'];
$cardScore = !empty($t['rating_count']) ? rating_score($t['avg_impact'], $t['avg_value'], $t['avg_criticality'], $t['avg_risk']) : null;

$cardDesc = trim(preg_replace('/\s+/u', ' ', (string)$t['description']) ?? '');
if ($cardDesc === '') {
    $cardDesc = markdown_plain((string)($t['summary'] ?? ''));
}
if (mb_strlen($cardDesc) > 280) {
    $cardDesc = mb_substr($cardDesc, 0, 280) . '…';
}

// Erledigtes ist weder überfällig noch blockiert
$cardDue = due_info($t['due_date'] ?? null);
$cardDueClass = $cardDue && !$cardIsDone ? $cardDue['class'] : '';
$cardBlockers = $cardIsDone ? 0 : (int)($t['blockers_open'] ?? 0);

$cardLinks = [];
if ((int)($t['dep_out'] ?? 0) > 0) {
    $cardLinks[] = 'wartet auf ' . (int)$t['dep_out'];
}
if ((int)($t['dep_in'] ?? 0) > 0) {
    $cardLinks[] = 'wird gebraucht von ' . (int)$t['dep_in'];
}
$cardKeyTitle = $cardKey . ($cardLinks ? ' – Verknüpfungen: ' . implode(', ', $cardLinks) : '');
?>
<article class="card<?= $cardIsEpic ? ' card-epic' : '' ?>" draggable="true" tabindex="0" aria-label="<?= h($cardKey . ' ' . $t['title']) ?>" data-id="<?= $cardId ?>" data-key="<?= h($cardKey) ?>" data-bucket="<?= (int)$t['bucket_id'] ?>" data-who="<?= (int)($t['assignee_id'] ?? 0) ?>" data-epic="<?= (int)($t['epic_id'] ?? 0) ?>" data-by="<?= (int)$t['created_by'] ?>" data-prio="<?= h($t['priority']) ?>" data-due="<?= h((string)($t['due_date'] ?? '')) ?>" data-cl-total="<?= $cardClTotal ?>" data-cl-done="<?= $cardClDone ?>">
  <div class="card-head">
    <?php if ($t['priority'] !== 'normal'): ?>
      <span class="prio" style="--p:<?= h($cardPrio['color']) ?>" title="Priorität: <?= h($cardPrio['label']) ?>"><?= h($cardPrio['icon']) ?></span>
    <?php endif; ?>
    <?php if ($cardIsEpic): ?>
      <span class="epic-badge" title="Epic" aria-label="Epic"><?= icon('epic') ?></span>
    <?php else: ?>
      <?= issue_type_icon((string)($t['issue_type'] ?? 'task')) ?>
    <?php endif; ?>
    <h3<?= $cardDesc !== '' ? ' title="' . h($cardDesc) . '"' : '' ?>><?= h($t['title']) ?></h3>
    <?php if ($cardScore !== null): ?>
      <span class="score-badge <?= h(score_class($cardScore)) ?>" title="Score <?= (int)$cardScore ?>/100 (<?= (int)$t['rating_count'] ?> Bewertungen)"><?= (int)$cardScore ?></span>
    <?php endif; ?>
  </div>
  <?php if ($cardIsEpic): ?>
    <?php $childTotal = (int)($t['child_count'] ?? 0); $childDone = (int)($t['child_done'] ?? 0); ?>
    <div class="epic-progress" title="<?= $childTotal ?> <?= $childTotal === 1 ? 'Aufgabe' : 'Aufgaben' ?> im Epic · <?= $childDone ?> erledigt"><span style="width:<?= $childTotal > 0 ? (int)round($childDone / $childTotal * 100) : 0 ?>%"></span></div>
  <?php endif; ?>
  <?php if ($cardBlockers > 0 || !empty($t['epic_title']) || $cardLabels): ?>
    <div class="card-chips">
      <?php if ($cardBlockers > 0): ?>
        <span class="card-chip card-wait" title="Wartet auf <?= $cardBlockers ?> offene <?= $cardBlockers === 1 ? 'Aufgabe' : 'Aufgaben' ?>"><?= icon('block') ?><span>wartet</span></span>
      <?php endif; ?>
      <?php if (!empty($t['epic_id']) && !empty($t['epic_title'])): ?>
        <button type="button" class="card-chip card-epic-link" tabindex="-1" data-epic-open="<?= (int)$t['epic_id'] ?>" title="Epic öffnen: <?= h($t['epic_title']) ?>"><?= icon('epic') ?><span><?= h($t['epic_title']) ?></span></button>
      <?php endif; ?>
      <?php foreach (array_slice($cardLabels, 0, 4) as $label): ?>
        <span class="label-chip" style="--c:<?= h($label['color']) ?>" title="Label: <?= h($label['name']) ?>"><?= h($label['name']) ?></span>
      <?php endforeach; ?>
      <?php if (count($cardLabels) > 4): ?><span class="label-more" title="<?= h(implode(', ', array_column(array_slice($cardLabels, 4), 'name'))) ?>">+<?= count($cardLabels) - 4 ?></span><?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($t['sketch_id']) && !empty($t['sketch_png']) && strlen((string)$t['sketch_png']) > 100): ?>
    <button type="button" class="card-sketch" tabindex="-1" data-card-sketch="<?= $cardId ?>" data-sketch-id="<?= (int)$t['sketch_id'] ?>" title="Zeichnung öffnen">
      <img src="data:image/png;base64,<?= base64_encode((string)$t['sketch_png']) ?>" alt="Zeichnung">
      <?php if ((int)$t['sketch_count'] > 1): ?><span class="card-sketch-count"><?= (int)$t['sketch_count'] ?></span><?php endif; ?>
    </button>
  <?php endif; ?>
  <div class="card-meta">
    <span class="card-key" title="<?= h($cardKeyTitle) ?>"><?= h($cardKey) ?></span>
    <?php if ($cardDue): ?>
      <span class="due <?= h($cardDueClass) ?>" title="Fällig am <?= h($cardDue['title']) ?>"><?= h($cardDue['label']) ?></span>
    <?php endif; ?>
    <?= repeat_mark($t) ?>
    <?php if ($cardClTotal > 0): ?>
      <button type="button" class="card-ring" tabindex="-1" data-check-toggle aria-expanded="false" title="Checkliste: <?= $cardClDone ?> von <?= $cardClTotal ?> erledigt – Klick klappt sie auf"><?= progress_ring($cardClDone, $cardClTotal) ?><span><?= $cardClDone ?>/<?= $cardClTotal ?></span></button>
    <?php endif; ?>
    <?php if ((int)$t['comment_count'] > 0): ?>
      <span class="meta card-comments" title="<?= (int)$t['comment_count'] ?> <?= (int)$t['comment_count'] === 1 ? 'Kommentar' : 'Kommentare' ?>"><?= icon('comment') ?><span><?= (int)$t['comment_count'] ?></span></span>
    <?php endif; ?>
    <?php if (!empty($t['assignee_id'])): ?>
      <?= avatar(['display_name' => $t['assignee_name'], 'color' => $t['assignee_color']], 'sm') ?>
    <?php endif; ?>
  </div>
  <div class="card-fold" hidden>
    <ul class="card-checklist">
      <?php foreach ($cardItems as $item): ?>
        <li class="card-check<?= (int)$item['done'] === 1 ? ' done' : '' ?>">
          <label><input type="checkbox" data-check-id="<?= (int)$item['id'] ?>" <?= (int)$item['done'] === 1 ? 'checked' : '' ?>><span class="card-check-text"><?= h($item['text']) ?></span></label>
        </li>
      <?php endforeach; ?>
    </ul>
    <form class="card-check-form" data-check-form="<?= $cardId ?>">
      <input name="text" maxlength="300" placeholder="Punkt hinzufügen …" aria-label="Checklistenpunkt hinzufügen" autocomplete="off" enterkeyhint="done" required>
      <button type="submit" title="Hinzufügen" aria-label="Hinzufügen">+</button>
    </form>
  </div>
</article>
