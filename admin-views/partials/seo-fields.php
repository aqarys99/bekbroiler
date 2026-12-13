<?php
/**
 * Свёрнутый блок «Для поисковиков»: SEO-заголовок и описание РУС/ҚАЗ.
 * @var array $seo ['prefix' => data-testid, 'values' => массив со значениями, 'errors' => ошибки по полям]
 */
$sp = (string)($seo['prefix'] ?? 'seo');
$sv = (array)($seo['values'] ?? []);
$se = (array)($seo['errors'] ?? []);
$filled = false;
foreach (['seo_title', 'seo_title_kk', 'seo_description', 'seo_description_kk'] as $sk) {
    $filled = $filled || trim((string)($sv[$sk] ?? '')) !== '' || isset($se[$sk]);
}
$sfields = [
    ['seo_title', 'seo.title', 120, false, ''], ['seo_title_kk', 'seo.title_kk', 120, false, 'kk'],
    ['seo_description', 'seo.description', 300, true, ''], ['seo_description_kk', 'seo.description_kk', 300, true, 'kk'],
];
?>
<details class="field seo-block"<?= $filled ? ' open' : '' ?> data-testid="<?= e($sp) ?>-seo">
  <summary class="field__label" data-testid="<?= e($sp) ?>-seo-toggle"><?= e(t('seo.block')) ?></summary>
  <p class="field__hint"><?= e(t('seo.hint')) ?></p>
  <?php foreach ($sfields as [$sk, $lk, $max, $area, $lang]): $sid = $sp . '-' . $sk; ?>
  <div class="field" data-field="<?= e($sk) ?>">
    <label for="<?= e($sid) ?>"><?= e(t($lk)) ?></label>
    <?php if ($area): ?>
    <textarea class="input textarea" id="<?= e($sid) ?>" name="<?= e($sk) ?>" rows="2" maxlength="<?= (int)$max ?>"<?= $lang !== '' ? ' lang="kk"' : '' ?> data-testid="<?= e($sp . '-' . str_replace('_', '-', $sk)) ?>"><?= e((string)($sv[$sk] ?? '')) ?></textarea>
    <?php else: ?>
    <input class="input" type="text" id="<?= e($sid) ?>" name="<?= e($sk) ?>" maxlength="<?= (int)$max ?>"<?= $lang !== '' ? ' lang="kk"' : '' ?> value="<?= e((string)($sv[$sk] ?? '')) ?>" autocomplete="off" data-testid="<?= e($sp . '-' . str_replace('_', '-', $sk)) ?>">
    <?php endif; ?>
    <?php if (!empty($se[$sk])): ?><span class="field__error" data-testid="<?= e($sp . '-' . str_replace('_', '-', $sk)) ?>-error"><?= e($se[$sk]) ?></span><?php endif; ?>
  </div>
  <?php endforeach; ?>
</details>
