<?php
/** @var array $user */
$project = current_project();
$projectId = (int)($project['id'] ?? 0);
$isAdmin = is_project_admin($user, (int)($project['id'] ?? 0));
$members = $projectId > 0 ? project_members($projectId) : [];
$memberIds = [];
foreach ($members as $member) {
    $memberIds[(int)$member['id']] = true;
}
$candidates = [];
foreach (get_users(true) as $candidate) {
    if (!isset($memberIds[(int)$candidate['id']])) {
        $candidates[] = $candidate;
    }
}
$projectCount = projects_total_count();
?>
<div class="settings">
  <div class="page-toolbar">
    <p class="muted">Einstellungen für das aktuelle Projekt.<?= $isAdmin ? ' Du bist hier Projekt-Admin.' : ' Ändern dürfen nur Projekt-Admins.' ?></p>
  </div>

  <?php if (!$project): ?>
    <div class="card-panel"><p class="muted">Kein Projekt ausgewählt.</p></div>
  <?php else: ?>
    <?php if ($isAdmin): ?>
    <section class="card-panel settings-section">
      <h2><?= icon('settings') ?> Projekt</h2>
      <form method="post" action="index.php?view=settings" class="project-edit-form">
        <input type="hidden" name="form" value="project.update">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= $projectId ?>">
        <label class="field">Name
          <input name="name" value="<?= h($project['name']) ?>" maxlength="60" required>
        </label>
        <label class="field">Farbe
          <input type="color" name="color" value="<?= h($project['color']) ?>" class="color-input">
        </label>
        <p class="hint project-code-fixed">Kürzel: <code><?= h($project['short_code']) ?></code> (nach dem Anlegen fest)</p>
        <button type="submit" class="btn small primary">Speichern</button>
      </form>
    </section>
    <?php endif; ?>

    <section class="card-panel settings-section">
      <h2><?= icon('calendar') ?> Kalender-Abo</h2>
      <?php
      $calendarToken = trim((string)($user['calendar_token'] ?? ''));
      $calendarUrl = $calendarToken !== ''
          ? rtrim(notify_app_url(), '/') . '/calendar.php?token=' . rawurlencode($calendarToken) . '&project=' . rawurlencode((string)$project['short_code'])
          : '';
      $calendarMineUrl = $calendarUrl !== '' ? $calendarUrl . '&assignee=me' : '';
      ?>
      <p class="muted">Eigene ICS-Feeds nur für dieses Projekt – für Google Kalender, Apple Kalender oder Outlook. Die Links enthalten einen geheimen Schlüssel und funktionieren ohne Anmeldung. <strong>Gilt für dein Konto: <?= h($user['display_name']) ?></strong> – „me“ bezieht sich auf dieses Konto.</p>
      <div class="calendar-links">
        <label class="calendar-url-row">
          <span>Alle Aufgaben</span>
          <input id="calendarUrl" readonly value="<?= h($calendarUrl) ?>" placeholder="Noch kein Kalender-Link erzeugt">
          <button type="button" class="btn small" id="copyCalendar" <?= $calendarToken === '' ? 'disabled' : '' ?>>Kopieren</button>
        </label>
        <label class="calendar-url-row">
          <span>Nur meine Aufgaben</span>
          <input id="calendarMineUrl" readonly value="<?= h($calendarMineUrl) ?>" placeholder="Noch kein Kalender-Link erzeugt">
          <button type="button" class="btn small" id="copyCalendarMine" <?= $calendarToken === '' ? 'disabled' : '' ?>>Kopieren</button>
        </label>
      </div>
      <div class="calendar-actions">
        <button type="button" class="btn small ghost" id="newCalendar"><?= $calendarToken === '' ? 'Links erzeugen' : 'Neu erzeugen' ?></button>
      </div>
      <p class="hint">Jedes Projekt hat eigene Links. „Neu erzeugen“ macht alle bisherigen Kalender-Links deines Kontos ungültig.</p>
    </section>

    <section class="card-panel settings-section" id="mitglieder">
      <h2><?= icon('users') ?> Mitglieder <span class="settings-count"><?= count($members) ?></span></h2>
      <p class="hint">Nur Mitglieder sehen dieses Projekt. Projekt-Admins verwalten Mitglieder, Spalten, Labels und das Projekt; System-Admins sehen alles.</p>

      <?php if ($members): ?>
        <div class="settings-members">
          <?php foreach ($members as $member): ?>
            <span class="settings-member" style="--c:<?= h($member['color']) ?>">
              <?= avatar($member, 'sm') ?>
              <span><?= h($member['display_name']) ?><?= (int)$member['id'] === (int)$user['id'] ? ' · Du' : '' ?></span>
              <?php if ($isAdmin): ?>
                <form method="post" action="index.php?view=settings#mitglieder" class="settings-member-role">
                  <input type="hidden" name="form" value="project.member.role">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= $projectId ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$member['id'] ?>">
                  <select name="role" onchange="this.form.submit()" aria-label="Rolle von <?= h($member['display_name']) ?>">
                    <option value="member" <?= ($member['role'] ?? 'member') !== 'admin' ? 'selected' : '' ?>>Mitglied</option>
                    <option value="admin" <?= ($member['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Projekt-Admin</option>
                  </select>
                </form>
              <?php elseif (($member['role'] ?? '') === 'admin'): ?>
                <span class="role-badge">Projekt-Admin</span>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <form method="post" action="index.php?view=settings" class="settings-member-remove">
                  <input type="hidden" name="form" value="project.member.remove">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= $projectId ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$member['id'] ?>">
                  <button type="submit" title="Mitglied entfernen" aria-label="<?= h($member['display_name']) ?> entfernen">×</button>
                </form>
              <?php endif; ?>
            </span>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">Noch keine Mitglieder.</p>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <?php if ($candidates): ?>
          <form method="post" action="index.php?view=settings#mitglieder" class="settings-add-member">
            <input type="hidden" name="form" value="project.member.add">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $projectId ?>">
            <label class="field">Benutzer hinzufügen
              <input type="search" data-settings-user-search placeholder="Name suchen und direkt anklicken …" autocomplete="off" spellcheck="false">
            </label>
            <div class="settings-user-suggest" data-settings-suggest>
              <?php foreach ($candidates as $candidate): ?>
                <button type="submit" name="user_id" value="<?= (int)$candidate['id'] ?>" class="settings-user-option" data-user-key="<?= h(mb_strtolower((string)$candidate['display_name'] . ' ' . (string)$candidate['username'])) ?>">
                  <?= avatar($candidate, 'sm') ?><span><?= h($candidate['display_name']) ?></span>
                </button>
              <?php endforeach; ?>
              <span class="settings-user-empty" hidden>Kein Benutzer gefunden.</span>
            </div>
          </form>
        <?php else: ?>
          <p class="muted settings-all-members">Alle aktiven Benutzer sind bereits Mitglied.</p>
        <?php endif; ?>
      <?php else: ?>
        <p class="hint">Nur Projekt-Admins können die Mitgliederliste bearbeiten.</p>
      <?php endif; ?>
    </section>

    <?php if ($isAdmin): ?>
      <section class="card-panel settings-section">
        <h2><?= icon('trash') ?> Projekt löschen</h2>
        <p class="hint">Entfernt alle Aufgaben, Spalten, Labels, Filter und gespeicherten Suchen dieses Projekts. Das kann nicht rückgängig gemacht werden.</p>
        <?php if ($projectCount > 1): ?>
          <form method="post" action="index.php?view=settings" class="project-delete-form" data-project-name="<?= h($project['name']) ?>">
            <input type="hidden" name="form" value="project.delete">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $projectId ?>">
            <button type="submit" class="btn small danger ghost"><?= icon('trash') ?> Projekt löschen</button>
          </form>
        <?php else: ?>
          <p class="muted">Das letzte Projekt kann nicht gelöscht werden.</p>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  <?php endif; ?>
</div>
