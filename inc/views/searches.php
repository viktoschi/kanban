<?php
$savedSearches = saved_searches_all();
?>
<div class="page-toolbar">
  <p class="muted">Gespeicherte Suchen sind für alle Benutzer sichtbar und können von allen gelöscht werden.</p>
  <a class="btn ghost" href="<?= h(project_url('search')) ?>"><?= icon('search') ?> Neue Suche</a>
</div>

<?php if (!$savedSearches): ?>
  <div class="card-panel">
    <p class="muted">Noch keine gespeicherten Suchen. Führe eine Suche aus und speichere sie dort.</p>
  </div>
<?php else: ?>
  <div class="saved-search-list">
    <?php foreach ($savedSearches as $saved): ?>
      <div class="saved-search-row">
        <div class="saved-search-main">
          <strong class="saved-search-name"><?= h($saved['name']) ?></strong>
          <code class="saved-search-jql"><?= h($saved['jql']) ?></code>
          <span class="saved-search-meta">
            <?php if (!empty($saved['creator_name'])): ?>
              <?= avatar(['display_name' => $saved['creator_name'], 'color' => $saved['creator_color']], 'sm') ?>
              Erstellt von <strong><?= h($saved['creator_name']) ?></strong>
            <?php else: ?>
              Erstellt von <strong>Unbekannt</strong>
            <?php endif; ?>
            am <?= h(fmt_datetime($saved['created_at'])) ?>
          </span>
        </div>
        <div class="saved-search-actions">
          <a class="btn small" href="<?= h(project_url('search', ['saved' => (int)$saved['id']])) ?>"><?= icon('search') ?> Öffnen</a>
          <button type="button" class="btn small danger ghost" data-saved-delete data-id="<?= (int)$saved['id'] ?>" data-name="<?= h($saved['name']) ?>"><?= icon('trash') ?> Löschen</button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
