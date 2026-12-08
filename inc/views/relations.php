<?php
/** @var array $relationNodes */
/** @var array $relationEdges */
/** @var array $buckets */
$linked = [];
foreach ($relationEdges as $edge) {
    $linked[(int)$edge['from']] = true;
    $linked[(int)$edge['to']] = true;
}
?>
<div class="page-toolbar relations-toolbar">
  <label class="rel-switch"><input type="checkbox" id="relLinkedOnly"> <span>Nur verbundene Karten</span></label>
  <label class="rel-switch"><input type="checkbox" id="relEpicLinks" checked> <span>Epic-Aufgaben</span></label>
  <span class="hint">Durchgezogen = Abhängigkeit, gestrichelt = Epic-Zuordnung. Klick auf einen Knoten öffnet die Karte.</span>
</div>

<?php if (!$relationNodes): ?>
  <div class="card-panel"><p class="muted">Noch keine Karten.</p></div>
<?php else: ?>
  <?php if (!$relationEdges): ?>
    <div class="card-panel relation-empty-note"><p class="muted">Noch keine Verbindungen. Lege Aufgaben in einem Epic an oder setze im Aufgaben-Dialog unter „Abhängigkeiten“ eine Voraussetzung.</p></div>
  <?php endif; ?>
  <div class="relation-legend">
    <?php foreach ($buckets as $bucket): ?>
      <span class="legend-item"><span class="label-dot" style="--c:<?= h($bucket['color']) ?>"></span><?= h($bucket['name']) ?><?php if ((int)$bucket['is_done'] === 1): ?> <em>(erledigt)</em><?php endif; ?></span>
    <?php endforeach; ?>
  </div>
  <div class="relation-stage" id="relationStage">
    <svg id="relationGraph" role="img" aria-label="Beziehungen und Abhängigkeiten der Karten"></svg>
  </div>
  <div id="relationEmpty" class="card-panel relation-empty" hidden>
    <p class="muted">Keine Verbindungen sichtbar. Lege Aufgaben in einem Epic an oder setze im Aufgaben-Dialog unter „Abhängigkeiten“ eine Voraussetzung.</p>
  </div>
  <script type="application/json" id="relationData"><?= json_encode(['nodes' => $relationNodes, 'edges' => $relationEdges], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
