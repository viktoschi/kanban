<?php
/** @var array|null $form */
/** @var array $values */
/** @var string|null $error */
/** @var string|null $sent Nummer der angelegten Aufgabe */
$opened = min(time(), (int)($_POST['t'] ?? time()));
$nonce = $_POST['n'] ?? '';
if (!preg_match('/^[a-f0-9]{16}$/D', $nonce)) {
    $nonce = bin2hex(random_bytes(8));
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($form['title'] ?? 'Formular') ?></title>
<script nonce="<?= h(csp_nonce()) ?>">
document.documentElement.setAttribute('data-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
<link rel="stylesheet" href="assets/style.css?v=<?= h(APP_VERSION) ?>">
</head>
<body class="auth-body">
<main class="auth-card form-card">
<?php if (!$form): ?>
  <h1>Dieses Formular gibt es nicht mehr</h1>
  <p class="muted">Bitte nach einem neuen Link fragen.</p>
<?php elseif ($sent !== null): ?>
  <h1>Danke!</h1>
  <p>Die Anfrage ist angekommen und hat die Nummer <strong><?= h($sent) ?></strong>. Bitte bei Rückfragen angeben.</p>
  <a class="btn block" href="form.php?f=<?= h($form['token']) ?>">Weitere Anfrage senden</a>
<?php else: ?>
  <h1><?= h($form['title']) ?></h1>
  <?php if ($form['intro'] !== ''): ?><div class="md"><?= markdown_render($form['intro']) ?></div><?php endif; ?>
  <?php if ($error !== null): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="form.php?f=<?= h($form['token']) ?>" class="stack">
    <input type="hidden" name="n" value="<?= h($nonce) ?>">
    <input type="hidden" name="t" value="<?= $opened ?>">
    <label class="field">Worum geht es?
      <input name="title" required maxlength="150" value="<?= h($values['title']) ?>">
    </label>
    <label class="field"><span>Beschreibung <span class="hint">freiwillig</span></span>
      <textarea name="text" rows="6" maxlength="5000"><?= h($values['text']) ?></textarea>
    </label>
    <label class="field">Name
      <input name="name" required maxlength="80" autocomplete="name" value="<?= h($values['name']) ?>">
    </label>
    <label class="field"><span>E-Mail <span class="hint"><?= (int)$form['need_email'] === 1 ? 'für Rückfragen' : 'freiwillig, für Rückfragen' ?></span></span>
      <input type="email" name="email" maxlength="190" autocomplete="email" value="<?= h($values['email']) ?>"<?= (int)$form['need_email'] === 1 ? ' required' : '' ?>>
    </label>
    <div class="hp" aria-hidden="true">
      <label>Website <input name="website" tabindex="-1" autocomplete="off"></label>
    </div>
    <button type="submit" class="btn primary block">Absenden</button>
  </form>
<?php endif; ?>
</main>
</body>
</html>
