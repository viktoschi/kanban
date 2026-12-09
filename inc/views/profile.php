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
<?php
$tokenSt = db()->prepare('SELECT * FROM api_tokens WHERE user_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > ?) ORDER BY id DESC');
$tokenSt->execute([(int)$user['id'], date('Y-m-d H:i:s')]);
$apiTokens = $tokenSt->fetchAll();
$mcpUrl = notify_app_url() . '/mcp.php';
?>
<section class="card-panel api-tokens" id="apiTokens">
  <h2>API-Schlüssel für Agenten (MCP)</h2>
  <p class="muted">Ein Schlüssel lässt ein Programm oder einen KI-Agenten in deinem Namen arbeiten – mit genau deinen Projektrechten. Adresse für MCP-Clients: <code><?= h($mcpUrl) ?></code>, Schlüssel als Kopfzeile <code>X-Api-Key: kbn_…</code> (oder <code>Authorization: Bearer kbn_…</code>, falls dein Server ihn durchlässt).</p>
  <?php if ($apiTokens): ?>
    <ul class="token-list">
      <?php foreach ($apiTokens as $apiToken): ?>
        <li>
          <div>
            <strong><?= h($apiToken['name']) ?></strong>
            <span class="token-scope <?= $apiToken['scope'] === 'write' ? 'write' : '' ?>"><?= $apiToken['scope'] === 'write' ? 'lesen + schreiben' : 'nur lesen' ?></span>
            <div class="hint"><code><?= h($apiToken['prefix']) ?>…</code> · erstellt <?= h(fmt_date(substr((string)$apiToken['created_at'], 0, 10))) ?> · gültig bis <?= h(fmt_date(substr((string)$apiToken['expires_at'], 0, 10))) ?> · <?= $apiToken['last_used_at'] ? 'zuletzt benutzt ' . h(fmt_date(substr((string)$apiToken['last_used_at'], 0, 10))) . ' von ' . h((string)$apiToken['last_used_ip']) : 'noch nie benutzt' ?></div>
          </div>
          <button type="button" class="btn small danger ghost" data-token-revoke="<?= (int)$apiToken['id'] ?>">Widerrufen</button>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="muted">Noch keine Schlüssel.</p>
  <?php endif; ?>
  <form class="token-form" id="tokenForm">
    <div class="grid-2">
      <label class="field">Name <input name="name" maxlength="60" required placeholder="z. B. Claude am Laptop"></label>
      <label class="field">Rechte
        <select name="scope"><option value="read">nur lesen</option><option value="write">lesen + schreiben</option></select>
      </label>
      <label class="field">Gültig
        <select name="days"><option value="7">7 Tage</option><option value="30">30 Tage</option><option value="90" selected>90 Tage</option><option value="365">1 Jahr</option></select>
      </label>
      <label class="field">Dein Passwort <input type="password" name="password" required autocomplete="current-password"></label>
    </div>
    <button type="submit" class="btn primary">Schlüssel erstellen</button>
  </form>
  <div class="token-new" id="tokenNew" hidden>
    <p><strong>Nur jetzt sichtbar</strong> – kopiere den Schlüssel, er wird nicht gespeichert:</p>
    <code id="tokenValue"></code>
    <button type="button" class="btn small ghost" id="tokenCopy">Kopieren</button>
  </div>
</section>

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
