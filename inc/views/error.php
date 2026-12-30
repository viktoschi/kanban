<?php
/** @var string $errorText */
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fehler · Kanban</title>
<script nonce="<?= h(csp_nonce()) ?>">
document.documentElement.setAttribute('data-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
<link rel="stylesheet" href="assets/style.css?v=<?= h(APP_VERSION) ?>">
</head>
<body class="auth-body">
<main class="auth-card">
  <h1>Da ist etwas schiefgegangen</h1>
  <p class="muted"><?= h($errorText) ?></p>
  <a class="btn primary block" href="">Neu laden</a>
</main>
</body>
</html>
