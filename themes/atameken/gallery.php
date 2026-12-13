<?php /** @var array $albums */ ?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('gallery.eyebrow')) ?></span><h1><?= e(tt('nav.gallery')) ?></h1><p><?= e(tt('gallery.lead')) ?></p></div></div>
<div class="at-wrap at-pbody">
  <?php if (!$albums): ?><p class="at-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <div class="at-grid at-grid--4 at-grid--albums" data-testid="gallery-list">
    <?php foreach ($albums as $a): include \App\Site\Theme::find('_album-card'); endforeach; ?>
  </div>
</div>
