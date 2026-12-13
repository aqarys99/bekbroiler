<?php
/** @var array $row @var string $heading @var string $position @var array $courses @var array $awards @var string $education */
use App\Site\Theme;

require_once Theme::find('_helpers');
$cat = in_array($row['category'], \App\Models\Staff::CATEGORIES, true) ? tt('staff.cat.' . $row['category']) : '';
$initials = '';
foreach (array_slice(preg_split('/\s+/u', $heading) ?: [], 0, 2) as $w) { $initials .= mb_strtoupper(mb_substr($w, 0, 1)); }
$pic = is_array($row['photo']) ? media_picture($row['photo'], 'large', ['alt' => $heading, 'sizes' => '(max-width: 700px) 70vw, 340px']) : '';
?>
<div class="at-phead">
  <div class="at-wrap">
    <a class="at-back" href="<?= e(surl('/pedagogi')) ?>"><?= atm_icon('back', 18) ?><?= e(tt('staff.back')) ?></a>
    <?php if ((int)$row['is_leader'] === 1): ?><span class="at-eyebrow"><?= e(tt('staff.leaders')) ?></span><?php endif; ?>
    <h1 data-testid="staff-detail-name"><?= e($heading) ?></h1>
    <?php if ($position !== ''): ?><p data-testid="staff-detail-position"><?= e($position) ?></p><?php endif; ?>
  </div>
</div>
<div class="at-wrap at-pbody" data-testid="staff-detail">
  <div class="at-profile">
    <div class="at-profile__photo<?= $pic === '' ? ' at-profile__photo--ini' : '' ?>"><?= $pic !== '' ? $pic : '<span aria-hidden="true">' . e($initials) . '</span>' ?></div>
    <div class="at-profile__body">
      <div class="at-profile__tags">
        <?php if ($cat !== ''): ?><span class="at-tag at-tag--yellow" data-testid="staff-detail-category"><?= e($cat) ?></span><?php endif; ?>
        <?php if ($row['experience_total'] !== null): ?><span class="at-tag at-tag--teal" data-testid="staff-detail-exp-total"><?= e(tt('staff.exp_total', ['n' => (int)$row['experience_total']])) ?></span><?php endif; ?>
        <?php if ($row['experience_years'] !== null): ?><span class="at-tag at-tag--teal" data-testid="staff-detail-exp"><?= e(tt('staff.exp_teach', ['n' => (int)$row['experience_years']])) ?></span><?php endif; ?>
      </div>
      <?php if ($education !== ''): ?><section><h2><?= e(tt('staff.edu')) ?></h2><p data-testid="staff-detail-education"><?= e($education) ?></p></section><?php endif; ?>
      <?php if ($courses): ?><section><h2><?= e(tt('staff.courses')) ?></h2><ul data-testid="staff-detail-courses"><?php foreach ($courses as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($awards): ?><section><h2><?= e(tt('staff.awards')) ?></h2><ul data-testid="staff-detail-awards"><?php foreach ($awards as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($row['groups']): ?><section><h2><?= e(tt('staff.group')) ?></h2>
        <p class="at-profile__groups"><?php foreach ($row['groups'] as $gr): ?><a class="at-btn at-btn--navy at-btn--sm" href="<?= e(surl('/gruppy/' . (int)$gr['id'])) ?>" data-testid="staff-detail-group"><?= e(loc($gr, 'name', null, false)) ?></a> <?php endforeach; ?></p></section><?php endif; ?>
    </div>
  </div>
</div>
