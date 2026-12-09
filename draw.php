<?php
declare(strict_types=1);

require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/helpers.php';
require __DIR__ . '/inc/auth.php';

db();
csp_send(true);
$user = require_login();

$ticketId = (int)($_GET['ticket'] ?? 0);
if ($ticketId <= 0) {
    // Rücksprung der Bibliotheksseite enthält kein ?ticket= – letztes Ticket merken.
    $ticketId = (int)($_COOKIE['kanban_ticket'] ?? 0);
}
$ticket = $ticketId > 0 ? get_ticket($ticketId) : null;
if ($ticket && !can_access_project($user, (int)$ticket['project_id'])) {
    $ticket = null;
}
if (!$ticket) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Karte nicht gefunden.');
}
$cookiePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/kanban/draw.php'))), '/') . '/';
$cookieSecure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
setcookie('kanban_ticket', (string)$ticketId, [
    'expires' => time() + 60 * 60 * 24 * 30,
    'path' => $cookiePath,
    'secure' => $cookieSecure,
    'httponly' => false,
    'samesite' => 'Lax',
]);

$sketchId = (int)($_GET['sketch'] ?? 0);
$name = 'Zeichnung';
$data = '';
if ($sketchId > 0) {
    $st = db()->prepare('SELECT * FROM sketches WHERE id = ? AND ticket_id = ?');
    $st->execute([$sketchId, $ticketId]);
    $sketch = $st->fetch();
    if (!$sketch) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Zeichnung nicht gefunden.');
    }
    $name = $sketch['name'];
    $data = $sketch['data'];
}

$cssFiles = glob(__DIR__ . '/assets/tldraw/*.css') ?: [];
$cssHref = $cssFiles ? 'assets/tldraw/' . basename($cssFiles[0]) : '';
$entryFiles = glob(__DIR__ . '/assets/tldraw/editor-*.js') ?: [];
usort($entryFiles, function (string $a, string $b): int {
    return filemtime($b) <=> filemtime($a);
});
$jsEntry = $entryFiles ? 'assets/tldraw/' . basename($entryFiles[0]) : '';
if ($jsEntry === '' && is_file(__DIR__ . '/assets/tldraw/editor.js')) {
    $jsEntry = 'assets/tldraw/editor.js';
}
$jsExists = $jsEntry !== '';

$diagFile = DATA_DIR . '/diag.log';
if (!is_file($diagFile) || filesize($diagFile) < 524288) {
    @file_put_contents($diagFile, json_encode([
        'time' => date('c'),
        'user' => $user['username'],
        'event' => 'draw-load',
        'detail' => 'ticket=' . $ticketId . ' sketch=' . $sketchId,
        'ua' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'ref' => (string)($_SERVER['HTTP_REFERER'] ?? ''),
    ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

$bootData = [
    'ticket' => $ticketId,
    'ticketTitle' => $ticket['title'],
    'sketch' => $sketchId > 0 ? $sketchId : null,
    'name' => $name,
    'data' => $data,
    'csrf' => csrf_token(),
    'user' => $user['display_name'],
];
?>
<!doctype html>
<html lang="de" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Zeichnung · <?= h($ticket['title']) ?> · Kanban</title>
<script nonce="<?= h(csp_nonce()) ?>">
(function () {
  try {
    var theme = localStorage.getItem('kanban-theme');
    document.documentElement.setAttribute('data-theme', theme === 'light' ? 'light' : 'dark');
  } catch (e) { /* ignore */ }
})();
</script>
<?php if ($cssHref !== ''): ?>
<link rel="stylesheet" href="<?= h($cssHref) ?>?v=<?= h(APP_VERSION) ?>">
<?php endif; ?>
<style>
  html, body { height: 100%; margin: 0; }
  body {
    background: #101216; color: #e7e9ef;
    font-family: "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif;
    font-size: 14px;
  }
  #drawRoot { height: 100%; }
  .draw-shell { display: flex; flex-direction: column; height: 100%; }
  .draw-bar {
    height: 54px; flex: none; display: flex; align-items: center; gap: 10px;
    padding: 0 14px; background: #171a1f; border-bottom: 1px solid #2c313a;
  }
  .draw-title { display: flex; align-items: center; gap: 9px; font-weight: 600; min-width: 0; }
  .draw-ticket { color: #9aa1ad; font-weight: 500; font-size: 12.5px; white-space: nowrap; }
  .draw-title input {
    width: 220px; max-width: 34vw;
    background: #121419; border: 1px solid #2c313a; border-radius: 7px;
    color: #e7e9ef; padding: 6px 9px; font: inherit; font-weight: 500;
  }
  .draw-title input:focus { outline: none; border-color: #7b83eb; }
  .draw-status { margin-left: auto; color: #9aa1ad; font-size: 12.5px; }
  .draw-btn {
    border: 1px solid #2c313a; background: #1f232a; color: #e7e9ef;
    border-radius: 7px; padding: 6px 11px; font: inherit; font-weight: 600; cursor: pointer;
  }
  .draw-btn:hover { background: #262b33; }
  .draw-btn.primary { background: #5b5fc7; border-color: #5b5fc7; color: #fff; }
  .draw-btn.primary:hover { background: #6a6fd6; }
  .draw-btn.danger { color: #ef6b70; border-color: #5a2a2d; background: transparent; }
  .draw-btn.danger:hover { background: rgba(239, 107, 112, .08); }
  .draw-canvas { flex: 1; position: relative; min-height: 0; }
  .draw-canvas .excalidraw { position: absolute; inset: 0; }
  .draw-missing { padding: 40px; color: #9aa1ad; }
</style>
</head>
<body>
<div id="drawRoot"></div>
<script nonce="<?= h(csp_nonce()) ?>">
(function () {
  try { window.name = 'kanban_draw'; } catch (e) { /* ignore */ }
  var csrf = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  function log(event, detail) {
    try {
      fetch('api.php?action=diag.log', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ event: event, detail: String(detail == null ? '' : detail).slice(0, 800) })
      });
    } catch (e) { /* ignore */ }
  }
  window.__kanbanDrawLog = log;
  window.addEventListener('error', function (e) {
    log('draw-error', (e.message || '') + ' @ ' + (e.filename || '') + ':' + (e.lineno || 0));
  });
  window.addEventListener('unhandledrejection', function (e) {
    var reason = e.reason;
    log('draw-rejection', reason && (reason.stack || reason.message) ? (reason.stack || reason.message) : reason);
  });
  window.setTimeout(function () {
    var mounted = !!document.querySelector('.excalidraw');
    log('draw-check', mounted ? 'mounted' : 'no-excalidraw');
  }, 6000);
})();
</script>
<script nonce="<?= h(csp_nonce()) ?>">window.EXCALIDRAW_ASSET_PATH = <?= json_encode(app_base_path() . '/assets/tldraw/', JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;</script>
<script nonce="<?= h(csp_nonce()) ?>">window.KANBAN_DRAW = <?= json_encode($bootData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php if ($jsExists): ?>
<script type="module" src="<?= h($jsEntry) ?>?v=<?= h(APP_VERSION) ?>"></script>
<?php else: ?>
<p class="draw-missing">Das Zeichenmodul wurde noch nicht gebaut. Bitte <code>npm run build</code> in <code>frontend/</code> ausführen.</p>
<?php endif; ?>
</body>
</html>
