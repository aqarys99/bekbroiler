<?php /** @var array $staff */ ?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('staff.eyebrow')) ?></span><h1><?= e(tt('staff.title')) ?></h1><p><?= e(tt('staff.lead')) ?></p></div></div>
<div class="at-wrap at-pbody">
  <?php if (!$staff): ?><p class="at-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <div class="at-grid at-grid--4" data-testid="staff-list">
    <?php foreach ($staff as $i => $s): include \App\Site\Theme::find('_staff-card'); endforeach; ?>
  </div>
</div>
