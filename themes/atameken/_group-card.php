<?php
/** Карточка группы. @var array $g @var int $gi */
use App\Site\Theme;

require_once Theme::find('_helpers');
[$tintBg, $tintFg, $badgeBg, $badgeFg] = atm_tint((int)($gi ?? 0));
$parts = [];
if ((int)($g['groups_count'] ?? 0) > 0) { $parts[] = tt('groups.count', ['n' => (int)$g['groups_count']]); }
if ((int)($g['children_count'] ?? 0) > 0) { $parts[] = tt('groups.children', ['n' => (int)$g['children_count']]); }
$teachers = array_map(static fn(array $t): string => loc($t, 'full_name', null, false), (array)($g['teachers'] ?? []));
?>
<div class="at-gcard" data-testid="group-card">
  <div class="at-gcard__top" style="background:<?= e($tintBg) ?>;color:<?= e($tintFg) ?>" aria-hidden="true"><?= atm_icon('smile', 56) ?></div>
  <div class="at-gcard__body">
    <?php if (($age = loc($g, 'age_range')) !== ''): ?><span class="at-tag" style="background:<?= e($badgeBg) ?>;color:<?= e($badgeFg) ?>"><?= e($age) ?></span><?php endif; ?>
    <h3><?= e(loc($g, 'name', null, false)) ?></h3>
    <?php if ($parts): ?><p><?= e(implode(' · ', $parts)) ?></p><?php endif; ?>
    <?php if ($teachers): ?><p class="at-gcard__t"><?= e(tt('groups.teachers')) ?>: <?= e(implode(', ', $teachers)) ?></p><?php endif; ?>
  </div>
</div>
