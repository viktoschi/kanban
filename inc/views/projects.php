<?php
/** @var array $user */
$projects = projects_all();
$openCounts = nav_counts($user)['projects'];
?>
<div class="page-toolbar">
  <button type="button" class="btn ghost" data-new-project><?= icon('plus') ?> Neues Projekt</button>
</div>

<?php if (!$projects): ?>
  <p class="muted">Du bist noch in keinem Projekt. Lege eins an, oder lass dich in eins aufnehmen.</p>
<?php endif; ?>
<div class="project-list">
  <?php foreach ($projects as $project): ?>
    <?php
    $projectId = (int)$project['id'];
    $members = project_members($projectId);
    $isMember = $project['my_role'] !== null;
    ?>
    <article class="project-card">
      <div class="project-card-head">
        <span class="project-dot" style="--c:<?= h($project['color']) ?>"></span>
        <h2><a href="<?= h(project_url('board', [], $projectId)) ?>"><?= h($project['name']) ?></a></h2>
        <span class="project-code" title="Kürzel, steht vor jeder Aufgabennummer"><?= h($project['short_code']) ?></span>
        <details class="menu">
          <summary class="icon-btn" title="Mehr" aria-label="Mehr zu <?= h($project['name']) ?>"><?= icon('dots') ?></summary>
          <div class="menu-box">
            <a href="<?= h(project_url('settings', [], $projectId)) ?>"><?= icon('settings') ?>Einstellungen</a>
            <form method="post" action="index.php?view=projects"<?= $isMember ? ' data-confirm="Du bist dann kein Mitglied von „' . h($project['name']) . '“ mehr.' . (is_admin($user) ? '' : ' Zurück kommst du nur, wenn dich jemand wieder aufnimmt.') . '"' : '' ?>>
              <input type="hidden" name="form" value="project.member.<?= $isMember ? 'leave' : 'join' ?>">
              <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= $projectId ?>">
              <button type="submit"><?= icon($isMember ? 'logout' : 'plus') ?><?= $isMember ? 'Projekt verlassen' : 'Mitglied werden' ?></button>
            </form>
          </div>
        </details>
      </div>
      <p class="muted"><?= $openCounts[$projectId] ?> offene <?= $openCounts[$projectId] === 1 ? 'Aufgabe' : 'Aufgaben' ?><?= $isMember ? '' : ' · du bist kein Mitglied' ?></p>
      <div class="member-stack" title="<?= h(implode(', ', array_column($members, 'display_name'))) ?>">
        <?php foreach (array_slice($members, 0, 7) as $member): ?><?= avatar($member, 'sm') ?><?php endforeach; ?>
        <?php if (count($members) > 7): ?><span class="muted">+<?= count($members) - 7 ?></span><?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<dialog id="projectDialog" class="dialog small"<?= isset($_GET['new']) ? ' data-show' : '' ?>>
  <form class="dialog-form">
    <header class="dlg-head">
      <h2>Neues Projekt</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <label class="field">Name
        <input name="name" maxlength="60" required autofocus autocomplete="off" placeholder="z. B. Website-Relaunch">
      </label>
      <label class="field">Kürzel
        <input name="short_code" maxlength="8" pattern="[A-Za-z][A-Za-z0-9]{1,7}" title="2 bis 8 Buchstaben oder Ziffern, vorn ein Buchstabe" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="z. B. WEB">
        <span class="hint">Steht vor jeder Aufgabennummer, etwa WEB-27. Später nicht mehr änderbar.</span>
      </label>
      <label class="field">Farbe
        <span class="swatches"></span>
        <input type="color" name="color" class="color-input" value="#6264a7" title="Eigene Farbe">
      </label>
    </div>
    <footer class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Anlegen</button>
    </footer>
  </form>
</dialog>
