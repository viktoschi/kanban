<?php
/** @var array $report */
$fmtMedian = $report['median'] === null ? '–' : str_replace('.', ',', (string)round((float)$report['median'], 1));
$maxOpen = 1;
foreach ($report['people'] as $p) {
    $maxOpen = max($maxOpen, (int)$p['open']);
}
?>
<div class="page-toolbar">
  <p class="muted">Zahlen für das aktuelle Projekt. Epics zählen nicht mit. „Erledigt“ heißt: in eine Spalte verschoben, die als erledigt zählt.</p>
</div>

<?php if (!$report['has_done_bucket']): ?>
  <div class="alert error">Dieses Projekt hat keine Spalte, die als erledigt zählt. Lege das unter Spalte bearbeiten → „Zählt als erledigt“ fest, sonst bleiben die Erledigt-Zahlen leer.</div>
<?php endif; ?>

<section class="report-tiles">
  <div class="report-tile"><span class="report-tile-label">Offen</span><strong><?= (int)$report['open'] ?></strong></div>
  <div class="report-tile"><span class="report-tile-label">Überfällig</span><strong><?= (int)$report['overdue'] ?></strong></div>
  <div class="report-tile"><span class="report-tile-label">Erledigt in 30 Tagen</span><strong><?= (int)$report['done30'] ?></strong></div>
  <div class="report-tile"><span class="report-tile-label">Durchlaufzeit (Median)</span><strong><?= h($fmtMedian) ?><?= $report['median'] === null ? '' : ' <small>Tage</small>' ?></strong></div>
</section>

<section class="card-panel report-panel">
  <h2>Erstellt und erledigt pro Woche</h2>
  <p class="muted">Letzte 12 Wochen. Liegt „erstellt“ dauerhaft über „erledigt“, wächst der Berg.</p>
  <div class="report-chart" data-report-line='<?= h(json_encode($report['weeks'], JSON_UNESCAPED_UNICODE)) ?>'></div>
  <details class="report-table">
    <summary>Als Tabelle</summary>
    <table class="table">
      <thead><tr><th>Woche</th><th>ab</th><th>Erstellt</th><th>Erledigt</th></tr></thead>
      <tbody>
        <?php foreach ($report['weeks'] as $w): ?>
          <tr><td><?= h($w['label']) ?></td><td><?= h($w['from']) ?></td><td><?= (int)$w['created'] ?></td><td><?= (int)$w['done'] ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </details>
</section>

<section class="card-panel report-panel">
  <h2>Durchlaufzeit</h2>
  <p class="muted">Vom Anlegen bis „erledigt“, <?= (int)$report['lead_count'] ?> erledigte Aufgaben.</p>
  <?php if ((int)$report['lead_count'] === 0): ?>
    <p class="muted">Sobald Aufgaben erledigt sind, erscheint hier die Verteilung.</p>
  <?php else: ?>
    <div class="report-chart" data-report-bars='<?= h(json_encode($report['lead_bins'], JSON_UNESCAPED_UNICODE)) ?>'></div>
  <?php endif; ?>
</section>

<section class="card-panel report-panel">
  <h2>Auslastung pro Person</h2>
  <?php if (!$report['people']): ?>
    <p class="muted">Noch keine zugewiesenen Aufgaben.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table report-people">
        <thead><tr><th>Person</th><th>Offen</th><th class="report-bar-col"></th><th>Überfällig</th><th>Erledigt (30 Tage)</th></tr></thead>
        <tbody>
          <?php foreach ($report['people'] as $p): ?>
            <tr>
              <td><span class="report-person"><?= avatar(['display_name' => $p['name'], 'color' => $p['color']], 'sm') ?><?= h($p['name']) ?></span></td>
              <td class="num"><?= (int)$p['open'] ?></td>
              <td class="report-bar-col"><span class="report-bar" style="width:<?= round((int)$p['open'] / $maxOpen * 100, 1) ?>%"></span></td>
              <td class="num<?= (int)$p['overdue'] > 0 ? ' report-warn' : '' ?>"><?= (int)$p['overdue'] ?></td>
              <td class="num"><?= (int)$p['done30'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
