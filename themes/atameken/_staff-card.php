<?php
/** Карточка педагога. @var array $s @var int $i */
use App\Site\Theme;

require_once Theme::find('_helpers');
$name = loc($s, 'full_name', null, false);
$initials = '';
foreach (array_slice(preg_split('/\s+/u', $name) ?: [], 0, 2) as $w) {
    $initials .= mb_strtoupper(mb_substr($w, 0, 1));
}
[$tintBg, $tintFg] = atm_tint((int)$i);
$spic = is_array($s['photo']) ? media_picture($s['photo'], 'medium', ['alt' => $name, 'sizes' => '(max-width: 600px) 45vw, 260px']) : '';
?>
<a class="at-person" href="<?= e(surl('/pedagogi/' . (int)$s['id'])) ?>" data-testid="staff-card">
  <?php if ($spic !== ''): ?>
    <div class="at-person__photo"><?= $spic ?></div>
  <?php else: ?>
    <div class="at-person__photo at-person__photo--ini" style="background:<?= e($tintBg) ?>;color:<?= e($tintFg) ?>" aria-hidden="true"><?= e($initials) ?></div>
  <?php endif; ?>
  <h3><?= e($name) ?></h3>
  <?php if (($pos = loc($s, 'position', null, false)) !== ''): ?><p class="at-person__pos"><?= e($pos) ?></p><?php endif; ?>
  <?php if (in_array($s['category'], \App\Models\Staff::CATEGORIES, true)): ?><span class="at-tag at-tag--yellow"><?= e(tt('staff.cat.' . $s['category'])) ?></span><?php endif; ?>
  <?php if ($s['experience_years'] !== null && $s['experience_years'] !== ''): ?><span class="at-tag at-tag--teal"><?= e(tt('staff.exp', ['n' => (int)$s['experience_years']])) ?></span><?php endif; ?>
  <?php if (($edu = loc($s, 'education', null, false)) !== ''): ?><p class="at-person__edu"><?= e($edu) ?></p><?php endif; ?>
</a>
