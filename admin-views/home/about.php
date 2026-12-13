<?php
/** @var string $text @var string $textKk @var array $rows @var array $errors @var array $rowErrors @var string $base */
$min = \App\Models\HomePage::NUMBERS_MIN; $max = \App\Models\HomePage::NUMBERS_MAX;
$i18n = json_encode(['up' => t('sections.up'), 'down' => t('sections.down'), 'del' => t('sections.delete')], JSON_UNESCAPED_UNICODE);
$old = ['text' => $text, 'text_kk' => $textKk];
$row = static function (array $r, ?string $err): void { ?>
<div class="hrow hrow--num" data-role="row" data-testid="homeabout-number-row">
  <input class="input" type="text" name="num_value[]" maxlength="12" value="<?= e($r['value']) ?>" placeholder="18" aria-label="<?= e(t('home.about.num.value')) ?>" data-testid="homeabout-number-value">
  <input class="input" type="text" name="num_label[]" maxlength="40" value="<?= e($r['label']) ?>" placeholder="<?= e(t('home.about.num.label_ph')) ?>" aria-label="<?= e(t('home.about.num.label')) ?>" data-testid="homeabout-number-label">
  <input class="input" type="text" name="num_label_kk[]" maxlength="40" value="<?= e($r['label_kk']) ?>" placeholder="<?= e(t('home.about.num.label_kk_ph')) ?>" aria-label="<?= e(t('home.about.num.label_kk')) ?>" data-testid="homeabout-number-label-kk">
  <span class="sched__btns" data-role="btns"></span>
  <?php if ($err): ?><span class="field__error sched__err" data-testid="homeabout-number-error"><?= e($err) ?></span><?php endif; ?>
</div>
<?php }; ?>
<div class="page-head"><div><h1><?= e(t('home.about.title')) ?></h1><p><?= e(t('home.about.lead')) ?></p></div></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($base . '/about') ?>" novalidate data-once data-testid="homeabout-form">
    <?= csrf_field() ?>
    <?php foreach ([
        ['name' => 'text', 'label' => t('home.about.field.text'), 'testid' => 'homeabout-form-text', 'area' => true, 'max' => 1500],
        ['name' => 'text_kk', 'label' => t('home.about.field.text_kk'), 'testid' => 'homeabout-form-text-kk', 'area' => true, 'max' => 1500],
    ] as $fd) { include __DIR__ . '/../partials/section-field.php'; } ?>
    <section class="field sched" data-rows data-max="<?= $max ?>" data-prefix="homeabout-number" data-i18n="<?= e($i18n) ?>" data-testid="homeabout-numbers">
      <span class="field__label"><?= e(t('home.about.numbers')) ?></span>
      <p class="field__hint"><?= e(t('home.about.numbers_hint', ['min' => $min, 'max' => $max])) ?></p>
      <?php if (!empty($errors['numbers'])): ?><span class="field__error" data-testid="homeabout-numbers-error"><?= e($errors['numbers']) ?></span><?php endif; ?>
      <div data-role="rows"><?php foreach ($rows as $n => $r) { $row($r, $rowErrors[$n] ?? null); } ?></div>
      <template data-role="tpl"><?php $row(['value' => '', 'label' => '', 'label_kk' => ''], null); ?></template>
      <button type="button" class="btn btn--md btn--ghost" data-role="add" data-testid="homeabout-number-add"><?= e(t('home.about.num.add')) ?></button>
    </section>
    <div class="actions">
      <button type="submit" class="btn btn--md" data-testid="homeabout-form-submit"><?= e(t('sections.save')) ?></button>
      <a class="btn btn--md btn--ghost" href="<?= e($base) ?>" data-testid="homeabout-form-cancel"><?= e(t('sections.cancel')) ?></a>
    </div>
  </form>
</div>
<script src="<?= e(asset('admin/home.js')) ?>" defer></script>
