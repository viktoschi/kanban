<?php
/** @var string $searchMode */
/** @var array $searchFilters */
/** @var string $jql */
/** @var string $jqlError */
/** @var string $saveJql */
/** @var array $searchResults */
/** @var int $searchTotal */
/** @var int $searchPage */
/** @var int $searchPages */
/** @var array $searchLabelsByTicket */
/** @var array $searchUsers */
/** @var array $searchBuckets */
/** @var array $searchLabels */
/** @var array $searchEpics */
/** @var array $user */

$isAdvanced = $searchMode === 'advanced';
$priorityMap = priorities();
$saveJql = trim((string)($saveJql ?? ''));
$canSaveSearch = $saveJql !== '';

$pageParams = $_GET;
unset($pageParams['page']);
$pageBase = 'index.php?' . http_build_query($pageParams);
$pageUrl = function (int $page) use ($pageBase): string {
    return $pageBase . '&page=' . $page;
};

$perParams = $_GET;
unset($perParams['per'], $perParams['page']);
$perBase = 'index.php?' . http_build_query($perParams);

$searchColumns = search_columns();
$searchDefaultColumns = search_column_defaults();
$activeSort = (string)($_GET['sort'] ?? '');
if ($activeSort === '' && !$isAdvanced) {
    $activeSort = (string)$searchFilters['sort'];
}
$activeDir = strtolower((string)($_GET['dir'] ?? ''));
if ($activeDir === '' && !$isAdvanced) {
    $activeDir = strtolower((string)($searchFilters['dir'] ?? ''));
}
if ($activeDir === '' && $activeSort !== '') {
    $activeDir = search_sort_default_dir($activeSort);
}

$sortParams = $_GET;
unset($sortParams['page'], $sortParams['sort'], $sortParams['dir'], $sortParams['export'], $sortParams['cols']);
$sortBase = 'index.php?' . http_build_query($sortParams);
$sortUrl = function (string $sort) use ($sortBase, $activeSort, $activeDir): string {
    if ($activeSort === $sort) {
        $dir = $activeDir === 'desc' ? 'asc' : 'desc';
    } else {
        $dir = search_sort_default_dir($sort);
    }
    return $sortBase . '&sort=' . rawurlencode($sort) . '&dir=' . $dir;
};

$exportParams = $_GET;
unset($exportParams['page'], $exportParams['export'], $exportParams['cols']);
$exportBase = 'index.php?' . http_build_query($exportParams);
?>
<?php
/* Auswahl in der Filterzeile; ohne Wahl steht dort, wonach sie filtert */
$pick = function (string $name, string $label, array $options) use ($searchFilters): string {
    $html = '<option value="">' . h($label) . '</option>';
    foreach ($options as $value => $text) {
        $html .= '<option value="' . h((string)$value) . '"' . ($searchFilters[$name] === (string)$value ? ' selected' : '') . '>' . h((string)$text) . '</option>';
    }
    return $html;
};
$people = [];
foreach ($searchUsers as $person) {
    $people[(int)$person['id']] = $person['display_name'] . ((int)$person['is_active'] === 1 ? '' : ' (inaktiv)');
}
if (isset($people[(int)$user['id']])) {
    $people = [(int)$user['id'] => $user['display_name'] . ' (du)'] + $people;
}
$sorts = [];
foreach ($searchColumns as $columnMeta) {
    if (!empty($columnMeta['sort'])) {
        $sorts[$columnMeta['sort']] = $columnMeta['label'];
    }
}
$moreFilters = count(array_filter([$searchFilters['label'], $searchFilters['epic'], $searchFilters['type']], static fn($value) => $value !== ''));
ob_start();
?>
<details class="menu list-saved">
  <summary class="chip"><?= icon('filter') ?><span>Gespeichert</span></summary>
  <div class="menu-box">
    <?php foreach (saved_searches_all() as $saved): ?>
      <a href="<?= h(project_url('search', ['saved' => (int)$saved['id']])) ?>"><?= icon('search') ?><span><?= h($saved['name']) ?></span></a>
    <?php endforeach; ?>
    <button type="button" id="saveSearchOpen"<?= $canSaveSearch ? '' : ' disabled title="Erst Filter setzen oder JQL eingeben"' ?>><?= icon('plus') ?><span>Diese Suche speichern</span></button>
    <a href="<?= h(project_url('searches')) ?>"><?= icon('settings') ?><span>Verwalten</span></a>
  </div>
</details>
<?php $savedMenu = ob_get_clean(); ?>

<?php if (!$isAdvanced): ?>
  <form class="list-bar" method="get" action="index.php">
    <input type="hidden" name="view" value="search">
    <input type="hidden" name="project" value="<?= h($_GET['project']) ?>">
    <label class="searchbox"><?= icon('search') ?>
      <input type="search" name="q" value="<?= h($searchFilters['q']) ?>" placeholder="Liste durchsuchen …" aria-label="Liste durchsuchen">
    </label>
    <div class="list-chips">
      <select name="bucket" data-autosubmit aria-label="Status"><?= $pick('bucket', 'Status: alle', array_column($searchBuckets, 'name', 'id')) ?></select>
      <select name="assignee" data-autosubmit aria-label="Bearbeiter"><?= $pick('assignee', 'Person: alle', ['none' => 'Niemand'] + $people) ?></select>
      <select name="due" data-autosubmit aria-label="Frist"><?= $pick('due', 'Frist: alle', ['overdue' => 'Überfällig', 'today' => 'Heute', 'week' => 'Nächste 7 Tage', 'month' => 'Nächste 30 Tage', 'none' => 'Ohne Frist']) ?></select>
      <select name="priority" data-autosubmit aria-label="Priorität"><?= $pick('priority', 'Priorität: alle', $priorityMap) ?></select>
      <details class="menu list-more">
        <summary class="chip<?= $moreFilters ? ' on' : '' ?>"><?= icon('plus') ?><span>Mehr Filter<?= $moreFilters ? ' · ' . $moreFilters : '' ?></span></summary>
        <div class="menu-box">
          <label class="field">Label<select name="label"><?= $pick('label', 'Alle', ['none' => 'Ohne Label'] + array_column($searchLabels, 'name', 'id')) ?></select></label>
          <label class="field">Epic<select name="epic"><?= $pick('epic', 'Alle', ['none' => 'Kein Epic'] + array_column($searchEpics, 'title', 'id')) ?></select></label>
          <label class="field">Typ<select name="type"><?= $pick('type', 'Alle', ['task' => 'Aufgaben', 'story' => 'Storys', 'epic' => 'Epics']) ?></select></label>
          <label class="field">Sortierung<select name="sort"><?= $pick('sort', 'Wie am Board', $sorts) ?></select></label>
          <label class="field">Richtung<select name="dir"><?= $pick('dir', 'Standard', ['asc' => 'Aufsteigend', 'desc' => 'Absteigend']) ?></select></label>
          <button type="submit" class="btn primary">Anwenden</button>
        </div>
      </details>
      <?php if (array_filter($searchFilters, static fn($value, $name) => $value !== '' && !in_array($name, ['sort', 'dir'], true), ARRAY_FILTER_USE_BOTH)): ?>
        <a class="icon-btn" href="<?= h(project_url('search')) ?>" title="Filter zurücksetzen" aria-label="Filter zurücksetzen"><?= icon('x') ?></a>
      <?php endif; ?>
      <span class="grow"></span>
      <a class="chip" href="<?= h(project_url('search', ['mode' => 'advanced'])) ?>" title="Mit einer JQL-Abfrage filtern"><?= icon('code') ?><span>JQL</span></a>
      <?= $savedMenu ?>
    </div>
  </form>
<?php else: ?>
  <form class="list-jql" id="jqlForm" method="post" action="<?= h(project_url('search')) ?>">
    <input type="hidden" name="form" value="search">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="jql" id="jqlEncoded" value="">
    <label class="field">JQL-Abfrage
      <textarea id="jqlInput" rows="3" spellcheck="false" placeholder='assignee = currentUser() AND status != "Erledigt" ORDER BY due ASC'><?= h($jql) ?></textarea>
    </label>
    <div class="list-chips">
      <button type="submit" class="btn primary"><?= icon('search') ?> Ausführen</button>
      <span class="hint">Beim Tippen erscheinen Vorschläge für Felder, Operatoren und Werte. Strg+Leertaste öffnet sie, Esc schließt sie.</span>
      <span class="grow"></span>
      <a class="chip" href="<?= h(project_url('search')) ?>"><?= icon('list') ?><span>Einfache Filter</span></a>
      <?= $savedMenu ?>
    </div>
    <details class="jql-help">
      <summary>Felder, Operatoren und Beispiele</summary>
      <div class="jql-help-grid">
        <div>
          <strong>Felder</strong>
          <p><code>text</code>, <code>title</code>, <code>summary</code>, <code>description</code>, <code>status</code>/<code>bucket</code>, <code>assignee</code>, <code>priority</code>, <code>label</code>, <code>epic</code>, <code>type</code> (task, story, epic), <code>due</code>, <code>created</code>, <code>updated</code>, <code>id</code></p>
          <strong>Operatoren</strong>
          <p><code>=</code>, <code>!=</code>, <code>~</code> (enthält), <code>!~</code>, <code>IN (…)</code>, <code>NOT IN (…)</code>, <code>IS EMPTY</code>, <code>IS NOT EMPTY</code>, <code>&lt;</code>, <code>&lt;=</code>, <code>&gt;</code>, <code>&gt;=</code>, <code>AND</code>, <code>OR</code>, <code>NOT</code>, Klammern</p>
        </div>
        <div>
          <strong>Beispiele</strong>
          <p><code>assignee = currentUser() AND status != "Erledigt"</code></p>
          <p><code>priority IN (high, urgent) AND due &lt; today()</code></p>
          <p><code>label = "Website" AND text ~ "adventskalender"</code></p>
          <p><code>type = epic OR epic = "epic1"</code></p>
          <p><code>created &gt;= -7d ORDER BY created DESC</code></p>
          <p><code>due IS EMPTY AND assignee = none</code></p>
        </div>
      </div>
    </details>
  </form>
<?php endif; ?>

<dialog id="saveSearchDialog" class="dialog small">
  <form class="dialog-form" id="saveSearchForm">
    <header class="dlg-head">
      <h2>Suche speichern</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <p class="hint">Gespeicherte Suchen sind für alle Benutzer sichtbar und können von allen gelöscht werden.</p>
      <label class="field">Name
        <input id="saveSearchName" name="name" maxlength="80" required placeholder="z. B. Offene Website-Aufgaben">
      </label>
      <label class="field">JQL-Abfrage
        <textarea id="saveSearchJql" rows="4" readonly><?= h($saveJql) ?></textarea>
      </label>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Speichern</button>
    </div>
  </form>
</dialog>

<div class="search-result-head">
  <div data-part="list-count">
    <h2><?= (int)$searchTotal ?> <?= $searchTotal === 1 ? 'Aufgabe' : 'Aufgaben' ?></h2>
    <?php if ($searchPages > 1): ?>
      <span class="muted">Seite <?= (int)$searchPage ?> von <?= (int)$searchPages ?></span>
    <?php endif; ?>
  </div>
  <div class="search-head-tools">
    <details class="col-picker" id="searchColumnPicker">
      <summary class="btn small ghost" title="Sichtbare Spalten wählen"><?= icon('dots') ?><span>Spalten</span></summary>
      <div class="col-picker-menu">
        <p class="muted">Sichtbare Spalten</p>
        <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
          <label class="check col-check">
            <input type="checkbox" data-col-toggle="<?= h($columnKey) ?>"<?= in_array($columnKey, $searchDefaultColumns, true) ? ' checked' : '' ?>>
            <span><?= h($columnMeta['label']) ?></span>
          </label>
        <?php endforeach; ?>
        <div class="col-picker-actions">
          <button type="button" class="btn small ghost" data-cols-reset>Standard</button>
          <button type="button" class="btn small ghost" data-cols-all>Alle</button>
        </div>
      </div>
    </details>
    <a class="btn small ghost" id="searchExport" href="<?= h($exportBase . '&export=csv') ?>" data-base="<?= h($exportBase) ?>" title="Alle Treffer als CSV exportieren"><?= icon('download') ?><span>CSV</span></a>
    <label class="search-per"><span>Pro Seite</span>
      <select id="searchPerPage" data-base="<?= h($perBase) ?>">
        <?php foreach ([25, 50, 100, 200] as $perOption): ?>
          <option value="<?= $perOption ?>" <?= $searchPerPage === $perOption ? 'selected' : '' ?>><?= $perOption ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
</div>

<style>
  <?php foreach (array_keys($searchColumns) as $columnKey): ?>
  body:has([data-col-toggle="<?= h($columnKey) ?>"]:not(:checked)) [data-col="<?= h($columnKey) ?>"] { display: none !important; }
  <?php endforeach; ?>
</style>
<script nonce="<?= h(csp_nonce()) ?>">
(function () {
  // Gemerkte Spalten vor dem ersten Zeichnen; später dazugekommene Standardspalten sind an
  try {
    var stored = JSON.parse(localStorage.getItem('kanban-search-cols-<?= (int)$user['id'] ?>'));
    var early = Array.isArray(stored); // Form aus den ersten Fassungen
    var cols = early ? stored : stored.cols;
    var known = early ? ['id', 'title', 'status', 'assignee', 'priority', 'due', 'labels', 'epic', 'created', 'updated', 'type'] : stored.known;
    document.querySelectorAll('[data-col-toggle]').forEach(function (box) {
      var key = box.dataset.colToggle;
      box.checked = cols.indexOf(key) !== -1 || (box.defaultChecked && known.indexOf(key) === -1);
    });
  } catch (e) {}
})();
</script>

<?php
/* Felder, die sich in der Zeile ändern lassen */
$cellTitles = [
    'title' => 'Titel ändern', 'status' => 'Status ändern', 'assignee' => 'Person ändern', 'priority' => 'Priorität ändern',
    'due' => 'Frist ändern', 'start_date' => 'Startdatum ändern', 'labels' => 'Labels ändern', 'epic' => 'Epic ändern',
    'repeat' => 'Wiederholung ändern',
];
?>
<div class="table-wrap">
<div data-part="list">
<?php if ($jqlError !== ''): ?>
  <div class="card-panel search-empty">
    <p class="search-error"><?= h($jqlError) ?></p>
    <p class="muted">Bitte die Abfrage korrigieren oder die einfachen Filter verwenden.</p>
  </div>
<?php elseif (!$searchResults): ?>
  <div class="card-panel search-empty">
    <p class="muted">Keine Aufgabe passt dazu.</p>
  </div>
<?php else: ?>
    <table class="table search-table">
      <thead>
        <tr>
          <th class="search-check-col"><input type="checkbox" id="searchSelectAll" aria-label="Alle auf dieser Seite auswählen"></th>
          <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
            <th data-col="<?= h($columnKey) ?>">
              <?php if (!empty($columnMeta['sort'])): ?>
                <?php $isActiveSort = $activeSort === $columnMeta['sort']; ?>
                <a class="sort-link<?= $isActiveSort ? ' active' : '' ?>" href="<?= h($sortUrl($columnMeta['sort'])) ?>" title="<?= $isActiveSort && $activeDir === 'desc' ? 'Aufsteigend sortieren' : 'Absteigend sortieren' ?>">
                  <?= h($columnMeta['label']) ?><span class="sort-arrow"><?= $isActiveSort ? ($activeDir === 'desc' ? '↓' : '↑') : '↕' ?></span>
                </a>
              <?php else: ?>
                <?= h($columnMeta['label']) ?>
              <?php endif; ?>
            </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($searchResults as $result): ?>
          <?php
          $isEpic = (int)$result['is_epic'] === 1;
          $due = due_info($result['due_date'] ?? null);
          $prio = priority_meta((string)$result['priority']);
          $resultLabels = $searchLabelsByTicket[(int)$result['id']] ?? [];
          $resultKey = ticket_key((int)$result['id'], (int)$result['project_id']);
          $excerpt = trim(preg_replace('/\s+/u', ' ', (string)$result['description']) ?? '');
          if ($excerpt === '') {
              $excerpt = markdown_plain((string)($result['summary'] ?? ''));
          }
          ?>
          <tr data-id="<?= (int)$result['id'] ?>" data-key="<?= h($resultKey) ?>" data-type="<?= $isEpic ? 'epic' : h((string)$result['issue_type']) ?>" data-title="<?= h($result['title']) ?>" data-repeat="<?= h(repeat_value($result['repeat_rule'])) ?>" data-bucket="<?= (int)$result['bucket_id'] ?>" data-who="<?= (int)$result['assignee_id'] ?>" data-prio="<?= h($result['priority']) ?>" data-start="<?= h($result['start_date']) ?>" data-due="<?= h($result['due_date']) ?>" data-labels="<?= h(implode(',', array_column($resultLabels, 'id'))) ?>" data-epic="<?= (int)$result['epic_id'] ?>">
            <td class="search-check-col"><input type="checkbox" class="search-check" value="<?= (int)$result['id'] ?>" aria-label="Aufgabe <?= h($resultKey) ?> auswählen"></td>
            <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
              <?php
              $cellTag = isset($cellTitles[$columnKey]) && !($isEpic && in_array($columnKey, ['epic', 'repeat'], true))
                  ? '<button type="button" class="list-cell" data-cell="' . h($columnKey) . '" tabindex="-1"' . ($columnKey === 'title' ? '' : ' aria-haspopup="menu" aria-expanded="false"') . ' title="' . h($cellTitles[$columnKey]) . '">'
                  : '';
              // Titel und Epic sind Links; dort sitzt daneben ein Stift
              $cellLinked = $columnKey === 'title' || ($columnKey === 'epic' && !empty($result['epic_id']) && !empty($result['epic_title']));
              ?>
              <td data-col="<?= h($columnKey) ?>"<?= $columnKey === 'title' ? ' class="search-title-cell"' : '' ?>>
                <?= $cellLinked ? '' : $cellTag ?>
                <?php if ($columnKey === 'id'): ?>
                  <span class="search-id"><?= h($resultKey) ?></span>
                <?php elseif ($columnKey === 'title'): ?>
                  <a class="search-title" data-open="<?= (int)$result['id'] ?>" data-project="<?= (int)$result['project_id'] ?>" href="<?= h(ticket_url((int)$result['id'], (int)$result['project_id'])) ?>"><?php
                    if ($isEpic): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php endif; ?><?= h($result['title']) ?></a>
                  <?= $cellTag . icon('pen') ?></button>
                  <?php if ($excerpt !== ''): ?><span class="search-excerpt"><?= h(mb_substr($excerpt, 0, 120)) ?><?= mb_strlen($excerpt) > 120 ? '…' : '' ?></span><?php endif; ?>
                <?php elseif ($columnKey === 'status'): ?>
                  <span class="status-pill" style="--c:<?= h($result['bucket_color']) ?>"><?= h($result['bucket_name']) ?></span>
                <?php elseif ($columnKey === 'assignee'): ?>
                  <?php if (!empty($result['assignee_id'])): ?>
                    <span class="search-assignee"><?= avatar(['display_name' => $result['assignee_name'], 'color' => $result['assignee_color']], 'sm') ?><span><?= h($result['assignee_name']) ?></span></span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'priority'): ?>
                  <span class="search-prio prio-<?= h((string)$result['priority']) ?>" style="--p:<?= h($prio['color']) ?>"><?= h($prio['label']) ?></span>
                <?php elseif ($columnKey === 'score'): ?>
                  <?php if (isset($result['score_value']) && $result['score_value'] !== null): ?>
                    <span class="score-badge <?= h(score_class((int)$result['score_value'])) ?>" title="Score <?= (int)$result['score_value'] ?>/100 (<?= (int)($result['rating_count'] ?? 0) ?> Bewertungen)"><?= (int)$result['score_value'] ?></span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'due'): ?>
                  <?php if ($due): ?>
                    <span class="due <?= h($due['class']) ?>" title="<?= h($due['title']) ?>"><?= icon('clock') ?><span><?= h($due['label']) ?></span></span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                  <?= repeat_mark($result) ?>
                <?php elseif ($columnKey === 'repeat'): ?>
                  <?= $result['repeat_rule'] !== '' ? h(repeat_label($result['repeat_rule'])) : '<span class="cell-empty">–</span>' ?>
                <?php elseif ($columnKey === 'labels'): ?>
                  <?php if ($resultLabels): ?>
                    <span class="search-label-list">
                      <?php foreach (array_slice($resultLabels, 0, 3) as $resultLabel): ?>
                        <span class="label-chip" style="--c:<?= h($resultLabel['color']) ?>"><?= h($resultLabel['name']) ?></span>
                      <?php endforeach; ?>
                      <?php if (count($resultLabels) > 3): ?><span class="label-more">+<?= count($resultLabels) - 3 ?></span><?php endif; ?>
                    </span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'epic'): ?>
                  <?php if (!empty($result['epic_id']) && !empty($result['epic_title'])): ?>
                    <a class="search-epic-link" data-open="<?= (int)$result['epic_id'] ?>" data-project="<?= (int)$result['project_id'] ?>" href="<?= h(ticket_url((int)$result['epic_id'], (int)$result['project_id'])) ?>"><?= icon('epic') ?><span><?= h($result['epic_title']) ?></span></a>
                    <?= $cellTag . icon('pen') ?></button>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'checklist'): ?>
                  <?php if ((int)($result['checklist_total'] ?? 0) > 0): ?>
                    <span class="search-count" title="Checkliste: <?= (int)$result['checklist_done'] ?> von <?= (int)$result['checklist_total'] ?> erledigt"><?= (int)$result['checklist_done'] ?>/<?= (int)$result['checklist_total'] ?></span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'comments'): ?>
                  <span class="search-count"><?= (int)($result['comment_count'] ?? 0) ?></span>
                <?php elseif ($columnKey === 'files'): ?>
                  <span class="search-count"><?= (int)($result['file_count'] ?? 0) ?></span>
                <?php elseif ($columnKey === 'relations'): ?>
                  <?php if ((int)($result['relation_count'] ?? 0) > 0): ?>
                    <span class="search-relations<?= (int)($result['blockers_open'] ?? 0) > 0 ? ' blocked' : '' ?>" title="<?= (int)$result['relation_count'] ?> Verknüpfungen · <?= (int)($result['blockers_open'] ?? 0) ?> offene Blocker"><?= icon('chain') ?><span><?= (int)$result['relation_count'] ?></span></span>
                  <?php else: ?>
                    <span class="cell-empty">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'created'): ?>
                  <span class="muted"><?= h(fmt_datetime($result['created_at'])) ?></span>
                <?php elseif ($columnKey === 'updated'): ?>
                  <span class="muted"><?= h(fmt_datetime($result['updated_at'])) ?></span>
                <?php elseif ($columnKey === 'type'): ?>
                  <?php if ($isEpic): ?>
                    <span class="search-type epic"><?= icon('epic') ?><span>Epic</span></span>
                  <?php else: ?>
                    <?php $resultType = (string)($result['issue_type'] ?? 'task'); ?>
                    <span class="search-type type-<?= h($resultType) ?>"><?= $resultType !== 'task' ? issue_type_icon($resultType) : '' ?><span><?= h(issue_type_label($result)) ?></span></span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'requester'): ?>
                  <?= $result['requester_name'] !== '' ? '<span title="' . h($result['requester_email']) . '">' . h($result['requester_name']) . '</span>' : '<span class="cell-empty">–</span>' ?>
                <?php else: ?>
                  <?php $autoValue = (string)($result[$columnKey] ?? ''); ?>
                  <?php if ($autoValue === ''): ?>
                    <span class="cell-empty">–</span>
                  <?php elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $autoValue) === 1): ?>
                    <span class="muted"><?= h(fmt_date($autoValue)) ?></span>
                  <?php elseif (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $autoValue) === 1): ?>
                    <span class="muted"><?= h(fmt_datetime($autoValue)) ?></span>
                  <?php else: ?>
                    <span class="search-auto-value"><?= h(mb_strlen($autoValue) > 160 ? mb_substr($autoValue, 0, 157) . '…' : $autoValue) ?></span>
                  <?php endif; ?>
                <?php endif; ?>
                <?= $cellTag !== '' && !$cellLinked ? '</button>' : '' ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
<?php endif; ?>
</div>
</div>

<div class="search-pagination" data-part="list-pages">
  <?php if ($searchPages > 1): ?>
      <?php if ($searchPage > 1): ?>
        <a class="btn small ghost" href="<?= h($pageUrl($searchPage - 1)) ?>"><?= icon('left') ?> Zurück</a>
      <?php endif; ?>
      <span class="muted">Seite <?= (int)$searchPage ?> von <?= (int)$searchPages ?></span>
      <?php if ($searchPage < $searchPages): ?>
        <a class="btn small ghost" href="<?= h($pageUrl($searchPage + 1)) ?>">Weiter <?= icon('right') ?></a>
      <?php endif; ?>
  <?php endif; ?>
</div>

<div class="bulk-bar" id="bulkBar" hidden>
  <span class="bulk-count"><strong data-bulk-count>0</strong> ausgewählt</span>
  <button type="button" class="btn small primary" id="bulkEditOpen"><?= icon('dots') ?> Bearbeiten</button>
  <?php $bulkMoveProjects = array_values(array_filter(projects_all(), static fn($p) => (int)$p['id'] !== current_project_id())); ?>
  <?php if ($bulkMoveProjects): ?>
  <button type="button" class="btn small ghost" id="bulkMoveOpen"><?= icon('folder') ?> Verschieben</button>
  <?php endif; ?>
  <button type="button" class="btn small ghost" id="bulkArchive"><?= icon('archive') ?> Archivieren</button>
  <?php if (is_project_admin($user, current_project_id())): ?>
  <button type="button" class="icon-btn danger-text" id="bulkDelete" title="Löschen" aria-label="Löschen"><?= icon('trash') ?></button>
  <?php endif; ?>
  <button type="button" class="icon-btn" id="bulkClear" title="Auswahl aufheben"><?= icon('x') ?></button>
</div>

<?php if (!empty($bulkMoveProjects)): ?>
<dialog id="bulkMoveDialog" class="dialog">
  <form class="dialog-form" id="bulkMoveForm">
    <header class="dlg-head">
      <h2>In anderes Projekt verschieben</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <p class="muted"><strong data-bulk-count>0</strong> ausgewählt. Jede Aufgabe bekommt im Zielprojekt einen neuen Schlüssel; der alte führt weiter zur Aufgabe.</p>
      <label class="field">Zielprojekt
        <select name="project_id" required>
          <option value="">– bitte wählen –</option>
          <?php foreach ($bulkMoveProjects as $moveProject): ?>
            <option value="<?= (int)$moveProject['id'] ?>"><?= h($moveProject['name']) ?><?= ($moveProject['short_code'] ?? '') !== '' ? ' (' . h($moveProject['short_code']) . ')' : '' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <p class="muted">Mit wandern: Kommentare, Checkliste, Dateien, Zeichnungen, Verlauf und Verknüpfungen. Spalte und Labels werden nach Namen zugeordnet (fehlende Labels werden angelegt, sonst erste Spalte). Bearbeiter bleiben nur, wenn sie im Zielprojekt Mitglied sind; ein Epic nur, wenn es mitverschoben wird.</p>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Verschieben</button>
    </div>
  </form>
</dialog>
<?php endif; ?>
<dialog id="bulkDialog" class="dialog">
  <form class="dialog-form" id="bulkEditForm">
    <header class="dlg-head">
      <h2>Mehrere Aufgaben bearbeiten</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <p class="muted"><strong data-bulk-count>0</strong> ausgewählt. Nur geänderte Felder werden übernommen.</p>
      <div class="grid-2">
        <label class="field">Status
          <select name="bucket_id">
            <option value="">unverändert</option>
            <?php foreach ($searchBuckets as $bulkBucket): ?>
              <option value="<?= (int)$bulkBucket['id'] ?>"><?= h($bulkBucket['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Bearbeiter
          <select name="assignee_id">
            <option value="">unverändert</option>
            <option value="none">Niemand</option>
            <?php foreach ($searchUsers as $bulkUser): ?>
              <option value="<?= (int)$bulkUser['id'] ?>"><?= h($bulkUser['display_name']) ?><?= (int)$bulkUser['is_active'] === 1 ? '' : ' (inaktiv)' ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Priorität
          <select name="priority">
            <option value="">unverändert</option>
            <?php foreach ($priorityMap as $bulkPriorityKey => $bulkPriorityLabel): ?>
              <option value="<?= h($bulkPriorityKey) ?>"><?= h($bulkPriorityLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Frist
          <select name="due_mode">
            <option value="">unverändert</option>
            <option value="set">Datum setzen</option>
            <option value="clear">Frist entfernen</option>
          </select>
        </label>
      </div>
      <div class="grid-2">
        <label class="field" id="bulkDueWrap" hidden>Fällig am
          <input type="date" name="due_date">
        </label>
        <label class="field">Epic
          <select name="epic_id">
            <option value="">unverändert</option>
            <option value="none">Kein Epic</option>
            <?php foreach ($searchEpics as $bulkEpic): ?>
              <option value="<?= (int)$bulkEpic['id'] ?>"><?= h($bulkEpic['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="grid-2">
        <label class="field">Label hinzufügen
          <select name="add_label_id">
            <option value="">–</option>
            <?php foreach ($searchLabels as $bulkLabel): ?>
              <option value="<?= (int)$bulkLabel['id'] ?>"><?= h($bulkLabel['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">Label entfernen
          <select name="remove_label_id">
            <option value="">–</option>
            <?php foreach ($searchLabels as $bulkLabel): ?>
              <option value="<?= (int)$bulkLabel['id'] ?>"><?= h($bulkLabel['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </div>
    <div class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Übernehmen</button>
    </div>
  </form>
</dialog>
