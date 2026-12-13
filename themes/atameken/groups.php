<?php /** @var array $groups */ ?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('groups.eyebrow')) ?></span><h1><?= e(tt('nav.groups')) ?></h1><p><?= e(tt('groups.lead')) ?></p></div></div>
<div class="at-wrap at-pbody">
  <?php if (!$groups): ?><p class="at-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <div class="at-grid at-grid--4" data-testid="groups-list">
    <?php foreach ($groups as $gi => $g): include \App\Site\Theme::find('_group-card'); endforeach; ?>
  </div>
</div>
