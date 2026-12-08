<?php
/** @var array $pokerTickets */
$voterTotal = 0;
foreach (project_members(current_project_id()) as $member) {
    if ((int)$member['is_active'] === 1) {
        $voterTotal++;
    }
}
$fmt = function ($value) {
    return $value === null ? '–' : number_format((float)$value, 1, ',', '');
};
$options = function (int $selected) {
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<option value="' . $i . '"' . ($i === $selected ? ' selected' : '') . '>' . $i . '</option>';
    }
    return $out;
};
?>
<div class="poker-intro">
  <p class="muted"><strong>Weighted Scoring.</strong> Jede Stimme zählt gleich. Der Score berechnet sich aus dem Team-Durchschnitt: Impact 30 %, Nutzen 25 %, Kritikalität 30 %, Risiko 15 %. Ein hohes Umsetzungsrisiko senkt den Score. Enthaltungen zählen nicht in den Durchschnitt.</p>
</div>

<?php if (!$pokerTickets): ?>
  <div class="card-panel"><p class="muted">Noch keine Aufgaben zum Bewerten.</p></div>
<?php else: ?>
  <div class="card-panel table-wrap">
    <table class="table rating-table">
      <thead>
        <tr>
          <th>Aufgabe</th>
          <th>Score</th>
          <th>Bewertung</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pokerTickets as $ticket): ?>
          <?php
          $my = $ticket['my_rating'];
          $isAbstained = $my && (int)($my['abstained'] ?? 0) === 1;
          $hasVote = $my && !$isAbstained;
          $scorePercent = $ticket['score'] !== null ? (int)$ticket['score'] : 0;
          $stateClass = $isAbstained ? 'abstained' : ($hasVote ? 'voted' : 'open');
          $stateLabel = $isAbstained ? 'Enthaltung' : ($hasVote ? 'Abgestimmt' : 'Offen');
          ?>
          <tr class="rating-row is-<?= $stateClass ?>" data-rating-row="<?= (int)$ticket['id'] ?>" data-abstained="<?= $isAbstained ? '1' : '0' ?>" data-voted="<?= $hasVote ? '1' : '0' ?>" style="--bucket:<?= h($ticket['bucket_color']) ?>">
            <td class="rating-ticket">
              <div class="rating-title-line">
                <strong><?= h($ticket['title']) ?></strong>
                <span class="poker-key"><?= h(ticket_key((int)$ticket['id'])) ?></span>
                <span class="status-pill" style="--c:<?= h($ticket['bucket_color']) ?>"><?= h($ticket['bucket_name']) ?></span>
                <span class="rating-state <?= $stateClass ?>" data-rating-state><?= $stateLabel ?></span>
              </div>
              <span class="rating-avgs-row">
                <span class="avg-pill"><span class="avg-label">&Oslash; Impact</span><b data-avg-impact><?= $fmt($ticket['avg_impact']) ?></b></span>
                <span class="avg-pill"><span class="avg-label">Nutzen</span><b data-avg-value><?= $fmt($ticket['avg_value']) ?></b></span>
                <span class="avg-pill"><span class="avg-label">Krit.</span><b data-avg-criticality><?= $fmt($ticket['avg_criticality']) ?></b></span>
                <span class="avg-pill"><span class="avg-label">Risiko</span><b data-avg-risk><?= $fmt($ticket['avg_risk']) ?></b></span>
              </span>
              <span class="rating-participation" data-rating-participation>
                <span class="participation-chip votes"><b data-vote-count><?= (int)$ticket['rating_count'] ?></b>/<?= $voterTotal ?> abgestimmt</span>
                <span class="participation-chip abstain"><b data-abstain-count><?= (int)$ticket['abstain_count'] ?></b> enthalten</span>
              </span>
            </td>
            <td class="rating-score-cell">
              <span class="score-badge <?= h(score_class($ticket['score'])) ?>" data-score><?= $ticket['score'] !== null ? (int)$ticket['score'] : '–' ?></span>
              <span class="rating-count"><?= (int)$ticket['rating_count'] ?>×</span>
              <span class="score-meter" title="Score 0–100" data-score-meter><span style="width:<?= $scorePercent ?>%"></span></span>
            </td>
            <td>
              <form class="rating-form" data-rating-form="<?= (int)$ticket['id'] ?>">
                <label class="rating-select"><span>Impact</span><select name="impact" title="Impact: 1 = kaum Wirkung, 5 = starke geschäftliche Wirkung"><?= $options($my ? $my['impact'] : 3) ?></select></label>
                <label class="rating-select"><span>Nutzen</span><select name="value" title="Nutzen: 1 = niedrig, 5 = hoch"><?= $options($my ? $my['value'] : 3) ?></select></label>
                <label class="rating-select"><span>Krit.</span><select name="criticality" title="Kritikalität: 1 = niedrig, 5 = hoch"><?= $options($my ? $my['criticality'] : 3) ?></select></label>
                <label class="rating-select"><span>Risiko</span><select name="risk" title="Risiko: 1 = unkritisch, 5 = riskant"><?= $options($my ? $my['risk'] : 3) ?></select></label>
                <div class="rating-actions">
                  <button type="submit" class="btn small rating-save">Speichern</button>
                  <button type="button" class="btn small ghost rating-abstain<?= $isAbstained ? ' active' : '' ?>" data-rating-abstain="<?= (int)$ticket['id'] ?>" title="Für diese Aufgabe enthalten"><?= $isAbstained ? 'Enthalten ✓' : 'Enthalten' ?></button>
                </div>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="hint poker-hint"><strong>Impact:</strong> Wie stark wirkt es aufs Geschäft (Umsatz, Kunden, Außenwirkung, Zeit)? · <strong>Nutzen:</strong> Wie viel bringt es fachlich/für die Arbeit? · <strong>Kritikalität:</strong> Wie wichtig/dringend? · <strong>Risiko:</strong> Wie riskant ist die Umsetzung? (hoch = senkt den Score)</p>
<?php endif; ?>
