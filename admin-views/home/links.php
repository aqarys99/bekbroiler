<?php
/** @var array $rows @var array $errors @var array $rowErrors @var string $base */
$max = \App\Models\HomePage::LINKS_MAX;
$i18n = json_encode(['up' => t('sections.up'), 'down' => t('sections.down'), 'del' => t('sections.delete')], JSON_UNESCAPED_UNICODE);
$row = static function (array $r, ?string $err): void { ?>
<div class="hrow hrow--link" data-role="row" data-testid="homelinks-row">
  <input class="input" type="text" name="link_title[]" maxlength="60" value="<?= e($r['title']) ?>" placeholder="<?= e(t('home.links.title_ph')) ?>" aria-label="<?= e(t('home.links.field.title')) ?>" data-testid="homelinks-title">
  <input class="input" type="text" name="link_title_kk[]" maxlength="60" value="<?= e($r['title_kk']) ?>" placeholder="<?= e(t('home.links.title_kk_ph')) ?>" aria-label="<?= e(t('home.links.field.title_kk')) ?>" data-testid="homelinks-title-kk">
  <input class="input" type="text" name="link_url[]" maxlength="300" value="<?= e($r['url']) ?>" placeholder="/dokumenty" aria-label="<?= e(t('home.links.field.url')) ?>" data-testid="homelinks-url">
  <select class="input" name="link_icon[]" aria-label="<?= e(t('home.links.field.icon')) ?>" data-testid="homelinks-icon">
    <?php foreach (\App\Models\HomePage::ICONS as $ic): ?><option value="<?= e($ic) ?>"<?= ($r['icon'] ?? 'file') === $ic ? ' selected' : '' ?>><?= e(t('home.icon.' . $ic)) ?></option><?php endforeach; ?>
  </select>
  <span class="sched__btns" data-role="btns"></span>
  <?php if ($err): ?><span class="field__error sched__err" data-testid="homelinks-row-error"><?= e($err) ?></span><?php endif; ?>
</div>
<?php }; ?>
<div class="page-head"><div><h1><?= e(t('home.links.title')) ?></h1><p><?= e(t('home.links.lead', ['max' => $max])) ?></p></div></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($base . '/links') ?>" novalidate data-once data-testid="homelinks-form">
    <?= csrf_field() ?>
    <section class="field sched" data-rows data-max="<?= $max ?>" data-prefix="homelinks" data-i18n="<?= e($i18n) ?>" data-testid="homelinks-rows">
      <p class="field__hint"><?= e(t('home.url_hint')) ?></p>
      <?php if (!empty($errors['links'])): ?><span class="field__error" data-testid="homelinks-error"><?= e($errors['links']) ?></span><?php endif; ?>
      <div data-role="rows"><?php foreach ($rows as $n => $r) { $row($r, $rowErrors[$n] ?? null); } ?></div>
      <template data-role="tpl"><?php $row(['title' => '', 'title_kk' => '', 'url' => '', 'icon' => 'file'], null); ?></template>
      <button type="button" class="btn btn--md btn--ghost" data-role="add" data-testid="homelinks-add"><?= e(t('home.links.add')) ?></button>
    </section>
    <div class="actions">
      <button type="submit" class="btn btn--md" data-testid="homelinks-form-submit"><?= e(t('sections.save')) ?></button>
      <a class="btn btn--md btn--ghost" href="<?= e($base) ?>" data-testid="homelinks-form-cancel"><?= e(t('sections.cancel')) ?></a>
    </div>
  </form>
</div>
<script src="<?= e(asset('admin/home.js')) ?>" defer></script>
