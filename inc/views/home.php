<?php
/** @var array $homeProjects */
/** @var array $homeMine */
/** @var array $homeWatched */
/** @var array $homeStats */
/** @var array $user */
$firstName = explode(' ', trim((string)$user['display_name']))[0];
$today = date('Y-m-d');
$soonLimit = date('Y-m-d', strtotime('+7 days'));

$splitRows = function (array $rows): array {
    $open = [];
    $done = [];
    foreach ($rows as $row) {
        if ((int)$row['is_done'] === 1) {
            $done[] = $row;
        } else {
            $open[] = $row;
        }
    }
    return [$open, $done];
};
list($mineOpenRows, $mineDoneRows) = $splitRows($homeMine);

$renderRows = function (array $rows, string $roleClass, string $roleLabel) use ($today, $soonLimit): void {
    ?>
    <ul class="home-tickets">
      <?php foreach ($rows as $row): ?>
        <?php
        $isDone = (int)$row['is_done'] === 1;
        $due = (string)($row['due_date'] ?? '');
        $dueClass = '';
        $dueLabel = '';
        if ($isDone) {
            $dueLabel = $due !== '' ? 'erledigt · ' . date('d.m.', strtotime($due)) : 'erledigt';
        } elseif ($due !== '') {
            if ($due < $today) {
                $dueClass = 'overdue';
                $dueLabel = 'überfällig · ' . date('d.m.', strtotime($due));
            } elseif ($due === $today) {
                $dueClass = 'today';
                $dueLabel = 'heute';
            } elseif ($due <= $soonLimit) {
                $dueClass = 'soon';
                $dueLabel = date('d.m.', strtotime($due));
            } else {
                $dueLabel = date('d.m.', strtotime($due));
            }
        }
        ?>
        <li class="home-ticket<?= $isDone ? ' is-done' : '' ?>">
          <a class="home-ticket-key" href="<?= h(ticket_url((int)$row['id'], (int)$row['project_id'])) ?>"><?= h(ticket_key((int)$row['id'], (int)$row['project_id'])) ?></a>
          <span class="home-ticket-main">
            <a class="home-ticket-title" href="<?= h(ticket_url((int)$row['id'], (int)$row['project_id'])) ?>">
              <?php if ((int)$row['is_epic'] === 1): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php endif; ?><?= h($row['title']) ?>
            </a>
            <span class="home-ticket-meta">
              <span class="home-project-tag" style="--c:<?= h($row['project_color']) ?>"><span class="project-dot"></span><?= h($row['short_code']) ?></span>
              <span class="home-role <?= h($roleClass) ?>"><?= h($roleLabel) ?></span>
            </span>
          </span>
          <span class="status-pill" style="--c:<?= h($row['bucket_color']) ?>"><?= h($row['bucket_name']) ?></span>
          <span class="home-ticket-due <?= $dueClass ?>"><?= h($dueLabel) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
};
?>
<div class="home">
  <section class="home-hero">
    <div class="home-hero-text">
      <p class="home-eyebrow">Deine Übersicht</p>
      <h2>Guten Tag, <?= h($firstName) ?>.</h2>
      <p class="muted">Alles, was gerade an dir hängt – über alle Projekte hinweg.</p>
    </div>
    <div class="home-stats">
      <a class="home-stat" href="#home-mine">
        <strong><?= (int)$homeStats['mine_open'] ?></strong>
        <span>offen für mich</span>
      </a>
      <div class="home-stat <?= (int)$homeStats['overdue'] > 0 ? 'warn' : '' ?>">
        <strong><?= (int)$homeStats['overdue'] ?></strong>
        <span>überfällig</span>
      </div>
      <div class="home-stat">
        <strong><?= (int)$homeStats['soon'] ?></strong>
        <span>bis 7 Tage</span>
      </div>
      <a class="home-stat" href="index.php?view=projects">
        <strong><?= (int)$homeStats['projects'] ?></strong>
        <span>Projekte</span>
      </a>
    </div>
  </section>

  <section class="home-section">
    <header class="home-section-head">
      <h3>Meine Projekte</h3>
      <a class="btn small ghost" href="index.php?view=projects"><?= icon('folder') ?> Alle Projekte</a>
    </header>
    <?php if (!$homeProjects): ?>
      <p class="muted">Noch keine Projekte.</p>
    <?php else: ?>
      <div class="home-project-grid">
        <?php foreach ($homeProjects as $project): ?>
          <?php
          $total = (int)$project['total'];
          $done = (int)$project['done_count'];
          $percent = $total > 0 ? (int)round($done / $total * 100) : 0;
          ?>
          <a class="home-project" href="index.php?project=<?= (int)$project['id'] ?>" style="--c:<?= h($project['color']) ?>">
            <span class="home-project-top">
              <span class="project-dot" style="--c:<?= h($project['color']) ?>"></span>
              <strong><?= h($project['name']) ?></strong>
              <span class="project-code"><?= h($project['short_code']) ?></span>
              <?php if ((int)$project['is_member'] === 1): ?><span class="home-member-badge">Mitglied</span><?php endif; ?>
            </span>
            <span class="home-project-numbers">
              <span class="home-project-mine"><b><?= (int)$project['mine_open'] ?></b> mir</span>
              <span><b><?= (int)$project['open_count'] ?></b> offen</span>
              <span><b><?= $total ?></b> gesamt</span>
            </span>
            <span class="home-project-progress"><span style="width:<?= $percent ?>%"></span></span>
            <span class="home-project-foot">
              <span><?= $done ?>/<?= $total ?> erledigt</span>
              <span class="home-project-open">Öffnen <?= icon('right') ?></span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <?php
  $calFirst = new DateTimeImmutable(sprintf('%04d-%02d-01', $homeCalYear, $homeCalMonth));
  $calPrev = $calFirst->modify('-1 month');
  $calNext = $calFirst->modify('+1 month');
  ?>
  <section class="home-section home-calendar-section" id="home-calendar">
    <header class="home-section-head">
      <h3>Kalender</h3>
      <div class="hcal-nav">
        <a class="icon-btn" href="index.php?view=home&amp;cal=<?= h($calPrev->format('Y-m')) ?>#home-calendar" title="Vorheriger Monat"><?= icon('left') ?></a>
        <strong><?= h(de_month($homeCalMonth) . ' ' . $homeCalYear) ?></strong>
        <a class="icon-btn" href="index.php?view=home&amp;cal=<?= h($calNext->format('Y-m')) ?>#home-calendar" title="Nächster Monat"><?= icon('right') ?></a>
        <a class="btn small ghost" href="index.php?view=home#home-calendar">Heute</a>
      </div>
    </header>
    <?php
    $tcEvents = $homeCalEvents;
    $tcYear = $homeCalYear;
    $tcMonth = $homeCalMonth;
    $tcToday = date('Y-m-d');
    $tcAddTicket = false;
    $tcUsers = $homeCalUsers;
    $tcCurrentUser = $user;
    require __DIR__ . '/_timeline_calendar.php';
    ?>
    <p class="hint home-cal-note">Alle Projekte, in denen du Mitglied bist.</p>
  </section>

  <section class="home-section" id="home-mine">
    <header class="home-section-head">
      <h3>Meine Aufgaben</h3>
      <span class="muted"><?= count($mineOpenRows) ?> offen · <?= count($mineDoneRows) ?> erledigt</span>
    </header>
    <?php if (!$homeMine): ?>
      <div class="home-empty">
        <p>Dir ist gerade nichts zugewiesen.</p>
        <a class="btn small primary" href="index.php?view=board"><?= icon('board') ?> Zum Board</a>
      </div>
    <?php else: ?>
      <?php $renderRows($homeMine, 'mine', 'mir zugewiesen'); ?>
    <?php endif; ?>
  </section>

  <?php if ($homeWatched): ?>
    <section class="home-section">
      <header class="home-section-head">
        <h3>Beobachtet</h3>
        <span class="muted"><?= count($homeWatched) ?> Tickets · nicht dir zugewiesen</span>
      </header>
      <?php $renderRows($homeWatched, 'watch', 'beobachtet'); ?>
    </section>
  <?php endif; ?>
</div>
