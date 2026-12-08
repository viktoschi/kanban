<?php
/** @var array $pendingUser */
/** @var string $setupSecret */
/** @var string|null $error */
$setupUri = totp_uri($setupSecret, (string)$pendingUser['username']);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>2FA einrichten · Kanban</title>
<script>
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
<main class="auth-card auth-card-wide">
  <div class="auth-brand">
    <span class="brand-mark lg">K</span>
    <div class="brand-text dark"><strong>Kanban</strong><small>Atelier</small></div>
  </div>
  <h1>Zwei-Faktor-Authentifizierung einrichten</h1>
  <p class="muted">Das Konto <strong>@<?= h($pendingUser['username']) ?></strong> braucht eine zweite Bestätigung. Öffne eine Authenticator-App (z. B. Aegis, Google Authenticator, 1Password, Bitwarden) und füge das Konto manuell hinzu.</p>

  <div class="twofa-setup">
    <p class="twofa-label">Geheimer Schlüssel</p>
    <code class="twofa-secret" id="twofaSecret"><?= h($setupSecret) ?></code>
    <div class="twofa-setup-actions">
      <button type="button" class="btn small ghost" id="copySecret">Secret kopieren</button>
      <a class="btn small ghost" href="<?= h($setupUri) ?>">In Authenticator-App öffnen</a>
    </div>
    <p class="hint">Einstellungen: zeitbasiert (TOTP), SHA-1, 6 Stellen, 30 Sekunden.</p>
    <details class="twofa-uri">
      <summary>Link für die App (otpauth://)</summary>
      <code><?= h($setupUri) ?></code>
    </details>
  </div>

  <script>
  (function () {
    var btn = document.getElementById('copySecret');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var text = document.getElementById('twofaSecret').innerText;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { btn.textContent = 'Kopiert'; });
      } else {
        var range = document.createRange();
        range.selectNodeContents(document.getElementById('twofaSecret'));
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
      }
    });
  })();
  </script>

  <?php if (!empty($error)): ?>
    <div class="alert error"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" action="index.php?view=2fa_setup" class="stack">
    <input type="hidden" name="form" value="2fa_setup_confirm">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <label class="field">Code aus der App
      <input name="code" required inputmode="numeric" autocomplete="one-time-code" spellcheck="false" placeholder="123456" maxlength="6" pattern="[0-9]{6}">
    </label>
    <button type="submit" class="btn primary block">2FA aktivieren</button>
  </form>
  <p class="auth-hint">Ohne Authenticator geht es nicht weiter. <a href="index.php?view=login&amp;cancel=1">Abbrechen</a></p>
</main>
</body>
</html>
