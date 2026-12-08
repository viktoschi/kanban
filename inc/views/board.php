<?php
/** @var array $buckets */
/** @var array $ticketsByBucket */
/** @var string $q */
/** @var bool $mine */
/** @var array $boardFilters */
/** @var array $activeFilterIds */
/** @var array $filterErrors */
$total = 0;
foreach ($ticketsByBucket as $list) {
    $total += count($list);
}
$activeFilterNames = [];
foreach ($boardFilters as $boardFilter) {
    if (in_array((int)$boardFilter['id'], $activeFilterIds, true)) {
        $activeFilterNames[] = $boardFilter['name'];
    }
}
$filterBaseParams = $_GET;
unset($filterBaseParams['f'], $filterBaseParams['mine']);
$filterBase = 'index.php?' . http_build_query($filterBaseParams);
$filterToggleUrl = function (int $filterId) use ($filterBase, $activeFilterIds): string {
    $ids = $activeFilterIds;
    if (in_array($filterId, $ids, true)) {
        $ids = array_values(array_diff($ids, [$filterId]));
    } else {
        $ids[] = $filterId;
    }
    $url = $filterBase;
    if ($ids) {
        $url .= '&f=' . implode(',', $ids);
    }
    return $url;
};
?>
<div class="board-toolbar">
  <form class="searchbox" method="get" action="index.php">
    <input type="hidden" name="view" value="board">
    <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
    <?php if ($activeFilterIds): ?><input type="hidden" name="f" value="<?= h(implode(',', $activeFilterIds)) ?>"><?php endif; ?>
    <?php if ($activeLabel): ?><input type="hidden" name="label" value="<?= (int)$activeLabel['id'] ?>"><?php endif; ?>
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Aufgaben durchsuchen …" aria-label="Aufgaben durchsuchen">
  </form>
  <div class="board-chips">
  <?php foreach ($boardFilters as $boardFilter): ?>
    <?php $filterIsActive = in_array((int)$boardFilter['id'], $activeFilterIds, true); ?>
    <a class="chip filter-chip <?= $filterIsActive ? 'active' : '' ?>" href="<?= h($filterToggleUrl((int)$boardFilter['id'])) ?>" title="JQL: <?= h($boardFilter['jql']) ?>"><?= icon($boardFilter['name'] === 'Meine Aufgaben' ? 'user' : 'filter') ?><span><?= h($boardFilter['name']) ?></span></a>
  <?php endforeach; ?>
  <button type="button" class="chip filter-manage" id="filterManage" title="Filter verwalten"><?= icon('plus') ?><span>Filter</span></button>
  <?php if ($activeLabel): ?>
    <?php
    $clearParams = $_GET;
    unset($clearParams['label'], $clearParams['mine']);
    if ($activeFilterIds) {
        $clearParams['f'] = implode(',', $activeFilterIds);
    } else {
        unset($clearParams['f']);
    }
    $clearUrl = 'index.php?' . http_build_query($clearParams);
    ?>
    <span class="chip label-filter" style="--c:<?= h($activeLabel['color']) ?>"><span class="label-dot"></span><?= h($activeLabel['name']) ?><a class="chip-x" href="<?= h($clearUrl) ?>" title="Labelfilter entfernen">&times;</a></span>
  <?php endif; ?>
  </div>
  <span class="spacer"></span>
</div>

<?php if ($filterErrors): ?>
  <p class="muted search-note filter-error"><?= h(implode(' · ', $filterErrors)) ?></p>
<?php endif; ?>

<?php if ($q !== '' || $activeLabel || $activeFilterIds || $mine): ?>
  <p class="muted search-note"><?= $total ?> Treffer<?= $q !== '' ? ' für „' . h($q) . '“' : '' ?><?= $activeLabel ? ' mit Label „' . h($activeLabel['name']) . '“' : '' ?><?= $activeFilterNames ? ' · Filter: ' . h(implode(', ', $activeFilterNames)) : '' ?></p>
<?php endif; ?>

<div class="board" id="board">
  <?php foreach ($buckets as $bucket): ?>
    <?php $list = $ticketsByBucket[(int)$bucket['id']] ?? []; ?>
    <?php
    $taskCount = 0;
    foreach ($list as $cardRow) {
        if ((int)$cardRow['is_epic'] !== 1) {
            $taskCount++;
        }
    }
    $wipLimit = (int)$bucket['wip_limit'];
    ?>
    <section class="column" data-bucket="<?= (int)$bucket['id'] ?>" data-wip-limit="<?= $wipLimit ?>" style="--bucket:<?= h($bucket['color']) ?>">
      <header class="column-head">
        <span class="bucket-dot"></span>
        <h2><?= h($bucket['name']) ?></h2>
        <span class="count" title="Karten in dieser Spalte"><?= count($list) ?></span>
        <?php if ($wipLimit > 0): ?>
          <span class="wip-badge<?= $taskCount > $wipLimit ? ' over' : ($taskCount === $wipLimit ? ' full' : '') ?>" title="WIP-Limit: <?= $wipLimit ?> Aufgaben · <?= $taskCount ?> in dieser Spalte"><?= $taskCount ?>/<?= $wipLimit ?></span>
        <?php endif; ?>
        <?php if (is_project_admin($user, current_project_id())): ?>
          <div class="col-menu-wrap">
            <button type="button" class="icon-btn" data-action="bucket-menu" title="Bucket-Menü"><?= icon('dots') ?></button>
            <div class="col-menu" hidden>
              <button type="button" data-action="bucket-edit">Bearbeiten</button>
              <button type="button" data-action="bucket-delete" class="danger-text">Löschen</button>
            </div>
          </div>
        <?php endif; ?>
      </header>
      <div class="cards" data-cards="<?= (int)$bucket['id'] ?>">
        <?php foreach ($list as $t): ?>
          <?php include __DIR__ . '/_card.php'; ?>
        <?php endforeach; ?>
        <?php if (!$list): ?>
          <p class="empty-col">Keine Aufgaben</p>
        <?php endif; ?>
      </div>
      <button type="button" class="add-card" data-action="new-ticket" data-bucket="<?= (int)$bucket['id'] ?>"><?= icon('plus') ?><span>Aufgabe</span></button>
    </section>
  <?php endforeach; ?>
  <?php if (is_project_admin($user, current_project_id())): ?>
    <button type="button" class="add-bucket" data-action="new-bucket" title="Neue Spalte anlegen"><?= icon('plus') ?><span>Spalte</span></button>
  <?php endif; ?>
</div>

<dialog id="filterDialog" class="dialog filter-dialog">
  <form class="dialog-form" id="filterForm">
    <header class="dlg-head">
      <h2>Filter</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <p class="hint filter-global-hint">Filter gelten für alle im Projekt.</p>
      <div class="filter-list">
        <?php if (!$boardFilters): ?>
          <p class="muted">Noch keine Filter. Lege unten einen an.</p>
        <?php else: ?>
          <?php foreach ($boardFilters as $boardFilter): ?>
            <div class="filter-row">
              <div class="filter-info">
                <strong><?= h($boardFilter['name']) ?></strong>
                <code><?= h($boardFilter['jql']) ?></code>
              </div>
              <button type="button" class="btn small ghost" data-filter-edit data-id="<?= (int)$boardFilter['id'] ?>" data-name="<?= h($boardFilter['name']) ?>" data-jql="<?= h($boardFilter['jql']) ?>">Bearbeiten</button>
              <button type="button" class="btn small danger ghost" data-filter-delete data-id="<?= (int)$boardFilter['id'] ?>" data-name="<?= h($boardFilter['name']) ?>">Löschen</button>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <input type="hidden" name="id" id="filterId" value="">
      <label class="field">Name
        <input name="name" maxlength="60" required placeholder="z. B. Überfällig">
      </label>
      <label class="field">JQL-Abfrage
        <textarea name="jql" rows="3" spellcheck="false" required placeholder='assignee = currentUser() AND status != "Erledigt"'></textarea>
      </label>
      <details class="more-fields">
        <summary>Hilfe zu JQL</summary>
        <div class="more-fields-body hint">
          <p>Beim Tippen erscheinen Vorschläge (Strg+Leertaste öffnet sie, Esc schließt sie).</p>
          <p>Beispiele: <code>priority IN (high, urgent)</code>, <code>due &lt; today()</code>, <code>label = "Website"</code>, <code>assignee = currentUser()</code>, <code>type = story</code></p>
        </div>
      </details>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn ghost" id="filterNew">Neu</button>
      <span class="spacer"></span>
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Speichern</button>
    </div>
  </form>
</dialog>
