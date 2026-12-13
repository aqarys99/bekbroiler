<?php
/** Раздел «Аттестация»: карточки подразделов. @var array $sections Page::publishedAttestation() */
use App\Site\Theme;

require_once Theme::find('_helpers');
?>
<div class="at-phead">
  <div class="at-wrap">
    <span class="at-eyebrow"><?= e(tt('att.eyebrow')) ?></span>
    <h1 data-testid="att-title"><?= e(tt('att.title')) ?></h1>
    <p><?= e(tt('att.section_lead')) ?></p>
  </div>
</div>
<div class="at-wrap at-pbody">
  <?php if (!$sections): ?><p class="at-empty" data-testid="att-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <div class="at-grid at-grid--3" data-testid="att-sections">
    <?php foreach ($sections as $si => $sp): [$tBg, $tFg] = atm_tint($si); $desc = trim(loc($sp, 'description')); ?>
      <a class="at-scard" href="<?= e(surl('/' . $sp['slug'])) ?>" data-testid="att-card">
        <span class="at-scard__ico" style="background:<?= e($tBg) ?>;color:<?= e($tFg) ?>"><?= atm_icon('file', 26) ?></span>
        <b data-testid="att-card-title"><?= e(loc($sp, 'title')) ?></b>
        <?php if ($desc !== ''): ?><span class="at-scard__desc" data-testid="att-card-desc"><?= e($desc) ?></span><?php endif; ?>
        <small data-testid="att-card-count"><?= e(tt('att.docs', ['n' => (int)$sp['docs_count']])) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</div>
