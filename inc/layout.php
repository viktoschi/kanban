<?php
declare(strict_types=1);

/** Seiten eines Projekts: Beschriftung, Symbol und ob sie im Kopf unter „Mehr“ stehen. */
const PROJECT_PAGES = [
    'board' => ['Board', 'board', false],
    'backlog' => ['Backlog', 'backlog', false],
    'search' => ['Liste', 'list', false],
    'calendar' => ['Kalender', 'calendar', false],
    'reports' => ['Berichte', 'chart', false],
    'tags' => ['Tags', 'tag', true],
    'relations' => ['Beziehungen', 'graph', true],
    'poker' => ['Poker', 'poker', true],
    'archive' => ['Archiv und Papierkorb', 'archive', true],
    'settings' => ['Einstellungen', 'settings', true],
];

const THEMES = [
    'dark' => ['Nacht', '#343a46'], 'loden' => ['Loden', '#4f8a68'], 'fuchs' => ['Fuchs', '#b4622f'], 'bordeaux' => ['Bordeaux', '#8e2b3f'],
    'mitternacht' => ['Mitternacht', '#2f5d9e'], 'kohle' => ['Kohle', '#2a2a2e'], 'light' => ['Hell', '#e8eaf0'],
];

function icon(string $name, string $class = ''): string
{
    static $paths = [
        'board' => '<rect x="3" y="3" width="7" height="18" rx="1.5"/><rect x="14" y="3" width="7" height="11" rx="1.5"/>',
        'home' => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19.5c.7-3.2 2.9-5 5.5-5s4.8 1.8 5.5 5"/><circle cx="17" cy="9" r="2.4"/><path d="M15.5 14.6c2.3.2 4 1.8 4.5 4.4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20c1-3.7 4-5.8 7.5-5.8s6.5 2.1 7.5 5.8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'pen' => '<path d="M4 20l4-1 11-11a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"/><path d="M13.5 6.5l3 3"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'comment' => '<path d="M21 12a8 8 0 0 1-8 8H7l-4 3v-7a8 8 0 0 1 8-8h2a8 8 0 0 1 8 4Z"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/>',
        'repeat' => '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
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
        'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'backlog' => '<path d="M4 5h16M4 10h16M4 15h9M4 20h9"/><path d="M18 14v7M15 18l3 3 3-3"/>',
        'keyboard' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M14 10h.01M17.5 10h.01M8 14h8"/>',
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
    $jqlSortFields = [];
    foreach (search_columns() as $column) {
        if (!empty($column['sort'])) {
            $jqlSortFields[] = ['value' => (string)$column['sort'], 'label' => (string)$column['label']];
        }
    }

    $data = project_context() + [
        'csrf' => csrf_token(),
        'basePath' => app_base_path(),
        'ticket' => isset($_GET['ticket']) && ctype_digit((string)$_GET['ticket']) ? (int)$_GET['ticket'] : 0,
        'me' => $user ? [
            'id' => (int)$user['id'],
            'display_name' => $user['display_name'],
            'is_admin' => (int)$user['is_admin'],
        ] : null,
        'projects' => array_map(static fn(array $project): array => [
            'id' => (int)$project['id'],
            'name' => $project['name'],
            'code' => $project['short_code'],
            'color' => $project['color'],
        ], projects_all()),
        'jqlSortFields' => $jqlSortFields,
        'view' => $_GET['view'],
    ];

    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

/** Farbschemata als Reihe von Punkten */
function theme_row(): string
{
    $html = '';
    foreach (THEMES as $theme => [$name, $color]) {
        $html .= '<button type="button" data-theme-choice="' . $theme . '" title="' . $name . '" aria-label="Farbschema ' . $name . '"><span class="theme-dot" style="--c:' . $color . '"></span></button>';
    }
    return '<div class="theme-row" role="group" aria-label="Farbschema">' . $html . '</div>';
}

/** Abmelden gibt es im Benutzermenü und am Handy unter „Mehr“ */
function logout_form(string $class = ''): string
{
    return '<form method="post" action="index.php"><input type="hidden" name="form" value="logout"><input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">'
        . '<button class="' . $class . '">' . icon('logout') . '<span>Abmelden</span></button></form>';
}

/** Konten, die auf Freigabe warten; nur für System-Admins */
function pending_users_badge(array $user): string
{
    $pending = is_admin($user) ? (int)db()->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn() : 0;
    return $pending > 0 ? '<span class="nav-badge" title="warten auf Freigabe">' . $pending . '</span>' : '';
}

/** Zahl in der Navigation; app.js hält sie aktuell, null bleibt unsichtbar */
function nav_number(string $class, string $name, int $count): string
{
    return '<span class="' . $class . '" data-count="' . $name . '"' . ($count > 0 ? '' : ' hidden') . '>' . ($count > 99 && $class !== 'nav-count' ? '99+' : $count) . '</span>';
}

/** $head: 'heading' ersetzt auf der Seite den Titel, 'note' steht klein daneben */
function layout_top(string $title, string $active, array $user, array $head = []): void
{
    $flash = pull_flash();
    $project = current_project();
    $projectId = (int)($project['id'] ?? 0);
    $projects = projects_all();
    $isProjectPage = isset(PROJECT_PAGES[$active]) || $active === 'searches';
    $page = $active === 'searches' ? 'search' : $active;
    $tabs = array_filter(PROJECT_PAGES, static fn(string $view): bool => $view !== 'backlog' || $page === 'backlog' || !empty($project['scrum_enabled']), ARRAY_FILTER_USE_KEY);
    $counts = nav_counts($user);
    $navClass = static fn(string $view): string => 'nav-item' . ($active === $view ? ' active" aria-current="page' : '');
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
<title><?= h($title . ($isProjectPage ? ' · ' . $project['name'] : '')) ?> · Kanban</title>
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
<body data-view="<?= h($active) ?>"<?= in_array($active, ['home', 'notifications', 'search', 'calendar', 'archive'], true) ? ' data-live-page="soft"' : '' ?>>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="index.php"><span class="brand-mark">K</span><strong>Kanban</strong></a>
    <button type="button" class="nav-search" data-quick-search><?= icon('search') ?><span>Suchen …</span><kbd>Strg K</kbd></button>
    <nav class="nav" aria-label="Hauptnavigation">
      <a class="<?= $navClass('home') ?>" href="index.php?view=home"><?= icon('sun') ?><span>Mein Tag</span><?= nav_number('nav-count', 'today', $counts['today']) ?></a>
      <a class="<?= $navClass('notifications') ?>" href="index.php?view=notifications"><?= icon('bell') ?><span>Briefkasten</span><?= nav_number('nav-badge', 'unread', $counts['unread']) ?></a>
      <div class="nav-label"><a href="index.php?view=projects"<?= $active === 'projects' ? ' aria-current="page"' : '' ?> title="Alle Projekte ansehen und verwalten">Projekte</a><a class="nav-add" href="index.php?view=projects&amp;new=1" title="Neues Projekt" aria-label="Neues Projekt"><?= icon('plus') ?></a></div>
      <?php foreach ($projects as $item): $id = (int)$item['id']; ?>
        <a class="nav-item nav-project<?= $isProjectPage && $id === $projectId ? ' active" aria-current="page' : '' ?>" href="<?= h(project_url('board', [], $id)) ?>" title="<?= h($item['name'] . ' · ' . $item['short_code']) ?>"><span class="project-dot" style="--c:<?= h($item['color']) ?>"></span><span><?= h($item['name']) ?></span><?= nav_number('nav-count', 'project-' . $id, $counts['projects'][$id]) ?></a>
      <?php endforeach; ?>
      <?php if (folio_configured() || is_admin($user)): ?>
        <div class="nav-label">Gemeinsam</div>
      <?php endif; ?>
      <?php if (folio_configured()): ?>
        <a class="<?= $navClass('wiki') ?>" href="index.php?view=wiki"><?= icon('wiki') ?><span>Wiki</span></a>
      <?php endif; ?>
      <?php if (is_admin($user)): ?>
        <a class="<?= $navClass('users') ?>" href="index.php?view=users"><?= icon('users') ?><span>Benutzer</span><?= pending_users_badge($user) ?></a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-foot">
      <a class="me" href="index.php?view=profile" title="Profil"><?= avatar($user, 'sm') ?><span class="me-name"><?= h($user['display_name']) ?></span></a>
      <details class="menu me-menu">
        <summary class="icon-btn" title="Profil, Farben, Abmelden" aria-label="Menü"><?= icon('dots') ?></summary>
        <div class="menu-box">
          <a href="index.php?view=profile"><?= icon('user') ?>Profil</a>
          <button type="button" data-shortcut-help><?= icon('keyboard') ?>Tastenkürzel</button>
          <?= theme_row() ?>
          <?= logout_form() ?>
        </div>
      </details>
    </div>
  </aside>
  <main class="main">
    <header class="topbar<?= $isProjectPage ? ' has-tabs' : '' ?>">
      <div class="topbar-row">
        <h1><?= h($isProjectPage ? $project['name'] : $head['heading'] ?? $title) ?></h1>
        <?php if ($isProjectPage): ?>
          <form class="project-switch" method="get" action="index.php"><!-- am Handy statt der Überschrift -->
            <input type="hidden" name="view" value="<?= $page === 'backlog' ? 'board' : h($page) ?>">
            <select name="project" aria-label="Projekt wechseln" data-autosubmit>
              <?php foreach ($projects as $item): ?>
                <option value="<?= h($item['short_code']) ?>"<?= (int)$item['id'] === $projectId ? ' selected' : '' ?>><?= h($item['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <span class="topbar-note" title="Kürzel des Projekts, steht vor jeder Aufgabennummer"><?= h($project['short_code']) ?></span>
        <?php elseif (isset($head['note'])): ?>
          <span class="topbar-note" data-part="note"><?= h($head['note']) ?></span>
        <?php endif; ?>
        <span class="grow"></span>
        <div class="topbar-tools">
          <button type="button" class="icon-btn" data-quick-search aria-label="Suchen"><?= icon('search') ?></button>
          <?php if ($active === 'board'): ?>
            <button type="button" class="icon-btn" data-board-filter aria-controls="boardToolbar" aria-expanded="<?= trim((string)($_GET['q'] ?? '')) !== '' ? 'true' : 'false' ?>" aria-label="Karten filtern"><?= icon('filter') ?></button>
          <?php endif; ?>
        </div>
        <?php if ($projects): ?>
          <button type="button" class="btn primary topbar-new" data-action="new-ticket"><?= icon('plus') ?><span>Neue Aufgabe</span></button>
        <?php endif; ?>
      </div>
      <?php if ($isProjectPage): ?>
        <nav class="tabs" aria-label="<?= h($project['name']) ?>">
          <?php $more = ''; ?>
          <?php foreach ($tabs as $view => [$label, $symbol, $isMore]): ?>
            <?php if ($isMore && $view !== $page): $more .= '<a href="' . h(project_url($view)) . '">' . icon($symbol) . $label . '</a>'; else: ?>
              <a class="tab<?= $view === $page ? ' active" aria-current="page' : '' ?>" href="<?= h(project_url($view)) ?>"><?= icon($symbol) ?><span><?= $label ?></span></a>
            <?php endif; ?>
          <?php endforeach; ?>
          <details class="menu tab-more"><summary class="tab"><?= icon('dots') ?><span>Mehr</span></summary><div class="menu-box"><?= $more ?></div></details>
        </nav>
      <?php endif; ?>
    </header>
    <div class="content">
      <?php foreach ($flash as $item): ?>
        <div class="alert <?= $item['type'] === 'error' ? 'error' : 'ok' ?>"><?= h($item['text']) ?></div>
      <?php endforeach; ?>
      <?php if ($isProjectPage && !in_array($active, ['board', 'calendar'], true)): ?><h2 class="page-name"><?= h($title) ?></h2><?php endif; ?>
<?php
}

function layout_bottom(): void
{
    $user = current_user();
    $view = $_GET['view'];
    $project = current_project();
    $counts = nav_counts($user);
    $tabClass = static fn(string $name): string => 'mobile-tab' . ($view === $name ? ' active" aria-current="page' : '');
    ?>
    </div>
    <?php if ($project && in_array($view, ['home', 'board', 'search', 'searches', 'calendar', 'poker', 'relations', 'tags'], true)): ?>
      <button type="button" class="mobile-fab" data-action="new-ticket" aria-label="Neue Aufgabe" title="Neue Aufgabe"><?= icon('plus') ?></button>
    <?php endif; ?>
    <div class="mobile-sheet" id="mobileSheet">
      <?php if ($project): ?>
        <p class="sheet-label"><?= h($project['name']) ?></p>
        <?php foreach (PROJECT_PAGES as $page => [$label, $symbol]): ?>
          <?php if (in_array($page, ['board', 'calendar'], true) || ($page === 'backlog' && empty($project['scrum_enabled']))) { continue; } ?>
          <a class="sheet-item<?= $view === $page ? ' active' : '' ?>" href="<?= h(project_url($page)) ?>"><?= icon($symbol) ?><span><?= $label ?></span></a>
        <?php endforeach; ?>
      <?php endif; ?>
      <p class="sheet-label">Allgemein</p>
      <a class="sheet-item<?= $view === 'projects' ? ' active' : '' ?>" href="index.php?view=projects"><?= icon('folder') ?><span>Projekte</span></a>
      <?php if (folio_configured()): ?>
        <a class="sheet-item<?= $view === 'wiki' ? ' active' : '' ?>" href="index.php?view=wiki"><?= icon('wiki') ?><span>Wiki</span></a>
      <?php endif; ?>
      <?php if (is_admin($user)): ?>
        <a class="sheet-item<?= $view === 'users' ? ' active' : '' ?>" href="index.php?view=users"><?= icon('users') ?><span>Benutzer</span><?= pending_users_badge($user) ?></a>
      <?php endif; ?>
      <a class="sheet-item<?= $view === 'profile' ? ' active' : '' ?>" href="index.php?view=profile"><?= icon('user') ?><span>Profil</span></a>
      <?= logout_form('sheet-item') ?>
      <?= theme_row() ?>
    </div>
    <nav class="mobile-tabbar" aria-label="Hauptnavigation">
      <a class="<?= $tabClass('home') ?>" href="index.php?view=home"><?= icon('sun') ?><span>Mein Tag</span></a>
      <a class="<?= $tabClass('board') ?>" href="<?= h(project_url('board')) ?>"><?= icon('board') ?><span>Board</span></a>
      <a class="<?= $tabClass('calendar') ?>" href="<?= h(project_url('calendar')) ?>"><?= icon('calendar') ?><span>Kalender</span></a>
      <a class="<?= $tabClass('notifications') ?>" href="index.php?view=notifications"><?= icon('bell') ?><span>Briefkasten</span><?= nav_number('tab-badge', 'unread', $counts['unread']) ?></a>
      <button type="button" class="mobile-tab<?= in_array($view, ['home', 'board', 'calendar', 'notifications'], true) ? '' : ' active' ?>" id="mobileMore" aria-controls="mobileSheet" aria-expanded="false"><?= icon('dots') ?><span>Mehr</span></button>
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
      <select name="project_id" class="create-project" aria-label="Projekt" hidden></select>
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
        <summary>Weitere Angaben <span class="hint">Beschreibung, Priorität, Start, Epic, Wiederholung, Labels, Checkliste</span></summary>
        <div class="more-fields-body">
          <label class="field">Kurzbeschreibung <span class="hint">erscheint beim Zeigen auf die Karte</span>
            <input name="description" maxlength="1000" autocomplete="off" placeholder="Kurz worum es geht …">
          </label>
          <div class="field">
            <label for="createSummary">Beschreibung</label>
            <textarea id="createSummary" name="summary" rows="4" placeholder="Ausführliche Beschreibung …" data-format-field></textarea>
          </div>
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
          <div class="grid-2 create-epic-field">
            <label class="field">Epic
              <select name="epic_id"><option value="">Kein Epic</option></select>
            </label>
            <label class="field">Wiederholen
              <select name="repeat" data-repeat>
                <option value="">Nie</option>
                <?php foreach (repeat_choices() as $repeatRule => $repeatLabel): ?>
                  <option value="<?= $repeatRule ?>"><?= $repeatLabel ?></option>
                <?php endforeach; ?>
                <option value="own">Eigener Abstand …</option>
              </select>
            </label>
          </div>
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

<dialog id="jumpDialog" class="dialog jump-dialog" aria-label="Suchen">
  <div class="jump-field">
    <?= icon('search') ?>
    <input type="text" id="jumpField" maxlength="200" placeholder="Aufgabe, Projekt oder Seite" aria-label="Aufgabe, Projekt oder Seite suchen" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="go" role="combobox" aria-expanded="true" aria-controls="jumpList">
    <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
  </div>
  <div class="jump-list" id="jumpList" role="listbox" aria-label="Treffer"></div>
  <p class="jump-foot"><kbd>↑</kbd> <kbd>↓</kbd> auswählen <kbd>Enter</kbd> öffnen <kbd>Esc</kbd> schließen</p>
</dialog>

<div id="toasts" class="toasts"></div>

<script type="application/json" id="boot"><?= boot_json() ?></script>
<script src="assets/app.js?v=<?= h(APP_VERSION) ?>"></script>
</body>
</html>
<?php
}
