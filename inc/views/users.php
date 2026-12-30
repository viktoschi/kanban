<?php
/** @var array $users */
/** @var array $user */
/** @var int $activeAdmins */
$pendingUsers = 0;
foreach ($users as $u) {
    if ((int)$u['is_active'] !== 1) {
        $pendingUsers++;
    }
}
?>
<?php if ($pendingUsers > 0): ?>
  <div class="alert ok"><?= $pendingUsers ?> <?= $pendingUsers === 1 ? 'Konto wartet' : 'Konten warten' ?> auf Freischaltung.</div>
<?php endif; ?>
<div class="page-toolbar">
  <p class="muted">Konten für das Board. Admins legen hier Konten an, alle anderen arbeiten mit Aufgaben.</p>
  <button type="button" class="btn primary" data-action="new-user"><?= icon('plus') ?><span>Konto erstellen</span></button>
</div>

<div class="card-panel">
  <table class="table users-table">
    <thead>
      <tr>
        <th>Nutzer</th>
        <th>Rolle</th>
        <th>Status</th>
        <th>2FA</th>
        <th>Angelegt</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <?php
        $isSelf = (int)$u['id'] === (int)$user['id'];
        $canDelete = !$isSelf && !((int)$u['is_admin'] === 1 && (int)$u['is_active'] === 1 && $activeAdmins <= 1);
        ?>
        <tr>
          <td>
            <div class="user-cell">
              <?= avatar($u) ?>
              <div>
                <strong><?= h($u['display_name']) ?><?= $isSelf ? ' <span class="muted">(du)</span>' : '' ?></strong>
                <span class="muted">@<?= h($u['username']) ?><?= !empty($u['email']) ? ' · ' . h($u['email']) : '' ?></span>
              </div>
            </div>
          </td>
          <td><?= (int)$u['is_admin'] === 1 ? '<span class="badge">Admin</span>' : 'Mitglied' ?></td>
          <td><?= (int)$u['is_active'] === 1 ? '<span class="badge ok">Aktiv</span>' : '<span class="badge pending">Wartet</span>' ?></td>
          <td><?= (int)($u['totp_enabled'] ?? 0) === 1 ? '<span class="badge ok">Aktiv</span>' : '<span class="badge pending">Aus</span>' ?></td>
          <td class="muted"><?= h(fmt_date($u['created_at'])) ?></td>
          <td>
            <div class="row-actions">
              <?php if ((int)$u['is_active'] !== 1): ?>
                <button type="button" class="btn small primary" data-action="activate-user" data-id="<?= (int)$u['id'] ?>">Freischalten</button>
              <?php endif; ?>
              <button type="button" class="btn small ghost" data-action="edit-user" data-id="<?= (int)$u['id'] ?>">Bearbeiten</button>
              <?php if ((int)($u['totp_enabled'] ?? 0) === 1): ?>
                <form method="post" action="index.php?view=users" class="inline-form" data-confirm="<?= h($u['display_name']) ?> muss die Zwei-Faktor-Anmeldung dann beim nächsten Anmelden neu einrichten.">
                  <input type="hidden" name="form" value="2fa_reset_user">
                  <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                  <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
                  <button type="submit" class="btn small ghost">2FA zurücksetzen</button>
                </form>
              <?php endif; ?>
              <?php if ($canDelete): ?>
                <button type="button" class="btn small ghost danger-text" data-action="delete-user" data-id="<?= (int)$u['id'] ?>" data-name="<?= h($u['display_name']) ?>">Löschen</button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<dialog id="userDialog" class="dialog">
  <form id="userForm" class="dialog-form">
    <header class="dlg-head">
      <h2 id="userDialogTitle">Neues Konto</h2>
      <button type="button" class="icon-btn" data-close title="Schließen"><?= icon('x') ?></button>
    </header>
    <div class="dialog-body">
      <input type="hidden" name="id" value="">
      <div class="grid-2">
        <label class="field">Anzeigename
          <input name="display_name" required maxlength="80" autocomplete="off">
        </label>
        <label class="field">Benutzername
          <input name="username" required minlength="3" maxlength="40" autocomplete="off" pattern="[A-Za-z0-9._\-]+">
        </label>
      </div>
      <label class="field">Passwort <span class="hint" id="pwHint">mindestens 8 Zeichen</span>
        <input type="password" name="password" autocomplete="new-password">
      </label>
      <label class="field">E-Mail <span class="hint">für Benachrichtigungen</span>
        <input type="email" name="email" maxlength="190" autocomplete="off" placeholder="name@beispiel.de">
      </label>
      <label class="field">Farbe
        <span class="swatches" id="userSwatches"></span>
        <input type="color" name="color" class="color-input" value="#6264a7">
      </label>
      <div class="grid-2">
        <label class="field">Rolle
          <select name="role">
            <option value="member">Mitglied</option>
            <option value="admin">Admin</option>
          </select>
        </label>
        <label class="check"><input type="checkbox" name="is_active" checked> <span>Aktiv</span></label>
      </div>
      <label class="check"><input type="checkbox" name="notify_email" checked> <span>E-Mail-Benachrichtigungen</span></label>
    </div>
    <footer class="dlg-foot">
      <button type="button" class="btn ghost" data-close>Abbrechen</button>
      <button type="submit" class="btn primary">Speichern</button>
    </footer>
  </form>
</dialog>
