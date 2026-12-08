<?php
/** @var array $user */
?>
<div class="two-col">
  <section class="card-panel">
    <h2>Profil</h2>
    <form method="post" action="index.php?view=profile" class="stack">
      <input type="hidden" name="form" value="profile">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <div class="profile-head">
        <?= avatar($user, 'lg') ?>
        <div>
          <strong><?= h($user['display_name']) ?></strong>
          <span class="muted">@<?= h($user['username']) ?> · <?= (int)$user['is_admin'] === 1 ? 'Admin' : 'Mitglied' ?></span>
        </div>
      </div>
      <label class="field">Anzeigename
        <input name="display_name" required maxlength="80" value="<?= h($user['display_name']) ?>">
      </label>
      <label class="field">E-Mail
        <input type="email" name="email" maxlength="190" value="<?= h($user['email'] ?? '') ?>" placeholder="name@beispiel.de" autocomplete="email">
      </label>
      <label class="check"><input type="checkbox" name="notify_email" <?= (int)($user['notify_email'] ?? 1) === 1 ? 'checked' : '' ?>> <span>E-Mail-Benachrichtigungen</span></label>
      <p class="hint">Bei Erwähnungen mit @benutzername und bei beobachteten Aufgaben.</p>
      <div class="field">Farbe
        <div class="swatch-row">
          <?php foreach (palette() as $color): ?>
            <label class="swatch-radio" title="<?= h($color) ?>">
              <input type="radio" name="color" value="<?= h($color) ?>" <?= strtolower($user['color']) === strtolower($color) ? 'checked' : '' ?>>
              <span style="--c:<?= h($color) ?>"></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="profile-actions"><button type="submit" class="btn primary">Profil speichern</button>
        <button type="button" class="btn ghost" id="sendTestMail">Testmail senden</button></div>
    </form>
  </section>

  <section class="card-panel push-panel" id="pushPanel">
    <h2>Push-Benachrichtigungen</h2>
    <p class="muted" id="pushStatus">Wird geprüft …</p>
    <div class="profile-actions">
      <button type="button" class="btn primary" id="pushEnable" hidden>Auf diesem Gerät einschalten</button>
      <button type="button" class="btn ghost" id="pushDisable" hidden>Auf diesem Gerät ausschalten</button>
      <button type="button" class="btn ghost" id="pushTest" hidden>Test senden</button>
    </div>
    <p class="hint">Gilt pro Gerät und Browser. Am iPhone erst das Kanban über „Teilen → Zum Home-Bildschirm“ installieren und dann in der App einschalten.</p>
  </section>

  <section class="card-panel">
    <h2>Passwort ändern</h2>
    <form method="post" action="index.php?view=profile" class="stack">
      <input type="hidden" name="form" value="password">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <label class="field">Aktuelles Passwort
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <label class="field">Neues Passwort
        <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
      </label>
      <label class="field">Neues Passwort wiederholen
        <input type="password" name="new_password2" required minlength="8" autocomplete="new-password">
      </label>
      <div><button type="submit" class="btn primary">Passwort ändern</button></div>
    </form>
  </section>
</div>

<?php
$recoveryHashes = json_decode((string)($user['totp_recovery'] ?? ''), true);
$recoveryCount = is_array($recoveryHashes) ? count($recoveryHashes) : 0;
?>
<section class="card-panel twofa-profile">
  <h2>Zwei-Faktor-Authentifizierung</h2>
  <?php if ((int)($user['totp_enabled'] ?? 0) === 1): ?>
    <p><strong>2FA ist aktiv.</strong> Beim Login brauchst du zusätzlich den Code aus deiner Authenticator-App.</p>
    <p class="muted">Wiederherstellungscodes übrig: <strong><?= $recoveryCount ?></strong></p>
    <form method="post" action="index.php?view=profile" class="twofa-regen">
      <input type="hidden" name="form" value="2fa_recovery">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <label class="field">Aktuelles Passwort
        <input type="password" name="current_password" required autocomplete="current-password">
      </label>
      <button type="submit" class="btn ghost">Neue Wiederherstellungscodes erzeugen</button>
    </form>
    <p class="hint">Zum Deaktivieren oder für ein neues Telefon muss ein Admin die 2FA zurücksetzen.</p>
  <?php else: ?>
    <p class="muted">2FA ist noch nicht aktiv. Beim nächsten Login wirst du sie einrichten.</p>
  <?php endif; ?>
</section>
