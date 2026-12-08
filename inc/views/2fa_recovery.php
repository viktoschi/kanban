<?php
/** @var array $user */
$codes = $_SESSION['new_recovery_codes'] ?? [];
?>
<section class="card-panel twofa-recovery">
  <h2>Wiederherstellungscodes</h2>
  <?php if (!is_array($codes) || !$codes): ?>
    <p class="muted">Es sind keine neuen Codes vorhanden. Du kannst sie in deinem Profil neu erzeugen.</p>
    <p><a class="btn ghost" href="index.php?view=profile">Zum Profil</a></p>
  <?php else: ?>
    <p class="muted">Diese Codes gelten jeweils <strong>einmal</strong>. Bewahre sie getrennt vom Telefon auf – zum Beispiel ausgedruckt oder in einem Passwortmanager. Jeder Code ersetzt eine Authenticator-App, wenn du kein Gerät mehr hast.</p>
    <div class="twofa-codes">
      <?php foreach ($codes as $code): ?>
        <code><?= h($code) ?></code>
      <?php endforeach; ?>
    </div>
    <p class="hint">Du siehst diese Codes nur jetzt. Danach sind sie nicht mehr abrufbar.</p>
    <form method="post" action="index.php?view=2fa_recovery" class="twofa-recovery-actions">
      <input type="hidden" name="form" value="2fa_recovery_done">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <button type="submit" class="btn primary">Ich habe die Codes gespeichert</button>
    </form>
  <?php endif; ?>
</section>
