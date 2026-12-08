<?php
/** @var string|null $error */
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Einrichtung · Kanban</title>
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
  <h1>Admin-Konto erstellen</h1>
  <p class="muted">Mit diesem Konto richtest du das Board ein. Weitere Konten beantragen sich selbst und werden von dir freigeschaltet.</p>
  <?php if (!empty($error)): ?>
    <div class="alert error"><?= h($error) ?></div>
  <?php endif; ?>
  <form method="post" action="index.php?view=setup" class="stack">
    <input type="hidden" name="form" value="setup">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <label class="field">Anzeigename
      <input name="display_name" required maxlength="80" autofocus value="<?= h($_POST['display_name'] ?? '') ?>">
    </label>
    <label class="field">Benutzername
      <input name="username" required minlength="3" maxlength="40" autocomplete="off" pattern="[A-Za-z0-9._\-]+" value="<?= h($_POST['username'] ?? '') ?>">
    </label>
    <label class="field">Passwort
      <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <label class="field">Passwort wiederholen
      <input type="password" name="password2" required minlength="8" autocomplete="new-password">
    </label>
    <button type="submit" class="btn primary block">Konto erstellen und starten</button>
  </form>
</main>
</body>
</html>
