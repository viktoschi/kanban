<?php
/** @var array $user */
/** @var bool $backlogScrumOn */
/** @var array $backlogSprints */
/** @var array $backlogTickets */
$backlogProjectId = current_project_id();
$backlogIsAdmin = is_project_admin($user, $backlogProjectId);
$bySprint = [];
$backlogList = [];
foreach ($backlogTickets as $row) {
    $sid = (int)($row['sprint_id'] ?? 0);
    if ($sid > 0) {
        $bySprint[$sid][] = $row;
    } else {
        $backlogList[] = $row;
    }
}
$sprintOptions = [];
foreach ($backlogSprints as $sp) {
    if ($sp['status'] !== 'done') {
        $sprintOptions[(int)$sp['id']] = (string)$sp['name'] . ($sp['status'] === 'active' ? ' (läuft)' : '');
    }
}
$renderTicketRow = function (array $row) use ($sprintOptions): void {
    $rowId = (int)$row['id'];
    $currentSprint = (int)($row['sprint_id'] ?? 0);
    ?>
    <li class="backlog-row">
      <span class="archive-key"><?= h(ticket_key($rowId, (int)$row['project_id'])) ?></span>
      <?php if ((int)$row['is_epic'] === 1): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php else: ?><?= issue_type_icon((string)($row['issue_type'] ?? 'task')) ?><?php endif; ?>
      <a class="backlog-title" data-open="<?= $rowId ?>" data-project="<?= (int)$row['project_id'] ?>" href="<?= h(ticket_url($rowId, (int)$row['project_id'])) ?>"><?= h($row['title']) ?></a>
      <span class="status-pill" style="--c:<?= h($row['bucket_color']) ?>"><?= h($row['bucket_name']) ?></span>
      <span class="backlog-assignee"><?= $row['assignee_name'] ? h($row['assignee_name']) : '—' ?></span>
      <form method="post" action="<?= h(project_url('backlog')) ?>" class="backlog-move">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="form" value="ticket.sprint">
        <input type="hidden" name="ticket_id" value="<?= $rowId ?>">
        <select name="sprint_id" aria-label="Sprint wählen">
          <option value="0"<?= $currentSprint === 0 ? ' selected' : '' ?>>Backlog</option>
          <?php foreach ($sprintOptions as $spId => $spName): ?>
            <option value="<?= $spId ?>"<?= $currentSprint === $spId ? ' selected' : '' ?>><?= h($spName) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn small ghost" title="In gewählten Sprint bzw. ins Backlog verschieben">Verschieben</button>
      </form>
    </li>
    <?php
};
?>
<div class="page-toolbar">
  <p class="muted">Sprints planen: Aufgaben aus dem Backlog in einen Sprint schieben und den Sprint starten – das Board zeigt dann nur noch den laufenden Sprint.</p>
</div>

<?php if (!$backlogScrumOn): ?>
  <div class="card-panel">
    <p class="muted">Scrum (Sprints und Backlog) ist für dieses Projekt nicht aktiviert.<?php if ($backlogIsAdmin): ?> Aktiviere es unter <a href="<?= h(project_url('settings')) ?>">Einstellungen → Projekt</a>.<?php endif; ?></p>
  </div>
<?php else: ?>
  <?php if ($backlogIsAdmin): ?>
    <section class="card-panel backlog-new">
      <h2>Sprint anlegen</h2>
      <form method="post" action="<?= h(project_url('backlog')) ?>" class="sprint-form">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="form" value="sprint.create">
        <input name="name" maxlength="80" placeholder="Sprint-Name, z. B. Sprint 1" required>
        <input name="goal" maxlength="500" placeholder="Sprint-Ziel (optional)">
        <label>Start <input type="date" name="start_date"></label>
        <label>Ende <input type="date" name="end_date"></label>
        <button type="submit" class="btn small primary">Anlegen</button>
      </form>
    </section>
  <?php endif; ?>

  <?php foreach ($backlogSprints as $sprint): ?>
    <?php
    $spId = (int)$sprint['id'];
    $spStatus = (string)$sprint['status'];
    $spTickets = $bySprint[$spId] ?? [];
    $statusLabel = ['active' => 'läuft', 'planned' => 'geplant', 'done' => 'abgeschlossen'][$spStatus] ?? $spStatus;
    ?>
    <section class="card-panel sprint-card sprint-<?= h($spStatus) ?>">
      <div class="sprint-head">
        <h2><?= h($sprint['name']) ?> <span class="sprint-status"><?= h($statusLabel) ?></span></h2>
        <span class="muted sprint-dates"><?= $sprint['start_date'] ? h(fmt_date((string)$sprint['start_date'])) : '—' ?><?= $sprint['end_date'] ? ' – ' . h(fmt_date((string)$sprint['end_date'])) : '' ?></span>
        <?php if ($backlogIsAdmin): ?>
        <span class="sprint-actions">
          <?php if ($spStatus === 'planned'): ?>
            <form method="post" action="<?= h(project_url('backlog')) ?>"><input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="sprint.start"><input type="hidden" name="id" value="<?= $spId ?>"><button type="submit" class="btn small primary">Sprint starten</button></form>
          <?php endif; ?>
          <?php if ($spStatus === 'active'): ?>
            <form method="post" action="<?= h(project_url('backlog')) ?>"><input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="sprint.complete"><input type="hidden" name="id" value="<?= $spId ?>"><button type="submit" class="btn small primary">Sprint abschließen</button></form>
          <?php endif; ?>
          <?php if ($spStatus !== 'active'): ?>
            <form method="post" action="<?= h(project_url('backlog')) ?>" class="sprint-delete"><input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="sprint.delete"><input type="hidden" name="id" value="<?= $spId ?>"><button type="submit" class="btn small ghost" title="Sprint löschen">Löschen</button></form>
          <?php endif; ?>
        </span>
        <?php endif; ?>
      </div>
      <?php if (trim((string)$sprint['goal']) !== ''): ?><p class="muted sprint-goal">Ziel: <?= h($sprint['goal']) ?></p><?php endif; ?>
      <?php if (!$spTickets): ?>
        <p class="muted">Noch keine Aufgaben in diesem Sprint.</p>
      <?php else: ?>
        <ul class="backlog-list"><?php foreach ($spTickets as $row) { $renderTicketRow($row); } ?></ul>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <section class="card-panel sprint-card sprint-backlog">
    <h2>Backlog <span class="muted">(<?= count($backlogList) ?>)</span></h2>
    <?php if (!$backlogList): ?>
      <p class="muted">Das Backlog ist leer – alle Aufgaben sind einem Sprint zugeordnet.</p>
    <?php else: ?>
      <ul class="backlog-list"><?php foreach ($backlogList as $row) { $renderTicketRow($row); } ?></ul>
    <?php endif; ?>
  </section>
<?php endif; ?>
