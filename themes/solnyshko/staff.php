<?php
/** @var array $leaders @var array $teachers @var array $positions @var array $categories @var string $selPosition @var string $selCategory @var bool $filtered */
?>
<section class="page">
  <div class="container">
    <div class="section-head"><span class="eyebrow"><?= e(tt('staff.eyebrow')) ?></span><h1><?= e(tt('staff.title')) ?></h1><p><?= e(tt('staff.lead')) ?></p></div>
    <?php if ($positions || $categories): ?>
    <form class="staff-filter" method="get" action="<?= e(surl('/pedagogi')) ?>" data-testid="staff-filter">
      <label><?= e(tt('staff.filter.position')) ?>
        <select name="position" data-testid="staff-filter-position">
          <option value=""><?= e(tt('staff.filter.all')) ?></option>
          <?php foreach ($positions as $v => $label): ?><option value="<?= e((string)$v) ?>"<?= (string)$v === $selPosition ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><?= e(tt('staff.filter.category')) ?>
        <select name="category" data-testid="staff-filter-category">
          <option value=""><?= e(tt('staff.filter.all')) ?></option>
          <?php foreach ($categories as $v => $label): ?><option value="<?= e((string)$v) ?>"<?= (string)$v === $selCategory ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="btn" data-testid="staff-filter-apply"><?= e(tt('staff.filter.apply')) ?></button>
      <?php if ($filtered): ?><a href="<?= e(surl('/pedagogi')) ?>" data-testid="staff-filter-reset"><?= e(tt('staff.filter.reset')) ?></a><?php endif; ?>
    </form>
    <?php endif; ?>
    <?php if (!$leaders && !$teachers): ?><p class="empty"><?= e(tt($filtered ? 'staff.filter.empty' : 'empty')) ?></p><?php endif; ?>
    <?php if ($leaders): ?>
    <h2 class="sub" data-testid="staff-leaders-title"><?= e(tt('staff.leaders')) ?></h2>
    <div class="grid grid-4" data-testid="staff-leaders">
      <?php foreach ($leaders as $i => $s): include \App\Site\Theme::find('_staff-card'); endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($teachers): ?>
    <?php if ($leaders): ?><h2 class="sub" data-testid="staff-teachers-title"><?= e(tt('staff.teachers')) ?></h2><?php endif; ?>
    <div class="grid grid-4" data-testid="staff-list">
      <?php foreach ($teachers as $i => $s): include \App\Site\Theme::find('_staff-card'); endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
