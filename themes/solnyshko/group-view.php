<?php
/** @var array $g @var string $heading @var string $body */
$age = in_array($g['age_category'], \App\Models\Group::AGE_CATEGORIES, true) ? tt('groups.age.' . $g['age_category']) : loc($g, 'age_range');
?>
<section class="page">
  <div class="container">
    <p class="back"><a href="<?= e(surl('/gruppy')) ?>">← <?= e(tt('groups.back')) ?></a></p>
    <h1 data-testid="group-detail-name"><?= e($heading) ?></h1>
    <p>
      <?php if ($age !== ''): ?><span class="tag" data-testid="group-detail-age"><?= e($age) ?></span><?php endif; ?>
      <?php if (in_array($g['lang'], ['kk', 'ru'], true)): ?><span class="tag" data-testid="group-detail-lang"><?= e(tt('groups.lang.' . $g['lang'])) ?></span><?php endif; ?>
      <?php if ($g['children_count'] !== null): ?><span class="tag"><?= e(tt('groups.children', ['n' => (int)$g['children_count']])) ?></span><?php endif; ?>
    </p>
    <?php if (is_array($g['photo'])): ?><div class="group-photo"><?= media_picture($g['photo'], 'large', ['alt' => $heading, 'sizes' => '(max-width: 900px) 94vw, 720px']) ?></div><?php endif; ?>
    <?php if ($body !== ''): ?><div class="prose" data-testid="group-detail-body"><?= $body ?></div><?php endif; ?>
    <?php if ($g['teachers'] || $g['assistant']): ?>
    <h2 class="sub"><?= e(tt('groups.teachers')) ?></h2>
    <ul data-testid="group-detail-teachers">
      <?php foreach ($g['teachers'] as $t): ?><li><a href="<?= e(surl('/pedagogi/' . (int)$t['id'])) ?>"><?= e(loc($t, 'full_name', null, false)) ?></a></li><?php endforeach; ?>
      <?php if ($g['assistant']): ?><li><a href="<?= e(surl('/pedagogi/' . (int)$g['assistant']['id'])) ?>" data-testid="group-detail-assistant"><?= e(loc($g['assistant'], 'full_name', null, false)) ?></a> — <?= e(tt('groups.assistant')) ?></li><?php endif; ?>
    </ul>
    <?php endif; ?>
    <?php if ($g['schedule']): ?>
    <h2 class="sub"><?= e(tt('groups.schedule')) ?></h2>
    <div class="schedule" data-testid="group-detail-schedule">
      <?php foreach ($g['schedule'] as $r): ?><div class="slot"><time><?= e($r['time_range']) ?></time><span><?= e(loc($r, 'text', null, false)) ?></span></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($g['albums']): ?>
    <h2 class="sub"><?= e(tt('groups.albums')) ?></h2>
    <ul data-testid="group-detail-albums">
      <?php foreach ($g['albums'] as $a): ?><li><a href="<?= e(surl('/fotogalereya/' . $a['slug'])) ?>"><?= e(loc($a, 'title')) ?></a> (<?= e(tt('gallery.photos', ['n' => (int)$a['photo_count']])) ?>)</li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>
