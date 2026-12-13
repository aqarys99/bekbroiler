<?php
/** @var array $rows @var string $base @var bool $canAdd @var int $max */
$total = count($rows);
?>
<div class="page-head">
  <div><h1><?= e(t('slides.title')) ?></h1><p><?= e(t('slides.lead', ['max' => $max])) ?></p></div>
  <?php if ($canAdd): ?><a class="btn btn--md" href="<?= e($base . '/new') ?>" data-testid="slides-add"><?= e(t('slides.new')) ?></a><?php endif; ?>
</div>
<p><a class="btn btn--md btn--ghost" href="<?= e(admin_url('/home')) ?>" data-testid="slides-back"><?= e(t('home.back')) ?></a></p>
<?php if (!$canAdd): ?><p class="field__hint" data-testid="slides-limit"><?= e(t('slides.error.limit', ['max' => $max])) ?></p><?php endif; ?>
<?php if (!$rows): ?>
<p class="empty" data-testid="slides-empty"><?= e(t('slides.empty')) ?></p>
<?php else: ?>
<div class="table-card" data-testid="slides-list">
  <?php foreach ($rows as $i => $r): $id = (int)$r['id']; ?>
  <div class="video-row" data-testid="slides-row" data-id="<?= $id ?>">
    <span class="video-thumb sec-thumb" data-testid="slides-row-photo"><?php if ($r['photo'] !== null): ?><?= media_picture($r['photo'], 'thumb') ?><?php endif; ?></span>
    <div class="video-row__main">
      <b class="video-row__title" data-testid="slides-row-title"><?= e($r['title']) ?></b>
      <div class="video-row__meta"><span data-testid="slides-row-meta"><?= e((string)$r['subtitle']) ?></span></div>
    </div>
    <?php $on = (int)$r['is_published']; $k = 'slides'; include __DIR__ . '/../partials/section-toggle.php'; ?>
    <?php $confirm = t('slides.delete.confirm', ['title' => $r['title']]); include __DIR__ . '/../partials/section-actions.php'; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
