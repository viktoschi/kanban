<?php
/** @var array $tags */
/** @var int $unlabeledCount */
$maxCount = 1;
foreach ($tags as $tag) {
    $maxCount = max($maxCount, (int)$tag['usage_count']);
}
$minSize = 13.0;
$maxSize = 34.0;
?>
<div class="page-toolbar">
  <p class="muted">Klick auf ein Tag zeigt alle Aufgaben mit diesem Label auf dem Board.</p>
</div>

<div class="tags-layout">
  <section class="card-panel tag-cloud-panel">
    <h2>Tag-Cloud</h2>
    <?php if (!$tags): ?>
      <p class="muted">Noch keine Labels. Lege rechts das erste an.</p>
    <?php else: ?>
      <div class="tag-cloud">
        <?php foreach ($tags as $tag): ?>
          <?php
          $count = (int)$tag['usage_count'];
          $size = $count > 0 ? $minSize + ($maxSize - $minSize) * ($count / $maxCount) : $minSize;
          ?>
          <a class="tag-cloud-item<?= $count === 0 ? ' empty' : '' ?>"
             href="index.php?view=board&amp;label=<?= (int)$tag['id'] ?>"
             style="--c:<?= h($tag['color']) ?>;font-size:<?= h((string)round($size, 1)) ?>px"
             title="<?= $count ?> <?= $count === 1 ? 'Aufgabe' : 'Aufgaben' ?> mit „<?= h($tag['name']) ?>“">
            <?= h($tag['name']) ?><span class="tag-count"><?= $count ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <p class="muted tag-cloud-note"><?= (int)$unlabeledCount ?> <?= (int)$unlabeledCount === 1 ? 'Aufgabe' : 'Aufgaben' ?> ohne Label.</p>
  </section>

  <section class="card-panel">
    <h2>Labels verwalten</h2>
    <form id="labelCreateForm" class="label-create">
      <label class="field">Name
        <input name="name" maxlength="40" required autocomplete="off" placeholder="z. B. Dringend">
      </label>
      <label class="field">Farbe
        <span class="swatches" id="labelSwatches"></span>
        <input type="color" name="color" class="color-input" value="#6264a7">
      </label>
      <button type="submit" class="btn primary">Label anlegen</button>
    </form>

    <?php if ($tags): ?>
      <ul class="label-manage">
        <?php foreach ($tags as $tag): ?>
          <li data-label-row="<?= (int)$tag['id'] ?>">
            <span class="label-dot" style="--c:<?= h($tag['color']) ?>"></span>
            <span class="label-manage-name"><?= h($tag['name']) ?></span>
            <span class="label-manage-count"><?= (int)$tag['usage_count'] ?>×</span>
            <?php if (is_project_admin($user, current_project_id())): ?>
              <button type="button" class="btn small ghost" data-label-rename="<?= (int)$tag['id'] ?>" data-name="<?= h($tag['name']) ?>" data-color="<?= h($tag['color']) ?>" title="Label umbenennen oder Farbe ändern">Bearbeiten</button>
              <button type="button" class="icon-btn" data-label-delete="<?= (int)$tag['id'] ?>" title="Label löschen"><?= icon('trash') ?></button>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <p class="hint">Labels werden in der Aufgabe unter „Labels“ zugeordnet. Löschen entfernt das Label von allen Aufgaben, die es tragen.</p>
  </section>
</div>
