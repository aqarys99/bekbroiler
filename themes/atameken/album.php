<?php
/** @var array $album @var string $heading @var string $text */
use App\Site\Theme;

require_once Theme::find('_helpers');
?>
<div class="at-phead">
  <div class="at-wrap">
    <a class="at-back" href="<?= e(surl('/fotogalereya')) ?>"><?= atm_icon('back', 18) ?><?= e(tt('gallery.back')) ?></a>
    <h1 data-testid="album-title"><?= e($heading) ?></h1>
    <?php if ($text !== ''): ?><p><?= e($text) ?></p><?php endif; ?>
  </div>
</div>
<div class="at-wrap at-pbody">
  <?php if (!$album['photos']): ?><p class="at-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <div class="at-photos at-photos--album" data-testid="album-photos">
    <?php foreach ($album['photos'] as $ph): $cap = trim((string)($ph['caption'] ?? '')) !== '' ? (string)$ph['caption'] : (string)$ph['alt']; ?>
      <a href="<?= e(media_url($ph, 'large', 'jpg')) ?>" data-lb="album" data-caption="<?= e($cap) ?>"><?= media_picture($ph, 'thumb', ['alt' => $cap, 'sizes' => '(max-width: 600px) 50vw, 280px']) ?></a>
    <?php endforeach; ?>
  </div>
</div>
