<?php /** @var string $count @var array $errors @var string $base */
$k = 'homenews'; ?>
<div class="page-head"><div><h1><?= e(t('home.news.title')) ?></h1><p><?= e(t('home.news.lead')) ?></p></div></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($base . '/news') ?>" novalidate data-once data-testid="homenews-form">
    <?= csrf_field() ?>
    <?php $old = ['count' => $count]; $fd = ['name' => 'count', 'label' => t('home.news.field.count'), 'testid' => 'homenews-form-count', 'numeric' => true, 'max' => 2, 'hint' => t('home.news.hint', ['max' => \App\Models\HomePage::NEWS_MAX])]; include __DIR__ . '/../partials/section-field.php'; ?>
    <div class="actions">
      <button type="submit" class="btn btn--md" data-testid="homenews-form-submit"><?= e(t('sections.save')) ?></button>
      <a class="btn btn--md btn--ghost" href="<?= e($base) ?>" data-testid="homenews-form-cancel"><?= e(t('sections.cancel')) ?></a>
    </div>
  </form>
</div>
