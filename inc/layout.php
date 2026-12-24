<?php
declare(strict_types=1);

function icon(string $name, string $class = ''): string
{
    static $paths = [
        'board' => '<rect x="3" y="3" width="7" height="18" rx="1.5"/><rect x="14" y="3" width="7" height="11" rx="1.5"/>',
        'home' => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19.5c.7-3.2 2.9-5 5.5-5s4.8 1.8 5.5 5"/><circle cx="17" cy="9" r="2.4"/><path d="M15.5 14.6c2.3.2 4 1.8 4.5 4.4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-3.7 4-5.8 7.5-5.8s6.5 2.1 7.5 5.8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'comment' => '<path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-7a8 8 0 0 1 8-8h2a8 8 0 0 1 8 4Z"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
        'logout' => '<path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4"/><path d="M15 8l4 4-4 4M19 12H9"/>',
        'dots' => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
        'trash' => '<path d="M4 7h16M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M7 7l1 13h8l1-13"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'block' => '<circle cx="12" cy="12" r="8.5"/><path d="M6 6l12 12"/>',
        'left' => '<path d="m14 6-6 6 6 6"/>',
        'right' => '<path d="m10 6 6 6-6 6"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
        'moon' => '<path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18h1.2a2.4 2.4 0 0 0 0-4.8H12a2.2 2.2 0 0 1 0-4.4h4.3A4.7 4.7 0 0 0 21 7.1 4.1 4.1 0 0 0 16.9 3Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="9.5" cy="6.5" r="1"/><circle cx="14.5" cy="6.5" r="1"/>',
        'poker' => '<rect x="3" y="5" width="11" height="16" rx="2"/><path d="M9 3h9a2 2 0 0 1 2 2v12"/><path d="m8.5 11 3-3 3 3-3 3-3-3Z"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.3"/>',
        'graph' => '<circle cx="5" cy="12" r="2.2"/><circle cx="19" cy="6" r="2.2"/><circle cx="19" cy="18" r="2.2"/><path d="m7.1 11 9.8-4M7.1 13l9.8 4"/>',
        'lock' => '<rect x="4.5" y="10" width="15" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'chain' => '<path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.1-1.1"/>',
        'code' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/>',
        'bell' => '<path d="M18 9a6 6 0 1 0-12 0c0 5-2 6-2 6h16s-2-1-2-6"/><path d="M10.5 20a2 2 0 0 0 3 0"/>',
        'epic' => '<path d="m3 8 4.5 4L12 5l4.5 7L21 8l-1.8 10H4.8L3 8Z"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
        'settings' => '<circle cx="12" cy="12" r="3.2"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1.11-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.64 8.9a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.54a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.46 9c.14.37.49.62.89.64H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1.36Z"/>',
        'download' => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
        'story' => '<path d="M6 3h12v18l-6-4.2L6 21V3Z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'archive' => '<rect x="3" y="4" width="18" height="5" rx="1.5"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4"/>',
        'wiki' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
        'backlog' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
    ];
    return '<svg class="icon ' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Symbol für einen Aufgabentyp; normale Aufgaben bekommen keins. */
function issue_type_icon(string $type): string
{
    if ($type !== 'story') {
        return '';
    }
    return '<span class="type-icon type-story" title="Story" aria-label="Story">' . icon('story') . '</span>';
}

/** Kleiner Ring für den Stand einer Checkliste; grün, sobald alles erledigt ist. */
function progress_ring(int $done, int $total): string
{
    $share = $total > 0 ? (int)round(min($done, $total) / $total * 100) : 0;
    return '<svg class="ring' . ($total > 0 && $done >= $total ? ' full' : '') . '" viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6"/><circle class="v" cx="8" cy="8" r="6" pathLength="100" stroke-dasharray="' . $share . ' 100"/></svg>';
}

function boot_json(): string
{
    $user = current_user();

    $users = [];
    foreach (project_users(current_project_id()) as $u) {
        $users[] = [
            'id' => (int)$u['id'],
            'username' => $u['username'],
            'display_name' => $u['display_name'],
            'color' => $u['color'],
            'is_active' => (int)$u['is_active'],
        ];
    }

    $buckets = [];
    foreach (get_buckets() as $b) {
        $buckets[] = [
            'id' => (int)$b['id'],
            'name' => $b['name'],
            'color' => $b['color'],
            'is_done' => (int)$b['is_done'],
            'wip_limit' => (int)$b['wip_limit'],
            'assignee_count' => (int)($b['assignee_count'] ?? 0),
        ];
    }

    $labels = [];
    foreach (labels_all() as $l) {
        $labels[] = [
            'id' => (int)$l['id'],
            'name' => $l['name'],
            'color' => $l['color'],
        ];
    }

    $epics = [];
    $projectId = current_project_id();
    $currentProject = current_project();
    $epicStmt = db()->prepare('SELECT id, title FROM tickets WHERE is_epic = 1 AND project_id = ? AND archived_at IS NULL ORDER BY title COLLATE DE');
    $epicStmt->execute([$projectId]);
    foreach ($epicStmt->fetchAll() as $epic) {
        $epics[] = ['id' => (int)$epic['id'], 'title' => $epic['title']];
    }

    $ticketNumbers = [];
    $numberStmt = db()->prepare('SELECT id, ticket_number FROM tickets WHERE project_id = ?');
    $numberStmt->execute([$projectId]);
    foreach ($numberStmt->fetchAll() as $row) {
        $ticketNumbers[(int)$row['id']] = (int)$row['ticket_number'];
    }

    $projects = [];
    foreach (projects_all() as $project) {
        $projects[] = [
            'id' => (int)$project['id'],
            'name' => $project['name'],
            'color' => $project['color'],
        ];
    }

    $jqlSortFields = [];
    foreach (search_columns() as $column) {
        if (!empty($column['sort'])) {
            $jqlSortFields[] = ['value' => (string)$column['sort'], 'label' => (string)$column['label']];
        }
    }

    $data = [
        'csrf' => csrf_token(),
        'basePath' => app_base_path(),
        'projectCode' => (string)($currentProject['short_code'] ?? ''),
        'ticket' => isset($_GET['ticket']) && ctype_digit((string)$_GET['ticket']) ? (int)$_GET['ticket'] : 0,
        'me' => $user ? [
            'id' => (int)$user['id'],
            'display_name' => $user['display_name'],
            'is_admin' => (int)$user['is_admin'],
            'project_admin' => is_project_admin($user, current_project_id()) ? 1 : 0,
        ] : null,
        'users' => $users,
        'buckets' => $buckets,
        'labels' => $labels,
        'epics' => $epics,
        'ticketNumbers' => (object)$ticketNumbers,
        'projects' => $projects,
        'project_id' => $projectId,
        'jqlSortFields' => $jqlSortFields,
        'view' => $_GET['view'] ?? 'board',
    ];

    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function layout_top(string $title, string $active, array $user): void
{
    $flash = pull_flash();
    $admin = is_admin($user);
    $themes = [
        'dark' => ['Nacht', '#343a46'], 'loden' => ['Loden', '#4f8a68'], 'fuchs' => ['Fuchs', '#b4622f'], 'bordeaux' => ['Bordeaux', '#8e2b3f'],
        'mitternacht' => ['Mitternacht', '#2f5d9e'], 'kohle' => ['Kohle', '#2a2a2e'], 'light' => ['Hell', '#e8eaf0'],
    ];
    $currentProject = current_project();
    $projects = projects_all();
    $pendingUsers = 0;
    if ($admin) {
        $pendingUsers = (int)db()->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn();
    }
    $unreadNotifications = notifications_unread_count((int)$user['id']);
    $notificationBadge = $unreadNotifications > 99 ? '99+' : (string)$unreadNotifications;
    $recentNotifications = [];
    $st = db()->prepare('SELECT n.*, t.title AS ticket_title, t.is_epic, t.project_id, p.short_code AS project_code,
            u.display_name AS actor_name, u.color AS actor_color
        FROM notifications n
        LEFT JOIN tickets t ON t.id = n.ticket_id
        LEFT JOIN projects p ON p.id = t.project_id
        LEFT JOIN users u ON u.id = n.actor_id
        WHERE n.user_id = ?
        ORDER BY n.id DESC LIMIT 8');
    $st->execute([(int)$user['id']]);
    foreach ($st->fetchAll() as $noteRow) {
        $recentNotifications[] = [
            'id' => (int)$noteRow['id'],
            'ticket_id' => $noteRow['ticket_id'] !== null ? (int)$noteRow['ticket_id'] : null,
            'ticket_title' => $noteRow['ticket_title'],
            'is_epic' => (int)($noteRow['is_epic'] ?? 0),
            'project_id' => $noteRow['project_id'] !== null ? (int)$noteRow['project_id'] : null,
            'project_code' => $noteRow['project_code'],
            'text' => $noteRow['text'],
            'ago' => time_ago($noteRow['created_at']),
            'actor_name' => $noteRow['actor_name'],
            'actor_color' => $noteRow['actor_color'],
            'unread' => (int)$noteRow['is_read'] === 0,
        ];
    }
    ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f1115">
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Kanban">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<title><?= h($title) ?> · Kanban</title>
<script nonce="<?= h(csp_nonce()) ?>">
(function () {
  try {
    var theme = localStorage.getItem('kanban-theme');
    if (['light', 'loden', 'fuchs', 'bordeaux', 'mitternacht', 'kohle'].indexOf(theme) < 0) theme = 'dark';
    document.documentElement.setAttribute('data-theme', theme);
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'dark');
  }
})();
</script>
<link rel="stylesheet" href="assets/style.css?v=<?= h(APP_VERSION) ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%235b5fc7'/%3E%3Ctext x='16' y='22' font-size='18' font-family='Segoe UI,Arial' font-weight='700' fill='white' text-anchor='middle'%3EK%3C/text%3E%3C/svg%3E">
</head>
<body data-view="<?= h($active) ?>"<?= in_array($active, ['home', 'search', 'calendar'], true) ? ' data-live-page="1"' : '' ?>>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="index.php?view=home">
      <span class="brand-mark">K</span>
      <span class="brand-text"><strong>Kanban</strong><small>Teamboard</small></span>
    </a>
    <form class="project-switch" method="get" action="index.php">
      <label class="project-switch-label">Projekt</label>
      <select name="project" aria-label="Projekt wechseln" data-autosubmit>
        <?php foreach ($projects as $project): ?>
          <option value="<?= (int)$project['id'] ?>" <?= (int)$project['id'] === (int)($currentProject['id'] ?? 0) ? 'selected' : '' ?>><?= h($project['name']) ?> · <?= h($project['short_code']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <nav class="nav">
      <a class="nav-item <?= $active === 'home' ? 'active' : '' ?>" href="index.php?view=home"><?= icon('home') ?><span>Übersicht</span></a>
      <div class="nav-group">
        <div class="nav-group-label"><span class="project-dot" style="--c:<?= h($currentProject['color'] ?? '#6264a7') ?>"></span>Projekt<?= $currentProject ? ' · ' . h($currentProject['short_code']) : '' ?></div>
        <a class="nav-item <?= $active === 'board' ? 'active' : '' ?>" href="index.php?view=board"><?= icon('board') ?><span>Board</span></a>
        <?php if (!empty($currentProject['scrum_enabled'])): ?>
          <a class="nav-item <?= $active === 'backlog' ? 'active' : '' ?>" href="index.php?view=backlog"><?= icon('backlog') ?><span>Backlog</span></a>
        <?php endif; ?>
        <a class="nav-item <?= in_array($active, ['search', 'searches'], true) ? 'active' : '' ?>" href="index.php?view=search"><?= icon('search') ?><span>Suche</span></a>
        <a class="nav-item <?= $active === 'calendar' ? 'active' : '' ?>" href="index.php?view=calendar&amp;v=2"><?= icon('calendar') ?><span>Kalender</span></a>
        <a class="nav-item <?= $active === 'tags' ? 'active' : '' ?>" href="index.php?view=tags"><?= icon('tag') ?><span>Tags</span></a>
        <a class="nav-item <?= $active === 'relations' ? 'active' : '' ?>" href="index.php?view=relations"><?= icon('graph') ?><span>Beziehungen</span></a>
        <a class="nav-item <?= $active === 'poker' ? 'active' : '' ?>" href="index.php?view=poker"><?= icon('poker') ?><span>Poker</span></a>
        <a class="nav-item <?= $active === 'reports' ? 'active' : '' ?>" href="index.php?view=reports"><?= icon('chart') ?><span>Berichte</span></a>
        <a class="nav-item <?= $active === 'archive' ? 'active' : '' ?>" href="index.php?view=archive"><?= icon('archive') ?><span>Archiv</span></a>
        <a class="nav-item <?= $active === 'settings' ? 'active' : '' ?>" href="index.php?view=settings"><?= icon('settings') ?><span>Einstellungen</span></a>
      </div>
      <div class="nav-group">
        <div class="nav-group-label">Allgemein</div>
        <a class="nav-item <?= $active === 'wiki' ? 'active' : '' ?>" href="index.php?view=wiki"><?= icon('wiki') ?><span>Wiki</span></a>
        <a class="nav-item <?= $active === 'projects' ? 'active' : '' ?>" href="index.php?view=projects"><?= icon('folder') ?><span>Projekte</span></a>
        <a class="nav-item <?= $active === 'notifications' ? 'active' : '' ?>" href="index.php?view=notifications"><?= icon('bell') ?><span>Benachrichtigungen</span><?php if ($unreadNotifications > 0): ?><span class="nav-badge"><?= h($notificationBadge) ?></span><?php endif; ?></a>
        <?php if ($admin): ?>
          <a class="nav-item <?= $active === 'users' ? 'active' : '' ?>" href="index.php?view=users"><?= icon('users') ?><span>Benutzer</span><?php if ($pendingUsers > 0): ?><span class="nav-badge"><?= $pendingUsers ?></span><?php endif; ?></a>
        <?php endif; ?>
        <a class="nav-item <?= $active === 'profile' ? 'active' : '' ?>" href="index.php?view=profile"><?= icon('user') ?><span>Profil</span></a>
      </div>
      <div class="nav-mobile">
        <form method="post" action="index.php">
          <input type="hidden" name="form" value="logout">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <button class="nav-item"><?= icon('logout') ?><span>Abmelden</span></button>
        </form>
        <div class="theme-row" role="group" aria-label="Farbschema">
          <?php foreach ($themes as $theme => [$themeName, $themeColor]): ?>
            <button type="button" data-theme-choice="<?= $theme ?>" title="<?= $themeName ?>" aria-label="Farbschema <?= $themeName ?>"><span class="theme-dot" style="--c:<?= $themeColor ?>"></span></button>
          <?php endforeach; ?>
        </div>
      </div>
    </nav>
    <div class="sidebar-foot">
      <a class="me" href="index.php?view=profile">
        <?= avatar($user, 'sm') ?>
        <span class="me-name"><?= h($user['display_name']) ?></span>
      </a>
      <form method="post" action="index.php">
        <input type="hidden" name="form" value="logout">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <button class="icon-btn light" title="Abmelden"><?= icon('logout') ?></button>
      </form>
      <div class="theme-wrap">
        <button type="button" class="icon-btn light" id="themeToggle" title="Farbschema wechseln"><?= icon('palette') ?></button>
        <div class="theme-menu" id="themeMenu" hidden>
          <?php foreach ($themes as $theme => [$themeName, $themeColor]): ?>
            <button type="button" data-theme-choice="<?= $theme ?>"><span class="theme-dot" style="--c:<?= $themeColor ?>"></span><?= $themeName ?></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </aside>
  <main class="main">
    <header class="topbar">
      <h1><?= h($title) ?></h1>
      <?php if ($currentProject): ?>
        <span class="project-chip" title="Aktuelles Projekt"><span class="project-dot" style="--c:<?= h($currentProject['color']) ?>"></span><?= h($currentProject['name']) ?> · <?= h($currentProject['short_code']) ?></span>
      <?php endif; ?>
      <span class="today"><?= h(de_weekday(time()) . ', ' . date('j.') . ' ' . de_month((int)date('n'))) ?></span>
      <span class="grow"></span>
      <div class="topbar-tools">
      <?php if ($active === 'board'): // am Handy sind Suche und Filter eingeklappt ?>
        <button type="button" class="icon-btn board-toggle" data-board-toggle="search" aria-controls="boardToolbar" aria-expanded="<?= is_string($_GET['q'] ?? null) && trim($_GET['q']) !== '' ? 'true' : 'false' ?>" aria-label="Karten filtern"><?= icon('search') ?></button>
        <button type="button" class="icon-btn board-toggle" data-board-toggle="tools" aria-controls="boardToolbar" aria-expanded="false" aria-label="Personen, Filter und Zeilen"><?= icon('filter') ?></button>
      <?php endif; ?>
      <div class="notif-wrap">
        <button type="button" class="icon-btn notif-toggle" id="notifToggle" aria-label="Benachrichtigungen" aria-expanded="false" title="Benachrichtigungen">
          <?= icon('bell') ?>
          <?php if ($unreadNotifications > 0): ?><span class="notif-badge"><?= h($notificationBadge) ?></span><?php endif; ?>
        </button>
        <div class="notif-menu" id="notifMenu" hidden>
          <div class="notif-menu-head">
            <strong>Benachrichtigungen</strong>
            <span><?= $unreadNotifications > 0 ? (int)$unreadNotifications . ' neu' : 'Alles gelesen' ?></span>
          </div>
          <?php if (!$recentNotifications): ?>
            <p class="notif-empty muted">Nichts Neues.</p>
          <?php else: ?>
            <ul class="notif-list">
              <?php foreach ($recentNotifications as $note): ?>
                <?php
                $noteHref = $note['ticket_id'] !== null
                    ? ticket_url((int)$note['ticket_id'], $note['project_id']) . '?note=' . (int)$note['id']
                    : 'index.php?view=notifications';
                $noteSuffix = $note['ticket_id'] !== null
                    ? ($note['is_epic'] === 1 ? 'Epic' : 'Aufgabe') . ' ' . ticket_key((int)$note['ticket_id'], $note['project_id'])
                    : '';
                ?>
                <li class="notif-item<?= $note['unread'] ? ' unread' : '' ?>">
                  <a href="<?= h($noteHref) ?>">
                    <?= avatar(['display_name' => $note['actor_name'], 'color' => $note['actor_color']], 'sm') ?>
                    <span class="notif-text"><?= h($note['text']) ?><small><?= h($note['ago']) ?><?= $noteSuffix !== '' ? ' &middot; ' . h($noteSuffix) : '' ?></small></span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <a class="notif-all" href="index.php?view=notifications">Alle anzeigen</a>
        </div>
      </div>
      </div>
      <button type="button" class="btn primary topbar-new" data-action="new-ticket"><?= icon('plus') ?><span>Neue Aufgabe</span></button>
    </header>
    <div class="content">
      <?php foreach ($flash as $item): ?>
        <div class="alert <?= $item['type'] === 'error' ? 'error' : 'ok' ?>"><?= h($item['text']) ?></div>
      <?php endforeach; ?>
<?php
}

function layout_bottom(): void
{
    ?>
    </div>
    <?php $mobileView = (string)($_GET['view'] ?? 'board'); ?>
    <?php if (in_array($mobileView, ['home', 'board', 'search', 'searches', 'calendar', 'poker', 'relations', 'tags'], true)): ?>
      <button type="button" class="mobile-fab" data-action="new-ticket" aria-label="Neue Aufgabe" title="Neue Aufgabe"><?= icon('plus') ?></button>
    <?php endif; ?>
    <?php $tabActive = static function (array $views) use ($mobileView): string { return in_array($mobileView, $views, true) ? ' active' : ''; }; ?>
    <nav class="mobile-tabbar" aria-label="Hauptnavigation">
      <a class="mobile-tab<?= $tabActive(['home']) ?>" href="index.php?view=home"><?= icon('home') ?><span>Übersicht</span></a>
      <a class="mobile-tab<?= $tabActive(['board']) ?>" href="index.php?view=board"><?= icon('board') ?><span>Board</span></a>
      <a class="mobile-tab<?= $tabActive(['search', 'searches']) ?>" href="index.php?view=search"><?= icon('search') ?><span>Suche</span></a>
      <a class="mobile-tab<?= $tabActive(['calendar']) ?>" href="index.php?view=calendar&amp;v=2"><?= icon('calendar') ?><span>Kalender</span></a>
      <button type="button" class="mobile-tab<?= in_array($mobileView, ['home', 'board', 'search', 'searches', 'calendar'], true) ? '' : ' active' ?>" id="mobileMore" aria-expanded="false"><?= icon('dots') ?><span>Mehr</span></button>
    </nav>
  </main>
</div>

<dialog id="ticketDialog" class="dialog ticket-dialog" aria-label="Aufgabe"><div id="ticketBody"></div></dialog>

<dialog id="sketchDialog" class="dialog sketch-dialog">
  <iframe id="sketchFrame" title="Zeichnung" src="about:blank"></iframe>
</dialog>

<dialog id="createTicketDialog" class="dialog">
  <form id="createTicketForm" class="dialog-form">
    <header class="dlg-head">
      <h2 id="createTitle">Neue Aufgabe</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <label class="field">Titel
        <input name="title" required maxlength="200" autocomplete="off" placeholder="Worum geht es?">
      </label>
      <div class="grid-2">
        <label class="field">Typ
          <select name="issue_type">
            <option value="task" selected>Aufgabe</option>
            <option value="story">Story</option>
            <option value="epic">Epic</option>
          </select>
        </label>
        <label class="field">Status
          <select name="bucket_id"></select>
        </label>
      </div>
      <div class="grid-2">
        <label class="field">Bearbeiter
          <select name="assignee_id"></select>
        </label>
        <label class="field">Fällig
          <input type="date" name="due_date">
        </label>
      </div>
      <details class="more-fields" id="createMore">
        <summary>Weitere Angaben <span class="hint">Beschreibung, Priorität, Start, Epic, Labels, Checkliste</span></summary>
        <div class="more-fields-body">
          <label class="field">Kurzbeschreibung <span class="hint">erscheint beim Zeigen auf die Karte</span>
            <input name="description" maxlength="1000" autocomplete="off" placeholder="Kurz worum es geht …">
          </label>
          <label class="field">Beschreibung <span class="hint">Markdown</span>
            <textarea name="summary" rows="4" placeholder="Ausführliche Beschreibung …"></textarea>
          </label>
          <div class="grid-2">
            <label class="field">Priorität
              <select name="priority">
                <option value="low">Niedrig</option>
                <option value="normal" selected>Normal</option>
                <option value="high">Hoch</option>
                <option value="urgent">Dringend</option>
              </select>
            </label>
            <label class="field">Start
              <input type="date" name="start_date">
            </label>
          </div>
          <label class="field create-epic-field">Epic
            <select name="epic_id"><option value="">Kein Epic</option></select>
          </label>
          <div class="field">Labels
            <div class="label-picker" id="createLabels"></div>
          </div>
          <label class="field">Checkliste <span class="hint">ein Punkt pro Zeile</span>
            <textarea name="checklist" rows="3" placeholder="Erster Punkt&#10;Zweiter Punkt"></textarea>
          </label>
        </div>
      </details>
    </div>
    <footer class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Aufgabe anlegen</button>
    </footer>
  </form>
</dialog>

<dialog id="bucketDialog" class="dialog small">
  <form id="bucketForm" class="dialog-form">
    <header class="dlg-head">
      <h2 id="bucketTitle">Neue Spalte</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <label class="field">Name
        <input name="name" required maxlength="40" autocomplete="off" placeholder="z. B. In Arbeit">
      </label>
      <label class="field">Farbe
        <span class="swatches" id="bucketSwatches"></span>
        <input type="color" name="color" class="color-input" value="#6264a7" title="Eigene Farbe">
      </label>
      <label class="check"><input type="checkbox" name="is_done"> <span>Zählt als erledigt</span></label>
      <details class="more-fields" id="bucketWip">
        <summary>WIP-Limit <span class="hint">höchstens so viele Aufgaben in dieser Spalte</span></summary>
        <div class="more-fields-body">
          <label class="field">Aufgaben (0 = unbegrenzt)
            <input type="number" name="wip_limit" min="0" max="999" step="1" value="0">
          </label>
          <label class="field">Vorschlag
            <select name="wip_suggest">
              <option value="">Selbst festlegen</option>
              <option value="active">2 pro aktivem Nutzer</option>
              <option value="assignees">2 pro Bearbeiter dieser Spalte</option>
            </select>
            <span class="hint" id="wipSuggestHint">Epics zählen nicht mit.</span>
          </label>
        </div>
      </details>
    </div>
    <footer class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Speichern</button>
    </footer>
  </form>
</dialog>

<dialog id="moveDialog" class="dialog small">
  <form id="moveForm" class="dialog-form">
    <header class="dlg-head">
      <h2>Spalte löschen</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <p>In dieser Spalte liegen noch <strong id="moveCount">0</strong> Aufgaben. Wohin sollen sie?</p>
      <label class="field">Verschieben nach
        <select name="target"></select>
      </label>
    </div>
    <footer class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn danger">Verschieben und löschen</button>
    </footer>
  </form>
</dialog>

<dialog id="confirmDialog" class="dialog small">
  <form method="dialog" class="dialog-form">
    <header class="dlg-head">
      <h2 id="confirmTitle">Sicher?</h2>
    </header>
    <div class="dialog-body">
      <p id="confirmText"></p>
    </div>
    <footer class="dlg-foot">
      <button value="no" class="btn ghost">Abbrechen</button>
      <button value="yes" class="btn danger" id="confirmYes">Löschen</button>
    </footer>
  </form>
</dialog>

<div id="toasts" class="toasts"></div>

<script type="application/json" id="boot"><?= boot_json() ?></script>
<script src="assets/app.js?v=<?= h(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}
