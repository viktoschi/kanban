<?php
/**
 * Seite einer Anfrage: was gefragt wurde, der Stand und alle Nachrichten in beide Richtungen
 * @var array $request
 * @var array $values Eingaben
 * @var string|null $error
 */
$closed = (int)$request['is_closed'] === 1;
$messages = request_messages((int)$request['ticket_id']);
?>
  <p class="request-state"><span class="muted"><?= h(request_key($request)) ?></span>
    <span class="status-pill" style="--c:<?= $closed ? '#4cc76a' : '#5b9bd5' ?>"><?= $closed ? 'Erledigt' : 'Offen' ?></span></p>
  <h1><?= h($request['title']) ?></h1>
  <p class="muted">Anfrage von <?= h($request['requester_name']) ?>, <?= h(fmt_datetime($request['created_at'])) ?></p>
  <?php if ($request['text'] !== ''): ?><div class="md"><?= request_html($request, $request['text']) ?></div><?php endif; ?>
  <?php foreach ($messages as $i => $message): ?>
    <article class="request-message <?= h($message['channel']) ?>"<?= $i === array_key_last($messages) ? ' id="neu"' : '' ?>>
      <p><strong><?= h($message['channel'] === 'out' && $message['user_id'] === null ? $request['project_name'] : author_label($message)) ?></strong>
        <time class="muted"><?= h(fmt_datetime($message['created_at'])) ?></time></p>
      <div class="md"><?= request_html($request, $message['text']) ?></div>
    </article>
  <?php endforeach; ?>
  <form method="post" action="form.php?a=<?= h($request['token']) ?>#antwort" enctype="multipart/form-data" class="stack" id="antwort">
    <?php if ($error !== null): ?><div class="alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
    <label class="field"><?= $closed ? 'Ist noch etwas offen?' : 'Nachricht schreiben' ?>
      <textarea name="text" rows="4" maxlength="5000"><?= h($values['text']) ?></textarea>
    </label>
    <?php require __DIR__ . '/_form_common.php'; ?>
    <button type="submit" class="btn primary block">Senden</button>
  </form>
  <p class="hint">Diese Seite sieht nur, wer den Link kennt. Am besten als Lesezeichen speichern.</p>
