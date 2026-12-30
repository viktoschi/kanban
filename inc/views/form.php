<?php
/**
 * Seiten ohne Konto: Formular eines Projekts, Dank danach und die Seite einer Anfrage
 * @var array|null $form
 * @var array|null $request
 * @var array $values Eingaben
 * @var string|null $error
 * @var array|null $receipt gerade abgeschickte Anfrage
 */
$title = $request ? request_key($request) . ': ' . $request['title'] : ($form['title'] ?? 'Anfrage');
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<script nonce="<?= h(csp_nonce()) ?>">
document.documentElement.setAttribute('data-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
<link rel="stylesheet" href="assets/style.css?v=<?= h(APP_VERSION) ?>">
</head>
<body class="auth-body">
<main class="auth-card form-card">
<?php if ($request): require __DIR__ . '/_request.php'; ?>
<?php elseif (!$form): ?>
  <h1><?= isset($_GET['a']) ? 'Diese Anfrage gibt es nicht mehr' : 'Dieses Formular gibt es nicht mehr' ?></h1>
  <p class="muted">Vielleicht fehlt am Ende des Links ein Stück. Sonst bitte nach einem neuen Link fragen.</p>
<?php elseif ($receipt): ?>
  <h1>Danke!</h1>
  <p>Die Anfrage ist angekommen und hat die Nummer <strong><?= h(request_key($receipt)) ?></strong>.</p>
  <p><?= notify_email_valid($receipt['requester_email'])
      ? 'Antworten kommen per E-Mail. Sie stehen auch auf der Seite der Anfrage, zusammen mit dem Stand.'
      : 'Antworten und der Stand stehen auf der Seite der Anfrage. Am besten gleich als Lesezeichen speichern.' ?></p>
  <div class="stack">
    <a class="btn primary block" href="form.php?a=<?= h($receipt['token']) ?>">Zur Anfrage</a>
    <a class="btn block" href="form.php?f=<?= h($form['token']) ?>">Weitere Anfrage senden</a>
  </div>
<?php else: ?>
  <h1><?= h($form['title']) ?></h1>
  <?php if ($form['intro'] !== ''): ?><div class="md"><?= markdown_render($form['intro']) ?></div><?php endif; ?>
  <?php if ($error !== null): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" action="form.php?f=<?= h($form['token']) ?>" enctype="multipart/form-data" class="stack">
    <label class="field">Worum geht es?
      <input name="title" required maxlength="150" value="<?= h($values['title']) ?>">
    </label>
    <label class="field"><span>Beschreibung <span class="hint">freiwillig</span></span>
      <textarea name="text" rows="6" maxlength="5000"><?= h($values['text']) ?></textarea>
    </label>
    <?php require __DIR__ . '/_form_common.php'; ?>
    <label class="field">Name
      <input name="name" required maxlength="80" autocomplete="name" value="<?= h($values['name']) ?>">
    </label>
    <label class="field"><span>E-Mail <span class="hint"><?= (int)$form['need_email'] === 1 ? 'für Antworten' : 'freiwillig, für Antworten' ?></span></span>
      <input type="email" name="email" maxlength="190" autocomplete="email" value="<?= h($values['email']) ?>"<?= (int)$form['need_email'] === 1 ? ' required' : '' ?>>
    </label>
    <button type="submit" class="btn primary block">Absenden</button>
  </form>
<?php endif; ?>
</main>
</body>
</html>
