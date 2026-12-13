<?php
/** Карточка группы. @var array $g @var int $gi */
use App\Site\Theme;

require_once Theme::find('_helpers');
[$tintBg, $tintFg, $badgeBg, $badgeFg] = atm_tint((int)($gi ?? 0));
$parts = [];
if ((int)($g['children_count'] ?? 0) > 0) { $parts[] = tt('groups.children', ['n' => (int)$g['children_count']]); }
if (in_array($g['lang'] ?? '', ['kk', 'ru'], true)) { $parts[] = tt('groups.lang_val.' . $g['lang']); }
$age = in_array($g['age_category'] ?? '', \App\Models\Group::AGE_CATEGORIES, true) ? tt('groups.age.' . $g['age_category']) : loc($g, 'age_range');
$name = loc($g, 'name', null, false);
$pic = is_array($g['photo'] ?? null) ? media_picture($g['photo'], 'medium', ['alt' => $name, 'sizes' => '(max-width: 600px) 45vw, 300px']) : '';
?>
<a class="at-gcard" href="<?= e(surl('/gruppy/' . (int)$g['id'])) ?>" data-testid="group-card">
  <div class="at-gcard__top<?= $pic !== '' ? ' at-gcard__top--photo' : '' ?>" style="background:<?= e($tintBg) ?>;color:<?= e($tintFg) ?>"<?= $pic === '' ? ' aria-hidden="true"' : '' ?>><?= $pic !== '' ? $pic : atm_icon('smile', 56) ?></div>
  <div class="at-gcard__body">
    <?php if ($age !== ''): ?><span class="at-tag" style="background:<?= e($badgeBg) ?>;color:<?= e($badgeFg) ?>"><?= e($age) ?></span><?php endif; ?>
    <h3><?= e($name) ?></h3>
    <?php if ($parts): ?><p><?= e(implode(' · ', $parts)) ?></p><?php endif; ?>
  </div>
</a>
