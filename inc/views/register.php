<?php
/** @var string|null $error */
/** @var bool $success */
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Konto beantragen · Kanban</title>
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

  <?php if (!empty($success)): ?>
    <h1>Konto beantragt</h1>
    <p class="muted">Dein Konto wurde angelegt. Ein Admin muss es noch freischalten; danach kannst du dich anmelden.</p>
    <a class="btn primary block" href="index.php?view=login">Zur Anmeldung</a>
  <?php else: ?>
    <h1>Konto beantragen</h1>
    <p class="muted">Nach der Freischaltung durch einen Admin kannst du dich anmelden.</p>
    <?php if (!empty($error)): ?>
      <div class="alert error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" action="index.php?view=register" class="stack">
      <input type="hidden" name="form" value="register">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <label class="field">Anzeigename <span class="hint">optional</span>
        <input name="display_name" maxlength="80" value="<?= h($_POST['display_name'] ?? '') ?>">
      </label>
      <label class="field">Benutzername
        <input name="username" required minlength="3" maxlength="40" autocomplete="username" pattern="[A-Za-z0-9._\-]+" value="<?= h($_POST['username'] ?? '') ?>">
      </label>
      <label class="field">E-Mail
        <input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>">
      </label>
      <label class="field">Passwort
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
      </label>
      <label class="field">Passwort wiederholen
        <input type="password" name="password2" required minlength="8" autocomplete="new-password">
      </label>
      <div class="hp" aria-hidden="true">
        <label>Website <input name="website" tabindex="-1" autocomplete="off"></label>
      </div>
      <button type="submit" class="btn primary block">Konto beantragen</button>
    </form>
    <p class="auth-hint">Schon ein Konto? <a href="index.php?view=login">Anmelden</a></p>
  <?php endif; ?>
</main>
</body>
</html>
