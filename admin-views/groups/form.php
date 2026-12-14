<?php
/** @var ?array $row @var array $old @var array $errors @var string $base @var array $staffOptions @var array $albumOptions @var array $mf */
$k = 'groups';
$sel = array_map('intval', (array)($old['teacher_ids'] ?? []));
$selAlbums = array_map('intval', (array)($old['album_ids'] ?? []));
$assistant = (string)($old['assistant_id'] ?? '');
$times = array_values((array)($old['sched_time'] ?? []));
$texts = array_values((array)($old['sched_text'] ?? []));
$kks = array_values((array)($old['sched_text_kk'] ?? []));
$sRows = [];
$n = 0;
foreach ($times as $i => $tm) {
    $r = ['time_range' => (string)$tm, 'text' => (string)($texts[$i] ?? ''), 'text_kk' => (string)($kks[$i] ?? '')];
    if ($r['time_range'] === '' && $r['text'] === '' && $r['text_kk'] === '') {
        continue;
    }
    $sRows[$n++] = $r;
}
$err = static fn(string $f): string => !empty($errors[$f]) ? '<span class="field__error" data-testid="groups-form-' . e(str_replace('_', '-', $f)) . '-error">' . e($errors[$f]) . '</span>' : '';
$select = static function (string $name, string $label, string $testid, array $opts, string $cur, string $none) use ($err): void { ?>
    <div class="field" data-field="<?= e($name) ?>">
      <label for="f-<?= e($name) ?>"><?= e($label) ?></label>
      <select class="input" id="f-<?= e($name) ?>" name="<?= e($name) ?>" data-testid="<?= e($testid) ?>">
        <option value=""><?= e($none) ?></option>
        <?php foreach ($opts as $v => $text): ?>
        <option value="<?= e((string)$v) ?>"<?= $cur === (string)$v ? ' selected' : '' ?>><?= e($text) ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err($name) ?>
    </div>
<?php };
$ageOpts = [];
foreach (\App\Models\Group::AGE_CATEGORIES as $c) { $ageOpts[$c] = t('groups.age.' . $c); }
$langOpts = [];
foreach (\App\Models\Group::LANGS as $c) { $langOpts[$c] = t('groups.lang.' . $c); }
?>
<div class="page-head"><h1><?= e($row === null ? t('groups.new') : $row['name']) ?></h1></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($row === null ? $base : $base . '/' . (int)$row['id']) ?>" novalidate data-once data-testid="groups-form">
    <?= csrf_field() ?>
    <?php foreach ([
        ['name' => 'name', 'label' => t('groups.field.name'), 'testid' => 'groups-form-name', 'required' => true, 'max' => 100],
        ['name' => 'name_kk', 'label' => t('groups.field.name_kk'), 'testid' => 'groups-form-name-kk', 'max' => 100],
    ] as $fd) { include __DIR__ . '/../partials/section-field.php'; }
    $select('age_category', t('groups.field.age_category'), 'groups-form-age-category', $ageOpts, (string)($old['age_category'] ?? ''), t('groups.age.none'));
    foreach ([
        ['name' => 'age_range', 'label' => t('groups.field.age'), 'testid' => 'groups-form-age', 'max' => 50, 'hint' => t('groups.field.age_hint')],
        ['name' => 'age_range_kk', 'label' => t('groups.field.age_kk'), 'testid' => 'groups-form-age-kk', 'max' => 50],
    ] as $fd) { include __DIR__ . '/../partials/section-field.php'; }
    $select('lang', t('groups.field.lang'), 'groups-form-lang', $langOpts, (string)($old['lang'] ?? ''), t('groups.lang.none'));
    $fd = ['name' => 'children_count', 'label' => t('groups.field.children'), 'testid' => 'groups-form-children', 'numeric' => true, 'max' => 4];
    include __DIR__ . '/../partials/section-field.php'; ?>
    <fieldset class="field" data-field="teacher_ids">
      <legend class="field__label"><?= e(t('groups.field.teachers')) ?></legend>
      <?php if (!$staffOptions): ?>
      <p class="muted" data-testid="groups-no-staff"><?= e(t('groups.no_staff')) ?> <a href="<?= e(admin_url('/staff/new')) ?>" data-testid="groups-staff-new"><?= e(t('staff.new')) ?></a></p>
      <?php endif; ?>
      <?php foreach ($staffOptions as $sid => $name): ?>
      <label class="check"><input type="checkbox" name="teacher_ids[]" value="<?= (int)$sid ?>"<?= in_array((int)$sid, $sel, true) ? ' checked' : '' ?> data-testid="groups-form-teacher-<?= (int)$sid ?>"> <?= e($name) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <?php $select('assistant_id', t('groups.field.assistant'), 'groups-form-assistant', $staffOptions, $assistant, t('groups.assistant.none'));
    include __DIR__ . '/../partials/media-field.php';
    if (!empty($errors['photo_media_id'])): ?><span class="field__error" data-testid="groups-form-photo-error"><?= e($errors['photo_media_id']) ?></span><?php endif; ?>
    <div class="field" data-field="description">
      <span class="field__label" id="g-desc"><?= e(t('groups.field.description')) ?></span>
      <?php $ed = ['name' => 'description', 'labelId' => 'g-desc', 'testid' => 'groups-form-description', 'html' => \App\Core\HtmlSanitizer::clean((string)($old['description'] ?? '')), 'nophoto' => true]; include __DIR__ . '/../partials/editor.php'; ?>
      <?= $err('description') ?>
    </div>
    <div class="field" data-field="description_kk">
      <span class="field__label" id="g-desc-kk"><?= e(t('groups.field.description_kk')) ?></span>
      <?php $ed = ['name' => 'description_kk', 'labelId' => 'g-desc-kk', 'testid' => 'groups-form-description-kk', 'html' => \App\Core\HtmlSanitizer::clean((string)($old['description_kk'] ?? '')), 'nophoto' => true]; include __DIR__ . '/../partials/editor.php'; ?>
      <?= $err('description_kk') ?>
    </div>
    <section class="field sched" data-schedule data-prefix="groups-schedule" data-testid="groups-schedule" data-i18n="<?= e(json_encode(['up' => t('sections.up'), 'down' => t('sections.down'), 'del' => t('sections.delete')], JSON_UNESCAPED_UNICODE)) ?>">
      <span class="field__label"><?= e(t('groups.field.schedule')) ?></span>
      <p class="field__hint"><?= e(t('groups.field.schedule_hint')) ?></p>
      <?= $err('schedule') ?>
      <div data-role="rows">
        <?php foreach ($sRows as $i => $srow) { $serr = $errors['schedule_row_' . $i] ?? null; include __DIR__ . '/_schedule_row.php'; } ?>
      </div>
      <template data-role="tpl"><?php $srow = ['time_range' => '', 'text' => '', 'text_kk' => '']; $serr = null; include __DIR__ . '/_schedule_row.php'; ?></template>
      <button type="button" class="btn btn--md btn--ghost" data-role="add" data-testid="groups-schedule-add"><?= e(t('pages.schedule.add')) ?></button>
    </section>
    <fieldset class="field" data-field="album_ids">
      <legend class="field__label"><?= e(t('groups.field.albums')) ?></legend>
      <p class="field__hint"><?= e(t('groups.field.albums_hint')) ?></p>
      <?php if (!$albumOptions): ?>
      <p class="muted" data-testid="groups-no-albums"><?= e(t('groups.no_albums')) ?> <a href="<?= e(admin_url('/gallery/new')) ?>" data-testid="groups-album-new"><?= e(t('gallery.new.title')) ?></a></p>
      <?php endif; ?>
      <?php foreach ($albumOptions as $aid => $atitle): ?>
      <label class="check"><input type="checkbox" name="album_ids[]" value="<?= (int)$aid ?>"<?= in_array((int)$aid, $selAlbums, true) ? ' checked' : '' ?> data-testid="groups-form-album-<?= (int)$aid ?>"> <?= e($atitle) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <?php include __DIR__ . '/../partials/section-form-end.php'; ?>
  </form>
</div>
<script src="<?= e(asset('admin/sections.js')) ?>" defer></script>
<script src="<?= e(asset('admin/editor.js')) ?>" defer></script>
