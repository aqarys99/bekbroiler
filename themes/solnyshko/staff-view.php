<?php
/** @var array $row @var string $heading @var string $position @var array $courses @var array $awards @var string $education */
$cat = in_array($row['category'], \App\Models\Staff::CATEGORIES, true) ? tt('staff.cat.' . $row['category']) : '';
?>
<section class="page">
  <div class="container">
    <p class="back"><a href="<?= e(surl('/pedagogi')) ?>">← <?= e(tt('staff.back')) ?></a></p>
    <div class="card" data-testid="staff-detail">
      <?php if (is_array($row['photo'])): ?><div class="avatar avatar-img"><?= media_picture($row['photo'], 'medium', ['alt' => $heading, 'sizes' => '260px']) ?></div><?php endif; ?>
      <h1 data-testid="staff-detail-name"><?= e($heading) ?></h1>
      <?php if ($position !== ''): ?><p class="lead" data-testid="staff-detail-position"><?= e($position) ?></p><?php endif; ?>
      <?php if ($cat !== ''): ?><span class="tag" data-testid="staff-detail-category"><?= e($cat) ?></span><?php endif; ?>
      <?php if ($row['experience_total'] !== null): ?><span class="tag"><?= e(tt('staff.exp_total', ['n' => (int)$row['experience_total']])) ?></span><?php endif; ?>
      <?php if ($row['experience_years'] !== null): ?><span class="tag"><?= e(tt('staff.exp_teach', ['n' => (int)$row['experience_years']])) ?></span><?php endif; ?>
      <?php if ($education !== ''): ?><h3><?= e(tt('staff.edu')) ?></h3><p data-testid="staff-detail-education"><?= e($education) ?></p><?php endif; ?>
      <?php if ($courses): ?><h3><?= e(tt('staff.courses')) ?></h3><ul data-testid="staff-detail-courses"><?php foreach ($courses as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($awards): ?><h3><?= e(tt('staff.awards')) ?></h3><ul data-testid="staff-detail-awards"><?php foreach ($awards as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($row['groups']): ?><h3><?= e(tt('staff.group')) ?></h3><p><?php foreach ($row['groups'] as $gi => $gr): ?><?= $gi ? ', ' : '' ?><a href="<?= e(surl('/gruppy/' . (int)$gr['id'])) ?>" data-testid="staff-detail-group"><?= e(loc($gr, 'name', null, false)) ?></a><?php endforeach; ?></p><?php endif; ?>
    </div>
  </div>
</section>
