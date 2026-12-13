<?php
/** @var array $old @var array $errors @var string $base @var array $mf */
$err = static fn(string $n): string => !empty($errors[$n]) ? '<span class="field__error" data-testid="greeting-' . e(str_replace('_', '-', $n)) . '-error">' . e($errors[$n]) . '</span>' : '';
$ro = trim((string)($old['body'] ?? '')) === '' ? '' : \App\Core\HtmlSanitizer::clean((string)$old['body']);
$ko = trim((string)($old['body_kk'] ?? '')) === '' ? '' : \App\Core\HtmlSanitizer::clean((string)$old['body_kk']);
$k = 'greeting';
?>
<div class="page-head"><div><h1><?= e(t('home.greeting.title')) ?></h1><p><?= e(t('home.greeting.lead')) ?></p></div></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($base . '/greeting') ?>" novalidate data-once data-testid="greeting-form">
    <?= csrf_field() ?>
    <?php
    include __DIR__ . '/../partials/media-field.php';
    if (!empty($errors['photo_media_id'])): ?><span class="field__error" data-testid="greeting-photo-error"><?= e($errors['photo_media_id']) ?></span><?php endif;
    foreach ([
        ['name' => 'name', 'label' => t('home.greeting.field.name'), 'testid' => 'greeting-form-name', 'max' => 150],
        ['name' => 'name_kk', 'label' => t('home.greeting.field.name_kk'), 'testid' => 'greeting-form-name-kk', 'max' => 150],
        ['name' => 'role', 'label' => t('home.greeting.field.role'), 'testid' => 'greeting-form-role', 'max' => 150],
        ['name' => 'role_kk', 'label' => t('home.greeting.field.role_kk'), 'testid' => 'greeting-form-role-kk', 'max' => 150],
    ] as $fd) { include __DIR__ . '/../partials/section-field.php'; } ?>
    <div class="field" data-field="body">
      <span class="field__label" id="g-body"><?= e(t('home.greeting.field.body')) ?> <span aria-hidden="true">*</span></span>
      <?php $ed = ['name' => 'body', 'labelId' => 'g-body', 'testid' => 'greeting-form-body', 'html' => $ro, 'nophoto' => true]; include __DIR__ . '/../partials/editor.php'; ?>
      <?= $err('body') ?>
    </div>
    <div class="field" data-field="body_kk">
      <span class="field__label" id="g-body-kk"><?= e(t('home.greeting.field.body_kk')) ?></span>
      <?php $ed = ['name' => 'body_kk', 'labelId' => 'g-body-kk', 'testid' => 'greeting-form-body-kk', 'html' => $ko, 'nophoto' => true, 'placeholder' => t('pages.placeholder.body_kk')]; include __DIR__ . '/../partials/editor.php'; ?>
      <?= $err('body_kk') ?>
    </div>
    <?php $fd = ['name' => 'more_url', 'label' => t('home.greeting.field.more_url'), 'testid' => 'greeting-form-more-url', 'max' => 300, 'hint' => t('home.url_hint')]; include __DIR__ . '/../partials/section-field.php'; ?>
    <div class="actions">
      <button type="submit" class="btn btn--md" data-testid="greeting-form-submit"><?= e(t('sections.save')) ?></button>
      <a class="btn btn--md btn--ghost" href="<?= e($base) ?>" data-testid="greeting-form-cancel"><?= e(t('sections.cancel')) ?></a>
    </div>
  </form>
</div>
<script src="<?= e(asset('admin/editor.js')) ?>" defer></script>
