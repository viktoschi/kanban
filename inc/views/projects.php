<?php
/** @var array $user */
$projects = projects_all();
$currentProjectId = current_project_id();
$isAdmin = is_admin($user);
$projectCount = projects_total_count();
?>
<div class="page-toolbar">
  <p class="muted">Du siehst die Projekte, in denen du Mitglied bist<?= $isAdmin ? ' – als System-Admin alle' : '' ?>. Wer ein Projekt anlegt, wird dort Projekt-Admin und lädt die anderen ein.</p>
</div>

<section class="card-panel project-create">
  <h2><?= icon('plus') ?> Neues Projekt</h2>
  <form method="post" action="index.php?view=projects" class="project-create-form">
    <input type="hidden" name="form" value="project.create">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <label class="field">Name
      <input name="name" maxlength="60" required placeholder="z. B. Website-Relaunch" data-project-name<?= isset($_GET['new']) ? ' autofocus' : '' ?>>
    </label>
    <label class="field">Kürzel
      <input name="short_code" id="projectShortCode" maxlength="8" pattern="[A-Za-z][A-Za-z0-9]{1,7}" placeholder="ALLG" autocomplete="off" spellcheck="false">
    </label>
    <label class="field project-color-field">Farbe
      <input type="color" name="color" value="#6264a7" class="color-input">
    </label>
    <button type="submit" class="btn primary project-create-submit"><?= icon('plus') ?> Anlegen</button>
  </form>
  <p class="hint project-create-hint">Kürzel: 2–8 Zeichen, z. B. ALLG-27. Nach dem Anlegen nicht mehr änderbar.</p>
</section>

<?php if (!$projects): ?>
  <p class="muted">Du bist noch in keinem Projekt. Lege hier eins an, oder bitte jemanden, dich in ein Projekt aufzunehmen.</p>
<?php endif; ?>
<div class="project-list">
  <?php foreach ($projects as $project): ?>
    <?php
    $projectId = (int)$project['id'];
    $isCurrent = $projectId === $currentProjectId;
    $members = project_members($projectId);
    $memberIds = [];
    foreach ($members as $member) {
        $memberIds[(int)$member['id']] = true;
    }
    $isMember = isset($memberIds[(int)$user['id']]);
    $memberNames = array_map(function ($member) {
        return (string)$member['display_name'];
    }, $members);
    $memberTitle = $memberNames ? implode(', ', $memberNames) : 'Noch keine Mitglieder';
    $stats = [
        (int)$project['ticket_count'] . ' Aufgaben',
        (int)$project['bucket_count'] . ' Spalten',
        count($members) . ' Mitglieder',
        (int)$project['filter_count'] . ' Filter',
    ];
    ?>
    <article class="project-card<?= $isCurrent ? ' current' : '' ?>" id="project-<?= $projectId ?>">
      <div class="project-card-head">
        <span class="project-dot" style="--c:<?= h($project['color']) ?>"></span>
        <h2><?= h($project['name']) ?></h2>
        <span class="project-code" title="Projektkürzel"><?= h($project['short_code']) ?></span>
        <?php if ($isCurrent): ?><span class="project-active-badge">Aktiv</span><?php endif; ?>
        <?php if (($project['my_role'] ?? '') === 'admin'): ?><span class="project-member-badge"><?= icon('check') ?> Projekt-Admin</span><?php elseif ($isMember): ?><span class="project-member-badge"><?= icon('check') ?> Mitglied</span><?php endif; ?>
      </div>
      <p class="muted project-stats"><?= h(implode(' · ', $stats)) ?> · seit <?= h(fmt_date($project['created_at'])) ?></p>
      <div class="project-members">
        <div class="project-members-main">
          <span class="member-stack" title="<?= h($memberTitle) ?>">
            <?php if ($members): ?>
              <?php foreach (array_slice($members, 0, 5) as $member): ?>
                <?= avatar($member, 'sm') ?>
              <?php endforeach; ?>
              <?php if (count($members) > 5): ?><span class="member-more">+<?= count($members) - 5 ?></span><?php endif; ?>
            <?php else: ?>
              <span class="muted">Noch niemand dabei.</span>
            <?php endif; ?>
          </span>
          <span class="member-names"><?= h($memberTitle) ?></span>
        </div>
        <?php if ($isMember): ?>
          <form method="post" action="index.php?view=projects" class="project-member-form">
            <input type="hidden" name="form" value="project.member.leave">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $projectId ?>">
            <button type="submit" class="btn small ghost">Verlassen</button>
          </form>
        <?php elseif ($isAdmin): ?>
          <form method="post" action="index.php?view=projects" class="project-member-form">
            <input type="hidden" name="form" value="project.member.join">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= $projectId ?>">
            <button type="submit" class="btn small primary"><?= icon('plus') ?> Beitreten</button>
          </form>
        <?php endif; ?>
      </div>
      <div class="project-card-actions">
        <?php if (!$isCurrent): ?>
          <a class="btn small primary" href="<?= h(project_url('board', [], $projectId)) ?>"><?= icon('board') ?> Öffnen</a>
        <?php endif; ?>
        <a class="btn small ghost" href="<?= h(project_url('settings', [], $projectId)) ?>"><?= icon('settings') ?> Einstellungen</a>
        <?php if (is_project_admin($user, $projectId) && $projectCount > 1): ?>
          <form method="post" action="index.php?view=projects" class="project-delete-form" data-project-name="<?= h($project['name']) ?>">
            <input type="hidden" name="form" value="project.delete">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int)$project['id'] ?>">
            <button type="submit" class="btn small danger ghost"><?= icon('trash') ?> Löschen</button>
          </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<p class="hint">Projekte anlegen darf jeder. Löschen dürfen Projekt-Admins; dabei werden alle Aufgaben, Spalten, Labels, Filter und gespeicherten Suchen des Projekts entfernt.</p>
