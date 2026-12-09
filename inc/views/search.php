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
$advancedUrl = 'index.php?view=search&mode=advanced';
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
<div class="search-modes">
  <a class="chip <?= !$isAdvanced ? 'active' : '' ?>" href="index.php?view=search"><?= icon('search') ?><span>Standard</span></a>
  <a class="chip <?= $isAdvanced ? 'active' : '' ?>" href="<?= h($advancedUrl) ?>"><?= icon('code') ?><span>Erweitert (JQL)</span></a>
  <span class="spacer"></span>
  <button type="button" class="btn small ghost" id="saveSearchOpen" <?= $canSaveSearch ? '' : 'disabled' ?> title="<?= $canSaveSearch ? 'Aktuelle Suche für alle speichern' : 'Erst Filter oder JQL eingeben' ?>"><?= icon('plus') ?><span>Suche speichern</span></button>
  <a class="btn small ghost" href="index.php?view=searches"><?= icon('filter') ?><span>Gespeicherte Suchen</span></a>
</div>

<?php if (!$isAdvanced): ?>
  <form class="search-form card-panel" method="get" action="index.php">
    <input type="hidden" name="view" value="search">
    <input type="hidden" name="mode" value="standard">
    <div class="search-grid">
      <label class="field search-wide">Textsuche
        <input type="search" name="q" value="<?= h($searchFilters['q']) ?>" placeholder="Titel, Kurzbeschreibung oder Zusammenfassung …">
      </label>
      <label class="field">Bearbeiter
        <select name="assignee">
          <option value="">Alle</option>
          <option value="none" <?= $searchFilters['assignee'] === 'none' ? 'selected' : '' ?>>Niemand</option>
          <?php foreach ($searchUsers as $searchUser): ?>
            <option value="<?= (int)$searchUser['id'] ?>" <?= $searchFilters['assignee'] === (string)(int)$searchUser['id'] ? 'selected' : '' ?>><?= h($searchUser['display_name']) ?><?= (int)$searchUser['is_active'] === 1 ? '' : ' (inaktiv)' ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Status
        <select name="bucket">
          <option value="">Alle</option>
          <?php foreach ($searchBuckets as $searchBucket): ?>
            <option value="<?= (int)$searchBucket['id'] ?>" <?= $searchFilters['bucket'] === (string)(int)$searchBucket['id'] ? 'selected' : '' ?>><?= h($searchBucket['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Priorität
        <select name="priority">
          <option value="">Alle</option>
          <?php foreach ($priorityMap as $priorityKey => $priorityLabel): ?>
            <option value="<?= h($priorityKey) ?>" <?= $searchFilters['priority'] === $priorityKey ? 'selected' : '' ?>><?= h($priorityLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Label
        <select name="label">
          <option value="">Alle</option>
          <option value="none" <?= $searchFilters['label'] === 'none' ? 'selected' : '' ?>>Ohne Label</option>
          <?php foreach ($searchLabels as $searchLabel): ?>
            <option value="<?= (int)$searchLabel['id'] ?>" <?= $searchFilters['label'] === (string)(int)$searchLabel['id'] ? 'selected' : '' ?>><?= h($searchLabel['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Epic
        <select name="epic">
          <option value="">Alle</option>
          <option value="none" <?= $searchFilters['epic'] === 'none' ? 'selected' : '' ?>>Kein Epic</option>
          <?php foreach ($searchEpics as $searchEpic): ?>
            <option value="<?= (int)$searchEpic['id'] ?>" <?= $searchFilters['epic'] === (string)(int)$searchEpic['id'] ? 'selected' : '' ?>><?= h($searchEpic['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Frist
        <select name="due">
          <option value="">Alle</option>
          <option value="overdue" <?= $searchFilters['due'] === 'overdue' ? 'selected' : '' ?>>Überfällig</option>
          <option value="today" <?= $searchFilters['due'] === 'today' ? 'selected' : '' ?>>Heute</option>
          <option value="week" <?= $searchFilters['due'] === 'week' ? 'selected' : '' ?>>Nächste 7 Tage</option>
          <option value="month" <?= $searchFilters['due'] === 'month' ? 'selected' : '' ?>>Nächste 30 Tage</option>
          <option value="none" <?= $searchFilters['due'] === 'none' ? 'selected' : '' ?>>Ohne Frist</option>
        </select>
      </label>
      <label class="field">Typ
        <select name="type">
          <option value="">Alle</option>
          <option value="task" <?= $searchFilters['type'] === 'task' ? 'selected' : '' ?>>Aufgaben</option>
          <option value="story" <?= $searchFilters['type'] === 'story' ? 'selected' : '' ?>>Storys</option>
          <option value="epic" <?= $searchFilters['type'] === 'epic' ? 'selected' : '' ?>>Epics</option>
        </select>
      </label>
      <label class="field">Sortierung
        <select name="sort">
          <option value="board" <?= $searchFilters['sort'] === 'board' ? 'selected' : '' ?>>Board-Reihenfolge</option>
          <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
            <?php if (empty($columnMeta['sort'])): ?><?php continue; ?><?php endif; ?>
            <option value="<?= h($columnMeta['sort']) ?>" <?= $searchFilters['sort'] === $columnMeta['sort'] ? 'selected' : '' ?>><?= h($columnMeta['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Richtung
        <select name="dir">
          <option value="" <?= $searchFilters['dir'] === '' ? 'selected' : '' ?>>Standard</option>
          <option value="asc" <?= $searchFilters['dir'] === 'asc' ? 'selected' : '' ?>>Aufsteigend</option>
          <option value="desc" <?= $searchFilters['dir'] === 'desc' ? 'selected' : '' ?>>Absteigend</option>
        </select>
      </label>
    </div>
    <div class="search-actions">
      <button type="submit" class="btn primary"><?= icon('search') ?> Suchen</button>
      <a class="btn ghost" href="index.php?view=search">Zurücksetzen</a>
    </div>
  </form>
<?php else: ?>
  <form class="search-form card-panel" id="jqlForm" method="post" action="index.php?view=search">
    <input type="hidden" name="form" value="search">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="jql" id="jqlEncoded" value="">
    <label class="field">JQL-Abfrage
      <textarea id="jqlInput" rows="5" spellcheck="false" placeholder='assignee = currentUser() AND status != "Erledigt" ORDER BY due ASC'><?= h($jql) ?></textarea>
    </label>
    <p class="hint">Beim Tippen erscheinen Vorschläge für Felder, Operatoren und Werte. Strg+Leertaste öffnet sie, Esc schließt sie.</p>
    <div class="search-actions">
      <button type="submit" class="btn primary"><?= icon('search') ?> Ausführen</button>
      <a class="btn ghost" href="index.php?view=search">Standard-Suche</a>
    </div>
    <?php if ($jqlError !== ''): ?>
      <p class="search-error"><?= h($jqlError) ?></p>
    <?php endif; ?>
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
  <h2><?= (int)$searchTotal ?> <?= $searchTotal === 1 ? 'Treffer' : 'Treffer' ?></h2>
  <?php if ($searchPages > 1): ?>
    <span class="muted">Seite <?= (int)$searchPage ?> von <?= (int)$searchPages ?></span>
  <?php endif; ?>
  <div class="search-head-tools">
    <?php if ($searchResults): ?>
      <details class="col-picker" id="searchColumnPicker">
        <summary class="btn small ghost" title="Sichtbare Spalten wählen"><?= icon('dots') ?><span>Spalten</span></summary>
        <div class="col-picker-menu">
          <p class="muted">Sichtbare Spalten</p>
          <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
            <label class="check col-check">
              <input type="checkbox" data-col-toggle="<?= h($columnKey) ?>" <?= in_array($columnKey, $searchDefaultColumns, true) ? 'checked' : '' ?> data-default="<?= !empty($columnMeta['default']) ? '1' : '0' ?>">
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
    <?php endif; ?>
    <label class="search-per">Pro Seite
      <select id="searchPerPage" data-base="<?= h($perBase) ?>">
        <?php foreach ([25, 50, 100, 200] as $perOption): ?>
          <option value="<?= $perOption ?>" <?= $searchPerPage === $perOption ? 'selected' : '' ?>><?= $perOption ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
</div>

<?php if ($jqlError !== ''): ?>
  <div class="card-panel search-empty">
    <p class="search-error"><?= h($jqlError) ?></p>
    <p class="muted">Bitte die Abfrage korrigieren oder die Standard-Suche verwenden.</p>
  </div>
<?php elseif (!$searchResults): ?>
  <div class="card-panel search-empty">
    <p class="muted">Keine Treffer. Filter ändern oder die Suche zurücksetzen.</p>
  </div>
<?php else: ?>
  <script nonce="<?= h(csp_nonce()) ?>">
  (function () {
    try {
      var raw = localStorage.getItem('kanban-search-cols-<?= (int)$user['id'] ?>');
      if (!raw) return;
      var stored = JSON.parse(raw);
      var all = <?= json_encode(array_keys($searchColumns), JSON_UNESCAPED_UNICODE) ?>;
      var defaults = <?= json_encode($searchDefaultColumns, JSON_UNESCAPED_UNICODE) ?>;
      var cols;
      var known;
      if (Array.isArray(stored)) {
        cols = stored.slice();
        known = ['id', 'title', 'status', 'assignee', 'priority', 'due', 'labels', 'epic', 'created', 'updated', 'type'];
      } else if (stored && Array.isArray(stored.cols)) {
        cols = stored.cols.slice();
        known = Array.isArray(stored.known) ? stored.known : all.slice();
      } else {
        return;
      }
      defaults.forEach(function (key) {
        if (known.indexOf(key) === -1 && cols.indexOf(key) === -1) cols.push(key);
      });
      var hidden = all.filter(function (key) { return cols.indexOf(key) === -1; });
      if (!hidden.length) return;
      var style = document.createElement('style');
      style.textContent = hidden.map(function (key) { return '[data-col="' + key + '"]'; }).join(',') + '{display:none!important}';
      document.head.appendChild(style);
    } catch (e) {}
  })();
  </script>
  <div class="table-wrap">
    <table class="table search-table">
      <thead>
        <tr>
          <th class="search-check-col"><input type="checkbox" id="searchSelectAll" aria-label="Alle auf dieser Seite auswählen"></th>
          <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
            <th data-col="<?= h($columnKey) ?>" data-default="<?= !empty($columnMeta['default']) ? '1' : '0' ?>">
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
          $excerpt = trim(preg_replace('/\s+/u', ' ', (string)$result['description']) ?? '');
          if ($excerpt === '') {
              $excerpt = markdown_plain((string)($result['summary'] ?? ''));
          }
          ?>
          <tr data-search-row="<?= (int)$result['id'] ?>">
            <td class="search-check-col"><input type="checkbox" class="search-check" value="<?= (int)$result['id'] ?>" data-bucket="<?= (int)$result['bucket_id'] ?>" data-epic="<?= (int)$result['is_epic'] ?>" aria-label="Aufgabe <?= h(ticket_key((int)$result['id'], (int)$result['project_id'])) ?> auswählen"></td>
            <?php foreach ($searchColumns as $columnKey => $columnMeta): ?>
              <td data-col="<?= h($columnKey) ?>" data-default="<?= !empty($columnMeta['default']) ? '1' : '0' ?>"<?= $columnKey === 'title' ? ' class="search-title-cell"' : '' ?>>
                <?php if ($columnKey === 'id'): ?>
                  <span class="search-id"><?= h(ticket_key((int)$result['id'], (int)$result['project_id'])) ?></span>
                <?php elseif ($columnKey === 'title'): ?>
                  <a class="search-title" href="<?= h(ticket_url((int)$result['id'], (int)$result['project_id'])) ?>">
                    <?php if ($isEpic): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php endif; ?><?= h($result['title']) ?>
                  </a>
                  <?php if ($excerpt !== ''): ?><span class="search-excerpt"><?= h(mb_substr($excerpt, 0, 120)) ?><?= mb_strlen($excerpt) > 120 ? '…' : '' ?></span><?php endif; ?>
                <?php elseif ($columnKey === 'status'): ?>
                  <span class="status-pill" style="--c:<?= h($result['bucket_color']) ?>"><?= h($result['bucket_name']) ?></span>
                <?php elseif ($columnKey === 'assignee'): ?>
                  <?php if (!empty($result['assignee_id'])): ?>
                    <span class="search-assignee"><?= avatar(['display_name' => $result['assignee_name'], 'color' => $result['assignee_color']], 'sm') ?><span><?= h($result['assignee_name']) ?></span></span>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'priority'): ?>
                  <span class="search-prio" style="--p:<?= h($prio['color']) ?>"><?= h($prio['label']) ?></span>
                <?php elseif ($columnKey === 'score'): ?>
                  <?php if (isset($result['score_value']) && $result['score_value'] !== null): ?>
                    <span class="score-badge <?= h(score_class((int)$result['score_value'])) ?>" title="Score <?= (int)$result['score_value'] ?>/100 (<?= (int)($result['rating_count'] ?? 0) ?> Bewertungen)"><?= (int)$result['score_value'] ?></span>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'due'): ?>
                  <?php if ($due): ?>
                    <span class="due <?= h($due['class']) ?>" title="<?= h($due['title']) ?>"><?= icon('clock') ?><span><?= h($due['label']) ?></span></span>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'labels'): ?>
                  <?php if ($resultLabels): ?>
                    <span class="search-label-list">
                      <?php foreach (array_slice($resultLabels, 0, 3) as $resultLabel): ?>
                        <span class="label-chip" style="--c:<?= h($resultLabel['color']) ?>"><?= h($resultLabel['name']) ?></span>
                      <?php endforeach; ?>
                      <?php if (count($resultLabels) > 3): ?><span class="label-more">+<?= count($resultLabels) - 3 ?></span><?php endif; ?>
                    </span>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'epic'): ?>
                  <?php if (!empty($result['epic_id']) && !empty($result['epic_title'])): ?>
                    <a class="search-epic-link" href="<?= h(ticket_url((int)$result['epic_id'], (int)$result['project_id'])) ?>"><?= icon('epic') ?><span><?= h($result['epic_title']) ?></span></a>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'checklist'): ?>
                  <?php if ((int)($result['checklist_total'] ?? 0) > 0): ?>
                    <span class="search-count" title="Checkliste: <?= (int)$result['checklist_done'] ?> von <?= (int)$result['checklist_total'] ?> erledigt"><?= (int)$result['checklist_done'] ?>/<?= (int)$result['checklist_total'] ?></span>
                  <?php else: ?>
                    <span class="muted">–</span>
                  <?php endif; ?>
                <?php elseif ($columnKey === 'comments'): ?>
                  <span class="search-count"><?= (int)($result['comment_count'] ?? 0) ?></span>
                <?php elseif ($columnKey === 'files'): ?>
                  <span class="search-count"><?= (int)($result['file_count'] ?? 0) ?></span>
                <?php elseif ($columnKey === 'relations'): ?>
                  <?php if ((int)($result['relation_count'] ?? 0) > 0): ?>
                    <span class="search-relations<?= (int)($result['blockers_open'] ?? 0) > 0 ? ' blocked' : '' ?>" title="<?= (int)$result['relation_count'] ?> Verknüpfungen · <?= (int)($result['blockers_open'] ?? 0) ?> offene Blocker"><?= icon('chain') ?><span><?= (int)$result['relation_count'] ?></span></span>
                  <?php else: ?>
                    <span class="muted">–</span>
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
                <?php else: ?>
                  <?php $autoValue = (string)($result[$columnKey] ?? ''); ?>
                  <?php if ($autoValue === ''): ?>
                    <span class="muted">–</span>
                  <?php elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $autoValue) === 1): ?>
                    <span class="muted"><?= h(fmt_date($autoValue)) ?></span>
                  <?php elseif (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $autoValue) === 1): ?>
                    <span class="muted"><?= h(fmt_datetime($autoValue)) ?></span>
                  <?php else: ?>
                    <span class="search-auto-value"><?= h(mb_strlen($autoValue) > 160 ? mb_substr($autoValue, 0, 157) . '…' : $autoValue) ?></span>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($searchPages > 1): ?>
    <div class="search-pagination">
      <?php if ($searchPage > 1): ?>
        <a class="btn small ghost" href="<?= h($pageUrl($searchPage - 1)) ?>"><?= icon('left') ?> Zurück</a>
      <?php endif; ?>
      <span class="muted">Seite <?= (int)$searchPage ?> von <?= (int)$searchPages ?></span>
      <?php if ($searchPage < $searchPages): ?>
        <a class="btn small ghost" href="<?= h($pageUrl($searchPage + 1)) ?>">Weiter <?= icon('right') ?></a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<div class="bulk-bar" id="bulkBar" hidden>
  <span class="bulk-count"><strong id="bulkCount">0</strong> ausgewählt</span>
  <button type="button" class="btn small primary" id="bulkEditOpen"><?= icon('dots') ?> Bearbeiten</button>
  <?php $bulkMoveProjects = array_values(array_filter(projects_all(), static fn($p) => (int)$p['id'] !== current_project_id())); ?>
  <?php if ($bulkMoveProjects): ?>
  <button type="button" class="btn small ghost" id="bulkMoveOpen"><?= icon('folder') ?> Verschieben</button>
  <?php endif; ?>
  <button type="button" class="btn small ghost" id="bulkDeleteOpen"><?= icon('archive') ?> Archivieren</button>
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
      <p class="muted"><strong id="bulkMoveCount">0</strong> ausgewählt. Jede Aufgabe bekommt im Zielprojekt einen neuen Schlüssel; der alte führt weiter zur Aufgabe.</p>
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
      <p class="muted"><strong id="bulkDialogCount">0</strong> ausgewählt. Nur geänderte Felder werden übernommen.</p>
      <div class="grid-2">
        <label class="field">Status
          <select name="bucket_id">
            <option value="">unverändert</option>
            <?php foreach ($searchBuckets as $bulkBucket): ?>
              <option value="<?= (int)$bulkBucket['id'] ?>" data-wip="<?= (int)$bulkBucket['wip_limit'] ?>" data-tasks="<?= (int)($bulkBucket['task_count'] ?? 0) ?>" data-name="<?= h($bulkBucket['name']) ?>"><?= h($bulkBucket['name']) ?></option>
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
