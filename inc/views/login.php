<?php
/** @var string|null $error */
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Anmelden · Kanban</title>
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
  <h1>Willkommen zurück</h1>
  <p class="muted">Melde dich mit deinem Konto an.</p>
  <?php if (!empty($_SESSION['session_expired'])): ?>
    <?php unset($_SESSION['session_expired']); ?>
    <div class="alert ok">Du warst über 4 Stunden nicht aktiv und wurdest abgemeldet.</div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert error"><?= h($error) ?></div>
  <?php endif; ?>
  <?php if (isset($_GET['2fa'])): ?>
    <div class="alert ok">Bitte melde dich erneut an. Beim Login wird die Zwei-Faktor-Authentifizierung eingerichtet.</div>
  <?php endif; ?>
  <form method="post" action="index.php?view=login" class="stack">
    <input type="hidden" name="form" value="login">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="next" value="<?= h(login_next()) ?>">
    <label class="field">Benutzername
      <input name="username" required autofocus autocomplete="username" value="<?= h($_POST['username'] ?? '') ?>">
    </label>
    <label class="field">Passwort
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn primary block">Anmelden</button>
  </form>
  <p class="auth-hint">Noch kein Konto? <a href="index.php?view=register">Konto beantragen</a></p>
</main>
</body>
</html>
