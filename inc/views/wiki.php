<?php
/** @var array $user */
$wikiQuery = trim((string)($_GET['q'] ?? ''));
$wikiResult = null;
$wikiSpace = folio_project_space(current_project());
if ($wikiQuery !== '') {
    $wikiResult = folio_search(mb_substr($wikiQuery, 0, 200), $wikiSpace, 20);
}
?>
<div class="page-toolbar">
  <p class="muted">Das Wiki liegt in Folio. Hier durchsuchst du den Bereich des aktuellen Projekts; im Aufgabenfenster (Reiter „Wiki“) verknüpfst du Seiten mit Aufgaben.</p>
</div>

<section class="card-panel wiki-panel">
  <h2>Wiki-Suche</h2>
  <?php if (!folio_configured()): ?>
    <p class="muted">Folio ist noch nicht verbunden. Trage in <code>inc/local.php</code> <code>folio_url</code> und <code>folio_token</code> ein (Token: Folio → Benutzermenü → API tokens, Präfix <code>folio_pat_</code>), optional <code>folio_space</code>.</p>
  <?php elseif ($wikiSpace === ''): ?>
    <p class="muted">Für dieses Projekt ist noch kein Folio-Bereich eingetragen. Das macht der System-Admin unter <a href="<?= h(project_url('settings')) ?>">Einstellungen → Projekt</a>.</p>
  <?php else: ?>
    <form method="get" action="index.php" class="wiki-page-search">
      <input type="hidden" name="view" value="wiki">
      <input type="search" name="q" maxlength="200" value="<?= h($wikiQuery) ?>" placeholder="Suchbegriff, Ticket-Schlüssel (z. B. ALLG-12), tag:…">
      <button type="submit" class="btn primary">Suchen</button>
      <a class="btn ghost" href="<?= h(FOLIO_URL) ?>" target="_blank" rel="noopener">Folio öffnen</a>
    </form>
    <?php if ($wikiQuery !== ''): ?>
      <?php if (empty($wikiResult['ok'])): ?>
        <p class="muted"><?= h((string)($wikiResult['error'] ?? 'Suche fehlgeschlagen.')) ?></p>
      <?php elseif (!$wikiResult['hits']): ?>
        <p class="muted">Keine Treffer für „<?= h($wikiQuery) ?>“.</p>
      <?php else: ?>
        <ul class="wiki-page-hits">
          <?php foreach ($wikiResult['hits'] as $hit): ?>
            <li>
              <a href="<?= h($hit['url']) ?>" target="_blank" rel="noopener"><?= h($hit['title'] !== '' ? $hit['title'] : $hit['path']) ?></a>
              <span class="wiki-hit-path"><?= h($hit['space']) ?><?= $hit['path'] !== '' ? ' / ' . h($hit['path']) : '' ?></span>
              <?php if ($hit['snippet'] !== ''): ?><p class="wiki-hit-snippet"><?= h($hit['snippet']) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</section>
