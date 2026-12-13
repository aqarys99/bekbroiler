<?php
/** Поля альбома. @var array $old @var array $errors */
$fld = static function (string $name, string $label, string $testid, bool $area = false, string $type = 'text') use ($old, $errors): void {
    $err = $errors[$name] ?? null;
    ?>
    <div class="field" data-field="<?= e($name) ?>">
      <label for="g-<?= e($name) ?>"><?= e($label) ?></label>
      <?php if ($area): ?>
      <textarea class="input" id="g-<?= e($name) ?>" name="<?= e($name) ?>" rows="3" maxlength="1000" data-testid="<?= e($testid) ?>"<?= $err ? ' aria-invalid="true" aria-describedby="g-' . e($name) . '-error"' : '' ?>><?= e((string)($old[$name] ?? '')) ?></textarea>
      <?php else: ?>
      <input class="input" type="<?= e($type) ?>" id="g-<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e((string)($old[$name] ?? '')) ?>" data-testid="<?= e($testid) ?>"<?= $name === 'title' || $name === 'title_kk' ? ' maxlength="120"' : '' ?><?= $err ? ' aria-invalid="true" aria-describedby="g-' . e($name) . '-error"' : '' ?>>
      <?php endif; ?>
      <?php if ($err): ?><span class="field__error" id="g-<?= e($name) ?>-error"><?= e($err) ?></span><?php endif; ?>
    </div>
    <?php
};
$fld('title', t('gallery.field.title'), 'gallery-form-title');
$fld('title_kk', t('gallery.field.title_kk'), 'gallery-form-title-kk');
$fld('description', t('gallery.field.description'), 'gallery-form-description', true);
$fld('description_kk', t('gallery.field.description_kk'), 'gallery-form-description-kk', true);
$fld('event_date', t('gallery.field.event_date'), 'gallery-form-date', false, 'date');
$gOpts = \App\Models\Group::options();
$gSel = (string)($old['group_id'] ?? '');
?>
<div class="field" data-field="group_id">
  <label for="g-group_id"><?= e(t('gallery.field.group')) ?></label>
  <select class="input" id="g-group_id" name="group_id" data-testid="gallery-form-group">
    <option value=""><?= e(t('gallery.field.group_none')) ?></option>
    <?php foreach ($gOpts as $gid => $gname): ?>
    <option value="<?= (int)$gid ?>"<?= $gSel === (string)$gid ? ' selected' : '' ?>><?= e($gname) ?></option>
    <?php endforeach; ?>
  </select>
  <span class="field__hint"><?= e(t('gallery.field.group_hint')) ?></span>
</div>
<?php
$nOpts = \App\Models\News::options();
$nSel = (string)($old['news_id'] ?? '');
?>
<div class="field" data-field="news_id">
  <label for="g-news_id"><?= e(t('gallery.field.news')) ?></label>
  <select class="input" id="g-news_id" name="news_id" data-testid="gallery-form-news">
    <option value=""><?= e(t('gallery.field.news_none')) ?></option>
    <?php foreach ($nOpts as $nid => $ntitle): ?>
    <option value="<?= (int)$nid ?>"<?= $nSel === (string)$nid ? ' selected' : '' ?>><?= e($ntitle) ?></option>
    <?php endforeach; ?>
  </select>
  <span class="field__hint"><?= e(t('gallery.field.news_hint')) ?></span>
</div>
