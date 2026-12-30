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
      <form method="post" action="<?= h(project_url('settings')) ?>" class="project-edit-form settings-form">
        <input type="hidden" name="form" value="project.update">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= $projectId ?>">
        <label class="field">Name
          <input name="name" value="<?= h($project['name']) ?>" maxlength="60" required>
        </label>
        <label class="field">Farbe
          <input type="color" name="color" value="<?= h($project['color']) ?>" class="color-input">
        </label>
        <?php if (is_admin($user) && folio_configured()): ?>
        <label class="field">Folio-Bereich <span class="hint">Wiki-Suche; alle Mitglieder dieses Projekts sehen dessen Seiten</span>
          <input name="folio_space" value="<?= h($project['folio_space'] ?? '') ?>" maxlength="80" pattern="[A-Za-z0-9._\-]*" placeholder="<?= FOLIO_SPACE !== '' ? h(FOLIO_SPACE) . ' (Vorgabe)' : 'z. B. team' ?>" autocomplete="off" spellcheck="false">
        </label>
        <?php endif; ?>
        <label class="check"><input type="checkbox" name="scrum_enabled" value="1" <?= !empty($project['scrum_enabled']) ? 'checked' : '' ?>> <span>Scrum für dieses Projekt (Sprints und Backlog-Ansicht)</span></label>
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
          <button type="button" class="btn small" id="copyCalendar" data-copy="#calendarUrl" <?= $calendarToken === '' ? 'disabled' : '' ?>>Kopieren</button>
        </label>
        <label class="calendar-url-row">
          <span>Nur meine Aufgaben</span>
          <input id="calendarMineUrl" readonly value="<?= h($calendarMineUrl) ?>" placeholder="Noch kein Kalender-Link erzeugt">
          <button type="button" class="btn small" id="copyCalendarMine" data-copy="#calendarMineUrl" <?= $calendarToken === '' ? 'disabled' : '' ?>>Kopieren</button>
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
                <form method="post" action="<?= h(project_url('settings')) ?>#mitglieder" class="settings-member-role">
                  <input type="hidden" name="form" value="project.member.role">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= $projectId ?>">
                  <input type="hidden" name="user_id" value="<?= (int)$member['id'] ?>">
                  <select name="role" data-autosubmit aria-label="Rolle von <?= h($member['display_name']) ?>">
                    <option value="member" <?= ($member['role'] ?? 'member') !== 'admin' ? 'selected' : '' ?>>Mitglied</option>
                    <option value="admin" <?= ($member['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Projekt-Admin</option>
                  </select>
                </form>
              <?php elseif (($member['role'] ?? '') === 'admin'): ?>
                <span class="role-badge">Projekt-Admin</span>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <form method="post" action="<?= h(project_url('settings')) ?>" class="settings-member-remove">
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
          <form method="post" action="<?= h(project_url('settings')) ?>#mitglieder" class="settings-add-member">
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

    <?php if ($isAdmin):
      $projectLabels = db()->prepare('SELECT id, name FROM labels WHERE project_id = ? ORDER BY name COLLATE DE');
      $projectLabels->execute([$projectId]);
      $projectLabels = $projectLabels->fetchAll();
      $requestForm = project_form($projectId);
      $requestUrl = notify_app_url() . '/form.php?f=' . ($requestForm['token'] ?? '');
      $requestHidden = '<input type="hidden" name="form" value="project.form"><input type="hidden" name="id" value="' . $projectId . '">'
          . '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
      $requestAction = h(project_url('settings')) . '#formular';
    ?>
    <section class="card-panel settings-section" id="formular">
      <h2><?= icon('comment') ?> Formular für Anfragen</h2>
      <p class="muted">Leute ohne Konto füllen es über einen geheimen Link aus. Jede Anfrage wird eine Aufgabe in diesem Projekt, und wer gefragt hat, bekommt eine eigene Seite mit Stand und Antworten.</p>
      <?php if (!$requestForm || (int)$requestForm['is_active'] === 0): ?>
        <form method="post" action="<?= $requestAction ?>">
          <?= $requestHidden ?>
          <button type="submit" name="do" value="on" class="btn small primary">Einschalten</button>
        </form>
      <?php else: ?>
        <div class="calendar-url-row">
          <input id="formUrl" readonly value="<?= h($requestUrl) ?>" aria-label="Link zum Formular">
          <button type="button" class="btn small" data-copy="#formUrl">Kopieren</button>
          <a class="btn small ghost" href="<?= h($requestUrl) ?>" target="_blank" rel="noopener">Ansehen</a>
        </div>
        <form method="post" action="<?= $requestAction ?>" class="stack">
          <?= $requestHidden ?>
          <label class="field">Überschrift
            <input name="title" value="<?= h($requestForm['title']) ?>" maxlength="100" required>
          </label>
          <div class="field">
            <label for="formIntro">Text darüber <span class="hint">freiwillig, zum Beispiel mit einem Link zur Datenschutzerklärung</span></label>
            <textarea id="formIntro" name="intro" rows="3" maxlength="2000" data-format-field><?= h($requestForm['intro']) ?></textarea>
          </div>
          <div class="grid-3">
            <label class="field">Spalte
              <select name="bucket_id">
                <?php foreach (get_buckets() as $bucket): if ((int)$bucket['is_done'] === 0): ?>
                  <option value="<?= (int)$bucket['id'] ?>" <?= (int)$bucket['id'] === (int)$requestForm['bucket_id'] ? 'selected' : '' ?>><?= h($bucket['name']) ?></option>
                <?php endif; endforeach; ?>
              </select>
            </label>
            <label class="field">Bearbeiter
              <select name="assignee_id">
                <option value="">Niemand</option>
                <?php foreach (project_users($projectId) as $person): if ((int)$person['is_active'] === 1): ?>
                  <option value="<?= (int)$person['id'] ?>" <?= (int)$person['id'] === (int)$requestForm['assignee_id'] ? 'selected' : '' ?>><?= h($person['display_name']) ?></option>
                <?php endif; endforeach; ?>
              </select>
            </label>
            <label class="field">Label
              <select name="label_id">
                <option value="">Keins</option>
                <?php foreach ($projectLabels as $label): ?>
                  <option value="<?= (int)$label['id'] ?>" <?= (int)$label['id'] === (int)$requestForm['label_id'] ? 'selected' : '' ?>><?= h($label['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <p class="hint">Ohne Bearbeiter bekommen die Projekt-Admins die Meldung.</p>
          <label class="check"><input type="checkbox" name="need_email" value="1" <?= (int)$requestForm['need_email'] === 1 ? 'checked' : '' ?>> <span>E-Mail-Adresse verlangen</span></label>
          <label class="check"><input type="checkbox" name="done_mail" value="1" <?= (int)$requestForm['done_mail'] === 1 ? 'checked' : '' ?>> <span>E-Mail an die Anfragenden, wenn ihre Aufgabe erledigt ist</span></label>
          <div class="profile-actions">
            <button type="submit" name="do" value="save" class="btn small primary">Speichern</button>
            <button type="submit" form="formNewLink" name="do" value="link" class="btn small ghost">Neuer Link</button>
            <button type="submit" name="do" value="off" class="btn small ghost" formnovalidate>Ausschalten</button>
          </div>
        </form>
        <form method="post" action="<?= $requestAction ?>" id="formNewLink" data-confirm="Der alte Link geht danach nicht mehr."><?= $requestHidden ?></form>
      <?php endif; ?>
    </section>

    <?php
      $autoBuckets = db()->prepare('SELECT id, name FROM buckets WHERE project_id = ? ORDER BY position, id');
      $autoBuckets->execute([$projectId]);
      $autoLog = db()->prepare('SELECT l.*, r.name AS rule_name FROM automation_log l JOIN automation_rules r ON r.id = l.rule_id WHERE l.project_id = ? ORDER BY l.id DESC LIMIT 15');
      $autoLog->execute([$projectId]);
      $autoData = [
          'rules' => array_map(static fn($r) => [
              'id' => (int)$r['id'], 'name' => $r['name'], 'enabled' => (int)$r['enabled'] === 1, 'match' => $r['match_mode'] ?? 'all',
              'trigger' => $r['trigger'], 'conditions' => $r['conditions'], 'actions' => $r['actions'],
              'run_count' => (int)$r['run_count'], 'last_run' => $r['last_run_at'] ? fmt_datetime($r['last_run_at']) : null,
              'last_error' => $r['last_error'],
          ], automation_rules($projectId)),
          'triggers' => automation_triggers(),
          'actions' => automation_actions(),
          'fields' => automation_condition_fields(),
          'projects' => array_values(array_map(static fn($p) => ['id' => (int)$p['id'], 'name' => $p['name'] . ' (' . $p['short_code'] . ')'],
              array_filter(projects_all(), static fn($p) => (int)$p['id'] !== $projectId))),
          'hook_url' => notify_app_url() . '/hook.php',
          'project_code' => (string)($project['short_code'] ?? ''),
          'buckets' => array_map(static fn($b) => ['id' => (int)$b['id'], 'name' => $b['name']], $autoBuckets->fetchAll()),
          'labels' => array_map(static fn($l) => ['id' => (int)$l['id'], 'name' => $l['name']], $projectLabels),
          'users' => array_map(static fn($u) => ['id' => (int)$u['id'], 'name' => $u['display_name']], project_users($projectId)),
          'priorities' => priorities(),
          'log' => array_map(static fn($l) => [
              'rule' => $l['rule_name'], 'ok' => (int)$l['ok'] === 1, 'message' => $l['message'],
              'key' => $l['ticket_id'] ? ticket_key((int)$l['ticket_id'], $projectId) : '', 'at' => fmt_datetime($l['created_at']),
          ], $autoLog->fetchAll()),
      ];
    ?>
    <section class="card-panel settings-section" id="automatiken">
      <h2><?= icon('graph') ?> Automatiken <span class="settings-count"><?= count($autoData['rules']) ?></span></h2>
      <p class="hint">Regeln nach dem Muster „Wenn … und … dann …“. Änderungen einer Regel lösen keine weiteren Regeln aus. Im Verlauf der Aufgabe stehen sie als „Automatik“.</p>
      <script type="application/json" id="automationData"><?= json_encode($autoData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
      <button type="button" class="btn primary small auto-new" id="autoNew"><?= icon('plus') ?> Neue Regel</button>
      <ul class="auto-list" id="autoList"></ul>
      <details class="auto-log">
        <summary>Letzte Ausführungen</summary>
        <ul id="autoLog"></ul>
      </details>
    </section>

    <dialog id="autoDialog" class="dialog auto-dialog">
      <form class="dialog-form" id="autoForm">
        <header class="dlg-head">
          <h2 id="autoDialogTitle">Neue Regel</h2>
          <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
        </header>
        <div class="dialog-body">
          <label class="field">Name <input name="name" maxlength="80" required placeholder="z. B. Erledigt → Ersteller informieren"></label>
          <div class="auto-flow-main">
            <div class="auto-step trigger">
              <div class="auto-step-head"><span class="auto-ico">⚡</span><span class="auto-step-title">Wenn</span></div>
              <div class="auto-row">
                <select name="trigger" required></select>
                <select name="trigger_column" hidden></select>
                <label class="auto-inline" data-days hidden><input type="number" name="trigger_days" min="0" max="60" value="1"> Tage vorher</label>
              </div>
              <div class="auto-row" id="autoSchedule" hidden>
                <select name="sched_every"><option value="hourly">stündlich</option><option value="daily">täglich</option><option value="weekly">wöchentlich</option></select>
                <select name="sched_weekday"><option value="1">Montag</option><option value="2">Dienstag</option><option value="3">Mittwoch</option><option value="4">Donnerstag</option><option value="5">Freitag</option><option value="6">Samstag</option><option value="7">Sonntag</option></select>
                <input type="time" name="sched_time" value="08:00">
                <input name="sched_jql" maxlength="500" placeholder='für Aufgaben mit JQL, z. B. status != "Done" AND due < now()'>
              </div>
              <p class="hint auto-trigger-hint" id="autoTriggerHint"></p>
            </div>
            <div class="auto-step cond">
              <div class="auto-step-head"><span class="auto-ico">◆</span><span class="auto-step-title">und nur wenn <small>(optional)</small></span></div>
              <div id="autoCondSlot"></div>
            </div>
            <div class="auto-flow-label main">dann</div>
            <div id="autoFlowSlot"></div>
          </div>
          <div class="auto-test">
            <strong>Testlauf</strong>
            <div class="auto-row">
              <input id="autoTestKey" maxlength="20" placeholder="Aufgabe, z. B. <?= h((string)($project['short_code'] ?? 'ALLG')) ?>-1">
              <button type="button" class="btn ghost small" id="autoTestBtn">Testen</button>
            </div>
            <div id="autoTestOut" class="auto-test-out"></div>
          </div>
          <p class="hint">Platzhalter in Texten: {key} {title} {column} {assignee} {actor} {due} {requester} · Wenn/Sonst: der erste passende Zweig läuft, sonst „Sonst“ · „Weiter nur wenn“ beendet die Regel, wenn die Bedingung nicht passt.</p>
        </div>
        <div class="dlg-foot">
          <button type="button" class="btn ghost" data-close>Abbrechen</button>
          <button type="submit" class="btn primary">Speichern</button>
        </div>
      </form>
    </dialog>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
      <section class="card-panel settings-section">
        <h2><?= icon('trash') ?> Projekt löschen</h2>
        <p class="hint">Entfernt alle Aufgaben, Spalten, Labels, Filter und gespeicherten Suchen dieses Projekts. Das kann nicht rückgängig gemacht werden.</p>
        <?php if ($projectCount > 1): ?>
          <form method="post" action="<?= h(project_url('settings')) ?>" data-confirm="„<?= h($project['name']) ?>“ mit allen Aufgaben, Dateien, Spalten, Labels und Suchen löschen? Das lässt sich nicht rückgängig machen.">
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
