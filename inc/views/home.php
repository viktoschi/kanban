<?php
/** @var array $day aus my_day() */
/** @var array $dayNotes aus my_notifications() */
/** @var array $homeCalEvents */
/** @var array $homeCalUsers */
/** @var int $homeCalYear */
/** @var int $homeCalMonth */
/** @var array $user */
$today = date('Y-m-d');
$dayGroups = ['overdue' => 'Überfällig', 'today' => 'Heute', 'week' => 'Diese Woche', 'next' => 'Nächste Woche', 'later' => 'Später', 'none' => 'Ohne Datum'];
$dayProjects = array_filter($day['projects'], static fn(array $project): bool => $project['first_bucket'] > 0);

$dayList = static function (array $tasks) use ($today): void { ?>
  <ul class="day-list">
    <?php foreach ($tasks as $task): ?>
      <?php
      $id = (int)$task['id'];
      $isDone = (int)$task['is_done'] === 1;
      $due = (string)$task['due_date'];
      $dueClass = $isDone || $due === '' || $due > $today ? '' : ($due === $today ? ' today' : ' overdue');
      $priority = priority_meta((string)$task['priority']);
      ?>
      <li class="day-task<?= $isDone ? ' is-done' : '' ?>" data-task="<?= $id ?>">
        <?php if ($task['other_bucket']): ?>
          <button type="button" class="day-check" data-day-check="<?= (int)$task['other_bucket'] ?>" title="<?= $isDone ? 'Wieder öffnen' : 'Erledigt' ?>" aria-label="<?= h('„' . $task['title'] . '“ ' . ($isDone ? 'wieder öffnen' : 'als erledigt abhaken')) ?>"><span><?= icon('check') ?></span></button>
        <?php endif; ?>
        <a class="day-open" href="<?= h(ticket_url($id, (int)$task['project_id'])) ?>" data-open="<?= $id ?>" data-project="<?= (int)$task['project_id'] ?>">
          <span class="day-title">
            <?php if ((int)$task['is_epic'] === 1): ?><span class="search-epic-crown" title="Epic"><?= icon('epic') ?></span><?php else: ?><?= issue_type_icon((string)$task['issue_type']) ?><?php endif; ?>
            <?php if ($task['priority'] !== 'normal'): ?><span class="prio" style="--p:<?= h($priority['color']) ?>" title="Priorität: <?= h($priority['label']) ?>"><?= h($priority['icon']) ?></span><?php endif; ?>
            <span><?= h($task['title']) ?></span>
          </span>
          <span class="day-meta">
            <span class="day-project"><span class="project-dot" style="--c:<?= h($task['project_color']) ?>"></span><span><?= h($task['project_name']) ?></span></span>
            <span class="day-status"><?= h($task['is_waiting'] && !$isDone ? 'wartet auf andere Aufgabe' : $task['bucket_name']) ?></span>
          </span>
          <span class="day-due<?= $dueClass ?>"<?= $due !== '' ? ' title="Fällig am ' . h(fmt_date($due)) . '"' : '' ?>><?= repeat_mark($task) ?><?= $due !== '' ? h(day_label($due)) : '' ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php };
?>
<div class="day" data-panel-page>
  <div class="day-main" data-part="tasks">
    <?php foreach ($dayGroups as $key => $label): ?>
      <?php $tasks = $day['groups'][$key]; ?>
      <?php if (!$tasks && $key !== 'today') { continue; } ?>
      <section class="day-group <?= $key ?>">
        <h2><?= $label ?><?php if ($tasks): ?> <span><?= count($tasks) ?></span><?php endif; ?></h2>
        <?php if ($tasks) { $dayList($tasks); } ?>
        <?php if ($key === 'today' && $dayProjects): ?>
          <form class="day-add" id="dayAdd">
            <?= icon('plus') ?>
            <input type="text" name="title" maxlength="200" placeholder="Aufgabe für heute" aria-label="Neue Aufgabe für heute" autocomplete="off" enterkeyhint="done">
            <select name="project" aria-label="Projekt der neuen Aufgabe"<?= count($dayProjects) === 1 ? ' hidden' : '' ?>>
              <?php foreach ($dayProjects as $project): ?>
                <option value="<?= $project['id'] ?>" data-bucket="<?= $project['first_bucket'] ?>"<?= $project['id'] === current_project_id() ? ' selected' : '' ?>><?= h($project['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn small primary">Anlegen</button>
          </form>
        <?php elseif ($key === 'today' && !$day['projects']): ?>
          <p class="muted">Du bist noch in keinem Projekt. <a href="index.php?view=projects">Zu den Projekten</a></p>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <?php foreach (['watched' => 'Beobachtet', 'done' => 'Zuletzt erledigt'] as $key => $label): ?>
      <?php if ($day[$key]): ?>
        <details class="day-group day-fold" data-fold="<?= $key ?>">
          <summary><h2><?= $label ?> <span><?= count($day[$key]) ?></span></h2></summary>
          <?php $dayList($day[$key]); ?>
        </details>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>

  <aside class="day-side">
    <section class="day-card day-notes" data-part="notes">
      <header><h2>Briefkasten</h2><a href="index.php?view=notifications">Alle</a></header>
      <?php if ($dayNotes): ?>
        <ul class="notes"><?php foreach ($dayNotes as $note) { require __DIR__ . '/_note.php'; } ?></ul>
      <?php else: ?>
        <p class="muted">Noch keine Nachrichten.</p>
      <?php endif; ?>
    </section>
    <section class="day-card" data-part="week">
      <header><h2>Diese Woche</h2><a href="#home-calendar">Kalender</a></header>
      <ol class="day-week">
        <?php foreach ($day['week'] as $date => $count): ?>
          <li<?= $date === $today ? ' class="today"' : '' ?> title="<?= $count === 1 ? '1 Aufgabe' : $count . ' Aufgaben' ?>"><span><?= de_weekday(strtotime($date)) ?></span><b><?= (int)substr($date, 8) ?></b><i<?= $count ? '' : ' hidden' ?>></i></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php if ($day['projects']): ?>
      <section class="day-card" data-part="projects">
        <header><h2>Projekte</h2><a href="index.php?view=projects">Alle</a></header>
        <?php foreach ($day['projects'] as $project): ?>
          <a class="day-progress" href="<?= h(project_url('board', [], $project['id'])) ?>" style="--c:<?= h($project['color']) ?>;--done:<?= $project['percent'] ?>%" title="<?= $project['percent'] ?> % erledigt"><strong><?= h($project['name']) ?></strong><span><?= $project['open'] ?> offen</span></a>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
  </aside>

  <?php
  $calFirst = new DateTimeImmutable(sprintf('%04d-%02d-01', $homeCalYear, $homeCalMonth));
  $tcEvents = $homeCalEvents;
  $tcYear = $homeCalYear;
  $tcMonth = $homeCalMonth;
  $tcToday = $today;
  $tcAddTicket = false;
  $tcUsers = $homeCalUsers;
  $tcCurrentUser = $user;
  ?>
  <section class="day-card day-calendar" id="home-calendar">
    <header>
      <h2>Kalender</h2>
      <span class="hint">alle Projekte, in denen du Mitglied bist</span>
      <div class="cal-toolbar">
        <a class="icon-btn" href="index.php?view=home&amp;cal=<?= $calFirst->modify('-1 month')->format('Y-m') ?>#home-calendar" title="Vorheriger Monat"><?= icon('left') ?></a>
        <strong><?= h(de_month($homeCalMonth) . ' ' . $homeCalYear) ?></strong>
        <a class="icon-btn" href="index.php?view=home&amp;cal=<?= $calFirst->modify('+1 month')->format('Y-m') ?>#home-calendar" title="Nächster Monat"><?= icon('right') ?></a>
        <a class="btn small ghost" href="index.php?view=home#home-calendar">Heute</a>
      </div>
    </header>
    <?php require __DIR__ . '/_timeline_calendar.php'; ?>
  </section>
</div>
