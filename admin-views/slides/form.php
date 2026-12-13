<?php
/** @var ?array $row @var array $old @var array $errors @var string $base @var array $mf */
$k = 'slides';
$flds = [
    ['name' => 'title', 'label' => t('slides.field.title'), 'testid' => 'slides-form-title', 'required' => true, 'max' => 120],
    ['name' => 'title_kk', 'label' => t('slides.field.title_kk'), 'testid' => 'slides-form-title-kk', 'max' => 120],
    ['name' => 'subtitle', 'label' => t('slides.field.subtitle'), 'testid' => 'slides-form-subtitle', 'max' => 220],
    ['name' => 'subtitle_kk', 'label' => t('slides.field.subtitle_kk'), 'testid' => 'slides-form-subtitle-kk', 'max' => 220],
    ['name' => 'btn_text', 'label' => t('slides.field.btn_text'), 'testid' => 'slides-form-btn-text', 'max' => 40],
    ['name' => 'btn_text_kk', 'label' => t('slides.field.btn_text_kk'), 'testid' => 'slides-form-btn-text-kk', 'max' => 40],
    ['name' => 'btn_url', 'label' => t('slides.field.btn_url'), 'testid' => 'slides-form-btn-url', 'max' => 300, 'hint' => t('home.url_hint')],
];
?>
<div class="page-head"><h1><?= e($row === null ? t('slides.new') : $row['title']) ?></h1></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($row === null ? $base : $base . '/' . (int)$row['id']) ?>" novalidate data-once data-testid="slides-form">
    <?= csrf_field() ?>
    <?php
    include __DIR__ . '/../partials/media-field.php';
    if (!empty($errors['photo_media_id'])): ?><span class="field__error" data-testid="slides-form-photo-error"><?= e($errors['photo_media_id']) ?></span><?php endif;
    foreach ($flds as $fd) { include __DIR__ . '/../partials/section-field.php'; }
    include __DIR__ . '/../partials/section-form-end.php'; ?>
  </form>
</div>
