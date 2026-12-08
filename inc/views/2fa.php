<?php
/** @var array $pendingUser */
/** @var string|null $error */
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bestätigung · Kanban</title>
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
</head>
<body class="auth-body">
<main class="auth-card">
  <div class="auth-brand">
    <span class="brand-mark lg">K</span>
    <div class="brand-text dark"><strong>Kanban</strong><small>Teamboard</small></div>
  </div>
  <h1>Zwei-Faktor-Code</h1>
  <p class="muted">Gib den 6-stelligen Code aus deiner Authenticator-App ein. Ein Wiederherstellungscode funktioniert ebenfalls.</p>
  <?php if (!empty($error)): ?>
    <div class="alert error"><?= h($error) ?></div>
  <?php endif; ?>
  <form method="post" action="index.php?view=2fa" class="stack">
    <input type="hidden" name="form" value="2fa_verify">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <label class="field">Code
      <input name="code" required autofocus inputmode="text" autocomplete="one-time-code" spellcheck="false" placeholder="123456 oder ABCD-EFGH" maxlength="20">
    </label>
    <button type="submit" class="btn primary block">Bestätigen</button>
  </form>
  <p class="auth-hint">Angemeldet als @<?= h($pendingUser['username']) ?> · <a href="index.php?view=login&amp;cancel=1">Abbrechen</a></p>
</main>
</body>
</html>
