<?php
/** Карточка группы. @var array $g */
$parts = [];
if ((int)($g['children_count'] ?? 0) > 0) { $parts[] = tt('groups.children', ['n' => (int)$g['children_count']]); }
if (in_array($g['lang'] ?? '', ['kk', 'ru'], true)) { $parts[] = tt('groups.lang_val.' . $g['lang']); }
$age = in_array($g['age_category'] ?? '', \App\Models\Group::AGE_CATEGORIES, true) ? tt('groups.age.' . $g['age_category']) : loc($g, 'age_range');
?>
<div class="card" data-testid="group-card">
  <?php if (is_array($g['photo'] ?? null)): ?><div class="group-photo"><?= media_picture($g['photo'], 'medium', ['alt' => loc($g, 'name', null, false), 'sizes' => '(max-width: 600px) 90vw, 280px']) ?></div><?php endif; ?>
  <?php if ($age !== ''): ?><div class="group-age"><?= e($age) ?></div><?php endif; ?>
  <h3><a href="<?= e(surl('/gruppy/' . (int)$g['id'])) ?>" data-testid="group-card-link"><?= e(loc($g, 'name', null, false)) ?></a></h3>
  <?php if ($parts): ?><p><?= e(implode(' · ', $parts)) ?></p><?php endif; ?>
  <?php if (!empty($g['teachers'])): ?><p class="muted"><?= e(tt('groups.teachers')) ?>: <?= e(implode(', ', array_map(static fn(array $t): string => loc($t, 'full_name', null, false), $g['teachers']))) ?></p><?php endif; ?>
</div>
