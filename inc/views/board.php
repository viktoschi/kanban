<?php
/** @var array $buckets */
/** @var array $ticketsByBucket */
/** @var string $q */
/** @var bool $mine */
/** @var array $boardFilters */
/** @var array $activeFilterIds */
/** @var array $filterErrors */
/** @var array $whoFilter */
/** @var array $boardPeople */
/** @var array $cardsByPerson */
/** @var array $boardTaskTotals */
$total = 0;
foreach ($ticketsByBucket as $list) {
    $total += count($list);
}
// Swimlanes: Gruppierung merkt sich die Sitzung
if (isset($_GET['lanes'])) {
    $_SESSION['board_lanes'] = in_array($_GET['lanes'], ['assignee', 'epic', 'jql'], true) ? $_GET['lanes'] : '';
}
$laneMode = (string)($_SESSION['board_lanes'] ?? '');
$lanes = [];
$customLanes = board_lanes_all();
$jqlLaneOf = [];
$laneErrors = [];
if ($laneMode === 'jql') {
    // Jede Karte in die erste passende eigene Zeile, sonst „Sonstige“
    foreach ($customLanes as $customLane) {
        $lanes['j:' . (int)$customLane['id']] = ['key' => 'j:' . (int)$customLane['id'], 'name' => (string)$customLane['name'], 'sort' => '', 'count' => 0];
        try {
            foreach (jql_matching_ids((string)$customLane['jql'], (int)$user['id']) as $matchId) {
                if (!isset($jqlLaneOf[$matchId])) {
                    $jqlLaneOf[$matchId] = 'j:' . (int)$customLane['id'];
                }
            }
        } catch (Throwable $e) {
            $laneErrors[] = $customLane['name'] . ': ' . $e->getMessage();
        }
    }
    $lanes['j:0'] = ['key' => 'j:0', 'name' => $customLanes ? 'Sonstige' : 'Alle Aufgaben', 'sort' => '', 'count' => 0];
} elseif ($laneMode !== '') {
    foreach ($ticketsByBucket as $laneList) {
        foreach ($laneList as $laneRow) {
            if ($laneMode === 'assignee') {
                $laneKey = 'u:' . (int)($laneRow['assignee_id'] ?? 0);
                $laneName = $laneRow['assignee_id'] ? (string)$laneRow['assignee_name'] : 'Niemand';
                $laneSort = !$laneRow['assignee_id'] ? '2' : ((int)$laneRow['assignee_id'] === (int)$user['id'] ? '0' : '1' . mb_strtolower($laneName));
            } else {
                $laneEpicId = (int)$laneRow['is_epic'] === 1 ? (int)$laneRow['id'] : (int)($laneRow['epic_id'] ?? 0);
                $laneKey = 'e:' . $laneEpicId;
                $laneName = $laneEpicId === 0 ? 'Ohne Epic' : ((int)$laneRow['is_epic'] === 1 ? (string)$laneRow['title'] : (string)($laneRow['epic_title'] ?? 'Epic'));
                $laneSort = $laneEpicId === 0 ? '2' : '1' . mb_strtolower($laneName);
            }
            if (!isset($lanes[$laneKey])) {
                $lanes[$laneKey] = ['key' => $laneKey, 'name' => $laneName, 'sort' => $laneSort, 'count' => 0];
            }
            $lanes[$laneKey]['count']++;
        }
    }
    uasort($lanes, function ($a, $b) { return strcmp($a['sort'], $b['sort']); });
}
$laneOf = function (array $row) use ($laneMode, $jqlLaneOf): string {
    if ($laneMode === 'jql') {
        return $jqlLaneOf[(int)$row['id']] ?? 'j:0';
    }
    if ($laneMode === 'assignee') {
        return 'u:' . (int)($row['assignee_id'] ?? 0);
    }
    $epicId = (int)$row['is_epic'] === 1 ? (int)$row['id'] : (int)($row['epic_id'] ?? 0);
    return 'e:' . $epicId;
};

// Adresse des Boards mit geänderten Filtern, alles Übrige bleibt stehen
$boardHref = function (array $change) use ($q, $mine, $activeFilterIds, $whoFilter, $activeLabel): string {
    $params = array_filter(array_replace([
        'q' => $q,
        'mine' => $mine ? '1' : '',
        'f' => implode(',', $activeFilterIds),
        'who' => implode(',', $whoFilter),
        'label' => $activeLabel ? (string)$activeLabel['id'] : '',
    ], $change), static fn(string $value): bool => $value !== '');
    return str_replace('%2C', ',', project_url('board', $params));
};
$toggleId = static fn(array $ids, int $id): string => implode(',', in_array($id, $ids, true) ? array_diff($ids, [$id]) : [...$ids, $id]);
$isFiltered = $q !== '' || $activeLabel || $activeFilterIds || $mine || $whoFilter;

// Neue Aufgaben sollen zum Filter passen, sonst wären sie gleich wieder weg
$filterPerson = count($whoFilter) === 1 ? $whoFilter[0] : 0;
foreach ($boardFilters as $boardFilter) {
    if ($boardFilter['name'] === 'Meine Aufgaben' && in_array((int)$boardFilter['id'], $activeFilterIds, true)) {
        $filterPerson = (int)$user['id'];
    }
}
if ($mine) {
    $filterPerson = (int)$user['id'];
}

// Gesichter: höchstens sieben in der Leiste, der Rest hinter „+N“
$hasUnassigned = isset($cardsByPerson[0]) || in_array(0, $whoFilter, true);
$showPeople = count($boardPeople) + ($hasUnassigned ? 1 : 0) > 1 || $whoFilter;
$peopleMore = [];
$peopleShown = $boardPeople;
if (count($boardPeople) > 7) {
    $peopleShown = $peopleMore = [];
    foreach ($boardPeople as $index => $person) {
        if ($index < 6 || in_array((int)$person['id'], $whoFilter, true)) {
            $peopleShown[] = $person;
        } else {
            $peopleMore[] = $person;
        }
    }
}
$cardCountText = static fn(int $count): string => $count === 1 ? '1 Karte' : $count . ' Karten';
?>
<div class="board-toolbar<?= $q !== '' ? ' open' : '' ?>" id="boardToolbar">
  <form class="searchbox" method="get" action="index.php">
    <input type="hidden" name="view" value="board">
    <input type="hidden" name="project" value="<?= h($_GET['project']) ?>">
    <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
    <?php if ($activeFilterIds): ?><input type="hidden" name="f" value="<?= h(implode(',', $activeFilterIds)) ?>"><?php endif; ?>
    <?php if ($whoFilter): ?><input type="hidden" name="who" value="<?= h(implode(',', $whoFilter)) ?>"><?php endif; ?>
    <?php if ($activeLabel): ?><input type="hidden" name="label" value="<?= (int)$activeLabel['id'] ?>"><?php endif; ?>
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Karten filtern …" aria-label="Karten filtern" autocomplete="off" enterkeyhint="search">
  </form>
  <div class="board-tools">
  <?php if ($showPeople): ?>
    <div class="board-people" role="group" aria-label="Nach Person filtern">
      <?php foreach ($peopleShown as $person): ?>
        <?php $personActive = in_array((int)$person['id'], $whoFilter, true); ?>
        <a class="person-chip<?= $personActive ? ' active' : '' ?>" data-tool="who-<?= (int)$person['id'] ?>" href="<?= h($boardHref(['who' => $toggleId($whoFilter, (int)$person['id'])])) ?>" <?= $personActive ? 'aria-current="true"' : '' ?> aria-label="Nur Karten von <?= h($person['display_name']) ?>" title="<?= h($person['display_name']) ?> · <?= h($cardCountText((int)$person['cards'])) ?>"><?= avatar($person) ?></a>
      <?php endforeach; ?>
      <?php if ($peopleMore): ?>
        <details class="people-more">
          <summary title="Weitere Personen">+<?= count($peopleMore) ?></summary>
          <div class="people-menu">
            <?php foreach ($peopleMore as $person): ?>
              <a data-tool="who-<?= (int)$person['id'] ?>" href="<?= h($boardHref(['who' => $toggleId($whoFilter, (int)$person['id'])])) ?>"><?= avatar($person, 'sm') ?><span><?= h($person['display_name']) ?></span><small><?= (int)$person['cards'] ?></small></a>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endif; ?>
      <?php if ($hasUnassigned): ?>
        <?php $noneActive = in_array(0, $whoFilter, true); ?>
        <a class="person-chip none<?= $noneActive ? ' active' : '' ?>" data-tool="who-0" href="<?= h($boardHref(['who' => $toggleId($whoFilter, 0)])) ?>" <?= $noneActive ? 'aria-current="true"' : '' ?> aria-label="Nur Karten ohne Bearbeiter" title="Ohne Bearbeiter · <?= h($cardCountText((int)($cardsByPerson[0] ?? 0))) ?>"><span class="avatar"><?= icon('user') ?></span></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="board-chips">
  <?php foreach ($boardFilters as $boardFilter): ?>
    <?php $filterIsActive = in_array((int)$boardFilter['id'], $activeFilterIds, true); ?>
    <a class="chip filter-chip <?= $filterIsActive ? 'active' : '' ?>" data-tool="f-<?= (int)$boardFilter['id'] ?>" href="<?= h($boardHref(['f' => $toggleId($activeFilterIds, (int)$boardFilter['id'])])) ?>" title="JQL: <?= h($boardFilter['jql']) ?>"><?= icon($boardFilter['name'] === 'Meine Aufgaben' ? 'user' : 'filter') ?><span><?= h($boardFilter['name']) ?></span></a>
  <?php endforeach; ?>
  <button type="button" class="chip filter-manage" id="filterManage" title="Filter verwalten"><?= icon('plus') ?><span>Filter</span></button>
  <?php if ($activeLabel): ?>
    <span class="chip label-filter" style="--c:<?= h($activeLabel['color']) ?>"><span class="label-dot"></span><?= h($activeLabel['name']) ?><a class="chip-x" data-tool="label" href="<?= h($boardHref(['label' => ''])) ?>" title="Labelfilter entfernen">&times;</a></span>
  <?php endif; ?>
  </div>
  <?php $laneModeLabels = ['' => 'aus', 'assignee' => 'Bearbeiter', 'epic' => 'Epic', 'jql' => 'eigene']; ?>
  <button type="button" class="chip lane-button<?= $laneMode !== '' ? ' active' : '' ?>" id="laneManage" title="Board in Zeilen (Swimlanes) gruppieren und eigene Zeilen einrichten"><?= icon('board') ?><span><span class="lane-word">Gruppieren: </span><?= h($laneModeLabels[$laneMode] ?? 'aus') ?></span><span class="lane-button-caret" aria-hidden="true">▾</span></button>
  <?php if ($isFiltered): ?>
    <a class="board-reset" data-tool="reset" href="<?= h(project_url('board')) ?>"><span><?= $total ?> Treffer ·</span> Filter aufheben</a>
  <?php endif; ?>
  </div>
</div>

<div id="boardNotes">
<?php if ($filterErrors): ?>
  <p class="muted search-note filter-error"><?= h(implode(' · ', $filterErrors)) ?></p>
<?php endif; ?>
<?php if (!empty($boardSprint)): ?>
  <p class="muted search-note sprint-note">Aktiver Sprint: <strong><?= h($boardSprint['name']) ?></strong><?= !empty($boardSprint['end_date']) ? ' · bis ' . h(fmt_date((string)$boardSprint['end_date'])) : '' ?> · <a href="<?= h(project_url('backlog')) ?>">Zum Backlog</a></p>
<?php elseif (!empty($boardScrumOn)): ?>
  <p class="muted search-note sprint-note">Scrum ist aktiv, aber kein Sprint läuft – alle Aufgaben sichtbar. <a href="<?= h(project_url('backlog')) ?>">Backlog öffnen</a></p>
<?php endif; ?>

<?php if ($laneErrors): ?>
  <p class="muted search-note filter-error">Zeilen mit Fehler: <?= h(implode(' · ', $laneErrors)) ?></p>
<?php endif; ?>
</div>

<div class="board<?= $laneMode !== '' ? ' has-lanes' : '' ?>" id="board" data-lane-mode="<?= h($laneMode) ?>" data-filter-who="<?= $filterPerson ?>" data-filter-label="<?= $activeLabel ? (int)$activeLabel['id'] : 0 ?>">
  <?php $canEditColumns = is_project_admin($user, current_project_id()); ?>
  <?php foreach ($buckets as $bucket): ?>
    <?php $list = $ticketsByBucket[(int)$bucket['id']] ?? []; ?>
    <?php
    $taskCount = 0;
    foreach ($list as $cardRow) {
        if ((int)$cardRow['is_epic'] !== 1) {
            $taskCount++;
        }
    }
    // Das Limit zählt alle Aufgaben der Spalte, auch die gerade weggefilterten
    $hiddenTasks = max(0, ($boardTaskTotals[(int)$bucket['id']] ?? 0) - $taskCount);
    $taskCount += $hiddenTasks;
    $wipLimit = (int)$bucket['wip_limit'];
    ?>
    <section class="column" data-bucket="<?= (int)$bucket['id'] ?>" data-wip-limit="<?= $wipLimit ?>" data-tasks-hidden="<?= $hiddenTasks ?>" style="--bucket:<?= h($bucket['color']) ?>">
      <header class="column-head"<?= $canEditColumns ? ' draggable="true" title="Zum Umsortieren ziehen"' : '' ?>>
        <span class="bucket-dot"></span>
        <h2><?= h($bucket['name']) ?></h2>
        <span class="count" title="Karten in dieser Spalte"><?= count($list) ?></span>
        <?php if ($wipLimit > 0): ?>
          <span class="wip-badge<?= $taskCount > $wipLimit ? ' over' : ($taskCount === $wipLimit ? ' full' : '') ?>" title="WIP-Limit: <?= $wipLimit ?> Aufgaben · <?= $taskCount ?> in dieser Spalte"><?= $taskCount ?>/<?= $wipLimit ?></span>
        <?php endif; ?>
        <?php if ($canEditColumns): ?>
          <button type="button" class="icon-btn column-menu" data-action="bucket-menu" aria-haspopup="menu" aria-expanded="false" title="Spalte bearbeiten oder verschieben"><?= icon('dots') ?></button>
        <?php endif; ?>
      </header>
      <?php if ($laneMode === ''): ?>
      <div class="cards" data-cards="<?= (int)$bucket['id'] ?>">
        <?php foreach ($list as $t): ?>
          <?php include __DIR__ . '/_card.php'; ?>
        <?php endforeach; ?>
        <?php if (!$list): ?>
          <p class="empty-col">Keine Aufgaben</p>
        <?php endif; ?>
      </div>
      <?php else: ?>
        <?php foreach ($lanes as $lane): ?>
          <?php $laneCards = array_filter($list, function ($row) use ($laneOf, $lane) { return $laneOf($row) === $lane['key']; }); ?>
          <div class="lane" data-lane-key="<?= h($lane['key']) ?>">
            <button type="button" class="lane-head" data-lane-toggle="<?= h($lane['key']) ?>" aria-expanded="true" title="Zeile ein- oder ausklappen"><span class="lane-chevron" aria-hidden="true">▾</span><span class="lane-name"><?= h($lane['name']) ?></span><span class="lane-count"><?= count($laneCards) ?></span></button>
            <div class="cards lane-cards" data-cards="<?= (int)$bucket['id'] ?>" data-lane="<?= h($lane['key']) ?>">
              <?php foreach ($laneCards as $t): ?>
                <?php include __DIR__ . '/_card.php'; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (!$lanes): ?>
          <div class="cards" data-cards="<?= (int)$bucket['id'] ?>"><p class="empty-col">Keine Aufgaben</p></div>
        <?php endif; ?>
      <?php endif; ?>
      <button type="button" class="add-card" data-action="new-ticket" data-bucket="<?= (int)$bucket['id'] ?>"><?= icon('plus') ?><span>Aufgabe</span></button>
    </section>
  <?php endforeach; ?>
  <?php if ($canEditColumns): ?>
    <button type="button" class="add-bucket" data-action="new-bucket" title="Neue Spalte anlegen"><?= icon('plus') ?><span>Spalte</span></button>
  <?php endif; ?>
</div>

<dialog id="laneDialog" class="dialog filter-dialog">
  <form class="dialog-form" id="laneForm">
    <header class="dlg-head">
      <h2>Gruppieren (Swimlanes)</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <fieldset class="lane-modes">
        <legend>Board gruppieren nach</legend>
        <?php foreach (['' => ['Keine Zeilen', 'Alle Karten einer Spalte untereinander.'], 'assignee' => ['Bearbeiter', 'Eine Zeile pro Person. Ziehen in eine andere Zeile ändert den Bearbeiter.'], 'epic' => ['Epic', 'Eine Zeile pro Epic. Ziehen in eine andere Zeile ändert das Epic.'], 'jql' => ['Eigene Zeilen (JQL)', 'Zeilen nach deinen Abfragen, unten einrichten. Ziehen ändert nur die Spalte.']] as $modeValue => $modeText): ?>
          <label class="lane-mode<?= $laneMode === $modeValue ? ' selected' : '' ?>">
            <input type="radio" name="lane_mode" value="<?= h($modeValue) ?>" data-lanes-select <?= $laneMode === $modeValue ? 'checked' : '' ?>>
            <span><strong><?= h($modeText[0]) ?></strong><small><?= h($modeText[1]) ?></small></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <h3 class="lane-section-title">Eigene Zeilen</h3>
      <p class="hint">Jede Karte landet in der ersten Zeile, deren JQL passt, der Rest unter „Sonstige“. Gilt für alle im Projekt. Beim Tippen schlägt die JQL-Eingabe Felder und Werte vor (Strg+Leertaste öffnet die Liste).</p>
      <div class="filter-list">
        <?php if (!$customLanes): ?>
          <p class="muted">Noch keine eigenen Zeilen. Lege unten eine an.</p>
        <?php else: ?>
          <?php foreach ($customLanes as $index => $customLane): ?>
            <div class="filter-row">
              <div class="filter-info">
                <strong><?= h($customLane['name']) ?></strong>
                <code><?= h($customLane['jql']) ?></code>
              </div>
              <button type="button" class="icon-btn" data-lane-move="<?= (int)$customLane['id'] ?>" data-up="1" title="Nach oben" <?= $index === 0 ? 'disabled' : '' ?>>▲</button>
              <button type="button" class="icon-btn" data-lane-move="<?= (int)$customLane['id'] ?>" data-up="0" title="Nach unten" <?= $index === count($customLanes) - 1 ? 'disabled' : '' ?>>▼</button>
              <button type="button" class="btn small ghost" data-lane-edit data-id="<?= (int)$customLane['id'] ?>" data-name="<?= h($customLane['name']) ?>" data-jql="<?= h($customLane['jql']) ?>">Bearbeiten</button>
              <button type="button" class="btn small danger ghost" data-lane-delete data-id="<?= (int)$customLane['id'] ?>" data-name="<?= h($customLane['name']) ?>">Löschen</button>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <input type="hidden" name="id" value="">
      <label class="field">Name
        <input name="name" maxlength="60" required placeholder="z. B. Dringend">
      </label>
      <label class="field">JQL-Abfrage
        <textarea name="jql" rows="3" spellcheck="false" required placeholder="priority IN (high, urgent)"></textarea>
      </label>
      <details class="more-fields">
        <summary>Beispiele</summary>
        <div class="more-fields-body hint">
          <p><code>priority IN (high, urgent)</code> · <code>due &lt;= +7d</code> · <code>assignee = currentUser()</code> · <code>label = "Wichtig"</code> · <code>type = story</code></p>
        </div>
      </details>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn ghost" id="laneNew">Neu</button>
      <span class="spacer"></span>
      <button type="button" class="btn ghost" data-close>Schließen</button>
      <button type="submit" class="btn primary">Speichern</button>
    </div>
  </form>
</dialog>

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
