<?php
/** @var array $g @var string $heading @var string $body */
use App\Site\Theme;

require_once Theme::find('_helpers');
$age = in_array($g['age_category'], \App\Models\Group::AGE_CATEGORIES, true) ? tt('groups.age.' . $g['age_category']) : loc($g, 'age_range');
$pic = is_array($g['photo']) ? media_picture($g['photo'], 'large', ['alt' => $heading, 'sizes' => '(max-width: 900px) 94vw, 520px']) : '';
?>
<div class="at-phead">
  <div class="at-wrap">
    <a class="at-back" href="<?= e(surl('/gruppy')) ?>"><?= atm_icon('back', 18) ?><?= e(tt('groups.back')) ?></a>
    <h1 data-testid="group-detail-name"><?= e($heading) ?></h1>
    <div class="at-profile__tags">
      <?php if ($age !== ''): ?><span class="at-tag at-tag--yellow" data-testid="group-detail-age"><?= e($age) ?></span><?php endif; ?>
      <?php if (in_array($g['lang'], ['kk', 'ru'], true)): ?><span class="at-tag at-tag--teal" data-testid="group-detail-lang"><?= e(tt('groups.lang.' . $g['lang'])) ?></span><?php endif; ?>
      <?php if ($g['children_count'] !== null): ?><span class="at-tag at-tag--soft" data-testid="group-detail-children"><?= e(tt('groups.children', ['n' => (int)$g['children_count']])) ?></span><?php endif; ?>
    </div>
  </div>
</div>
<div class="at-wrap at-pbody" data-testid="group-detail">
  <div class="at-gcols<?= $pic === '' ? ' at-gcols--nophoto' : '' ?>">
    <div class="at-gcols__side">
      <?php if ($pic !== ''): ?><div class="at-profile__photo at-profile__photo--rect at-gcols__photo"><?= $pic ?></div><?php endif; ?>
      <?php if ($g['teachers'] || $g['assistant']): ?>
      <div class="at-gcols__teachers"><h2 class="at-gh"><?= e(tt('groups.teachers')) ?></h2>
        <ul class="at-people" data-testid="group-detail-teachers">
          <?php foreach ($g['teachers'] as $t): ?><li><a href="<?= e(surl('/pedagogi/' . (int)$t['id'])) ?>" data-testid="group-detail-teacher"><b><?= e(loc($t, 'full_name', null, false)) ?></b><small><?= e(loc($t, 'position', null, false)) ?></small></a></li><?php endforeach; ?>
          <?php if ($g['assistant']): ?><li><a href="<?= e(surl('/pedagogi/' . (int)$g['assistant']['id'])) ?>" data-testid="group-detail-assistant"><b><?= e(loc($g['assistant'], 'full_name', null, false)) ?></b><small><?= e(tt('groups.assistant')) ?></small></a></li><?php endif; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
    <div class="at-gcols__main">
      <?php if (trim(strip_tags($body, '<img><div>')) !== ''): ?><div class="at-gcols__about"><h2 class="at-gh"><?= e(tt('groups.about')) ?></h2><div class="at-prose" data-testid="group-detail-body"><?= $body /* санитизировано при сохранении */ ?></div></div><?php endif; ?>
      <?php if ($g['schedule']): ?>
      <div class="at-gcols__schedule"><h2 class="at-gh"><?= e(tt('groups.schedule')) ?></h2>
        <div class="at-schedule at-schedule--one" data-testid="group-detail-schedule">
          <?php foreach ($g['schedule'] as $it): ?><div class="at-slot"><time><?= e($it['time_range']) ?></time><span><?= e(loc($it, 'text', null, false)) ?></span></div><?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($g['albums']): ?>
  <h2 class="at-subh at-subh--gap"><?= e(tt('groups.albums')) ?></h2>
  <div class="at-grid at-grid--albums" data-testid="group-detail-albums">
    <?php foreach ($g['albums'] as $a): include Theme::find('_album-card'); endforeach; ?>
  </div>
  <?php endif; ?>
</div>
