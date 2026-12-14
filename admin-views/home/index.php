<?php
/** @var array $blocks @var string $base */
$total = count($blocks);
$ic = static fn(string $d): string => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
?>
<div class="page-head"><div><h1><?= e(t('home.title')) ?></h1><p><?= e(t('home.lead')) ?></p></div></div>
<div class="table-card" data-home-blocks data-testid="home-list" data-order-url="<?= e($base . '/order') ?>">
  <?php foreach ($blocks as $i => $b): $key = $b['key']; $def = \App\Models\HomePage::BLOCKS[$key]; $on = (int)$b['is_enabled']; ?>
  <div class="video-row home-row<?= $on === 1 ? '' : ' home-row--off' ?>" draggable="true" data-testid="home-row" data-key="<?= e($key) ?>">
    <span class="home-row__grip" aria-hidden="true" title="<?= e(t('home.drag')) ?>"><?= $ic('<path d="M9 6h.01M9 12h.01M9 18h.01M15 6h.01M15 12h.01M15 18h.01"/>') ?></span>
    <div class="video-row__main">
      <b class="video-row__title" data-testid="home-row-title"><?= e(t('home.block.' . $key)) ?></b>
      <div class="video-row__meta"><span data-testid="home-row-hint"><?= e(t('home.block.' . $key . '.hint')) ?></span></div>
    </div>
    <form method="post" action="<?= e($base . '/' . $key . '/toggle') ?>" data-once>
      <?= csrf_field() ?><input type="hidden" name="is_enabled" value="<?= $on === 1 ? '0' : '1' ?>">
      <button type="submit" class="pill-state pill-state--btn <?= $on === 1 ? 'pill-state--published' : 'pill-state--draft' ?>" aria-pressed="<?= $on === 1 ? 'true' : 'false' ?>" title="<?= e(t($on === 1 ? 'home.toggle_hide' : 'home.toggle_show')) ?>" data-testid="home-row-toggle"><?= e(t($on === 1 ? 'home.shown' : 'home.hidden')) ?></button>
    </form>
    <div class="doc-row__actions">
      <form method="post" action="<?= e($base . '/' . $key . '/move') ?>" data-once>
        <?= csrf_field() ?><input type="hidden" name="dir" value="up">
        <button type="submit" class="icon-btn" aria-label="<?= e(t('sections.up')) ?>" title="<?= e(t('sections.up')) ?>"<?= $i === 0 ? ' disabled' : '' ?> data-testid="home-row-up"><?= $ic('<path d="m6 15 6-6 6 6"/>') ?></button>
      </form>
      <form method="post" action="<?= e($base . '/' . $key . '/move') ?>" data-once>
        <?= csrf_field() ?><input type="hidden" name="dir" value="down">
        <button type="submit" class="icon-btn" aria-label="<?= e(t('sections.down')) ?>" title="<?= e(t('sections.down')) ?>"<?= $i === $total - 1 ? ' disabled' : '' ?> data-testid="home-row-down"><?= $ic('<path d="m6 9 6 6 6-6"/>') ?></button>
      </form>
      <?php if ($def['config'] !== null): ?>
      <?php if (can('home', 'edit')): ?><a class="btn btn--md btn--ghost" href="<?= e(admin_url($def['config'])) ?>" data-testid="home-row-config"><?= e(t('home.configure')) ?></a><?php endif; ?>
      <?php else: ?>
      <a class="btn btn--md btn--ghost" href="<?= e(admin_url($def['source'])) ?>" data-testid="home-row-source" title="<?= e(t('home.source_hint')) ?>"><?= e(t('home.source')) ?></a>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<form method="post" action="<?= e($base . '/order') ?>" data-home-order-form hidden>
  <?= csrf_field() ?><input type="hidden" name="order" value="" data-testid="home-order-input">
</form>
<p class="field__hint"><?= e(t('home.titles_hint')) ?></p>
<script src="<?= e(asset('admin/home.js')) ?>" defer></script>
