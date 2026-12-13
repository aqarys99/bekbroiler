<?php
/** @var array $leaders @var array $teachers @var array $positions @var array $categories @var string $selPosition @var string $selCategory @var bool $filtered */
?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('staff.eyebrow')) ?></span><h1><?= e(tt('staff.title')) ?></h1><p><?= e(tt('staff.lead')) ?></p></div></div>
<div class="at-wrap at-pbody">
  <?php if ($positions || $categories): ?>
  <form class="at-filter" method="get" action="<?= e(surl('/pedagogi')) ?>" data-testid="staff-filter">
    <label><span><?= e(tt('staff.filter.position')) ?></span>
      <select name="position" data-testid="staff-filter-position">
        <option value=""><?= e(tt('staff.filter.all')) ?></option>
        <?php foreach ($positions as $v => $label): ?><option value="<?= e((string)$v) ?>"<?= (string)$v === $selPosition ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label><span><?= e(tt('staff.filter.category')) ?></span>
      <select name="category" data-testid="staff-filter-category">
        <option value=""><?= e(tt('staff.filter.all')) ?></option>
        <?php foreach ($categories as $v => $label): ?><option value="<?= e((string)$v) ?>"<?= (string)$v === $selCategory ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="at-btn at-btn--navy at-btn--sm" data-testid="staff-filter-apply"><?= e(tt('staff.filter.apply')) ?></button>
    <?php if ($filtered): ?><a class="at-link" href="<?= e(surl('/pedagogi')) ?>" data-testid="staff-filter-reset"><?= e(tt('staff.filter.reset')) ?></a><?php endif; ?>
  </form>
  <?php endif; ?>
  <?php if (!$leaders && !$teachers): ?><p class="at-empty"><?= e(tt($filtered ? 'staff.filter.empty' : 'empty')) ?></p><?php endif; ?>
  <?php if ($leaders): ?>
  <h2 class="at-subh" data-testid="staff-leaders-title"><?= e(tt('staff.leaders')) ?></h2>
  <div class="at-grid at-grid--4" data-testid="staff-leaders">
    <?php foreach ($leaders as $i => $s): include \App\Site\Theme::find('_staff-card'); endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($teachers): ?>
  <?php if ($leaders): ?><h2 class="at-subh at-subh--gap" data-testid="staff-teachers-title"><?= e(tt('staff.teachers')) ?></h2><?php endif; ?>
  <div class="at-grid at-grid--4" data-testid="staff-list">
    <?php foreach ($teachers as $i => $s): include \App\Site\Theme::find('_staff-card'); endforeach; ?>
  </div>
  <?php endif; ?>
</div>
