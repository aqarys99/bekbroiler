<?php
/** @var array $albums @var string $orderUrl */
?>
<div class="page-head">
  <div>
    <h1><?= e(t('gallery.title')) ?></h1>
    <p><?= e(t('gallery.subtitle')) ?></p>
  </div>
  <a class="btn btn--md" href="<?= e(admin_url('/gallery/new')) ?>" data-testid="gallery-new"><?= e(t('gallery.new')) ?></a>
</div>

<?php if (!$albums): ?>
<p class="empty" data-testid="gallery-empty"><?= e(t('gallery.empty')) ?></p>
<?php else: ?>
<?php if (count($albums) > 1): ?><p class="muted" data-testid="gallery-order-hint"><?= e(t('gallery.albums.order_hint')) ?></p><?php endif; ?>
<ul class="album-grid album-grid--sortable" data-testid="gallery-grid" data-order-url="<?= e($orderUrl) ?>" data-csrf="<?= e(csrf_token()) ?>" data-failed="<?= e(t('gallery.reorder_failed')) ?>">
  <?php foreach ($albums as $a): ?>
  <li draggable="true" data-album-id="<?= (int)$a['id'] ?>" data-testid="gallery-album-item">
    <a class="album-card" href="<?= e(admin_url('/gallery/' . (int)$a['id'])) ?>" data-testid="gallery-album" data-album-id="<?= (int)$a['id'] ?>">
      <span class="album-card__cover"><?php if ($a['cover']): ?><?= media_picture($a['cover'], 'thumb', ['sizes' => '260px', 'alt' => '']) ?><?php else: ?><span class="album-card__none"><?= e(t('gallery.no_cover')) ?></span><?php endif; ?></span>
      <b><?= e($a['title']) ?></b>
      <span class="album-card__meta" data-testid="gallery-album-meta"><?= e(t('gallery.photos_count', ['n' => (int)$a['photo_count']])) ?><?php if ($a['event_date']): ?> · <?= e(date('d.m.Y', (int)strtotime((string)$a['event_date']))) ?><?php endif; ?></span>
      <?php if (!(int)$a['is_published']): ?><span class="badge badge--editor album-card__hidden" data-testid="gallery-album-hidden"><?= e(t('gallery.hidden_badge')) ?></span><?php endif; ?>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<script src="<?= e(asset('admin/gallery-albums.js')) ?>" defer></script>
