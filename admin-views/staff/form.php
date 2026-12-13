<?php
/** @var ?array $row @var array $old @var array $errors @var string $base @var array $mf @var array $groupOptions */
$k = 'staff';
$flds = [
    ['name' => 'full_name', 'label' => t('staff.field.full_name'), 'testid' => 'staff-form-name', 'required' => true, 'max' => 150],
    ['name' => 'full_name_kk', 'label' => t('staff.field.full_name_kk'), 'testid' => 'staff-form-name-kk', 'max' => 150],
    ['name' => 'position', 'label' => t('staff.field.position'), 'testid' => 'staff-form-position', 'required' => true, 'max' => 150],
    ['name' => 'position_kk', 'label' => t('staff.field.position_kk'), 'testid' => 'staff-form-position-kk', 'max' => 150],
];
?>
<div class="page-head"><h1><?= e($row === null ? t('staff.new') : $row['full_name']) ?></h1></div>
<div class="card card--form">
  <form class="form" method="post" action="<?= e($row === null ? $base : $base . '/' . (int)$row['id']) ?>" novalidate data-once data-testid="staff-form">
    <?= csrf_field() ?>
    <?php foreach ($flds as $fd) { include __DIR__ . '/../partials/section-field.php'; } ?>
    <div class="field" data-field="category">
      <label for="f-category"><?= e(t('staff.field.category')) ?></label>
      <select class="input" id="f-category" name="category" data-testid="staff-form-category">
        <option value=""><?= e(t('staff.cat.none')) ?></option>
        <?php foreach (\App\Models\Staff::CATEGORIES as $c): ?>
        <option value="<?= e($c) ?>"<?= ($old['category'] ?? '') === $c ? ' selected' : '' ?>><?= e(t('staff.cat.' . $c)) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['category'])): ?><span class="field__error" data-testid="staff-form-category-error"><?= e($errors['category']) ?></span><?php endif; ?>
    </div>
    <?php
    foreach ([
        ['name' => 'education', 'label' => t('staff.field.education'), 'testid' => 'staff-form-education', 'max' => 300],
        ['name' => 'education_kk', 'label' => t('staff.field.education_kk'), 'testid' => 'staff-form-education-kk', 'max' => 300],
        ['name' => 'experience_total', 'label' => t('staff.field.experience_total'), 'testid' => 'staff-form-experience-total', 'numeric' => true, 'max' => 2],
        ['name' => 'experience_years', 'label' => t('staff.field.experience'), 'testid' => 'staff-form-experience', 'numeric' => true, 'max' => 2],
        ['name' => 'courses', 'label' => t('staff.field.courses'), 'testid' => 'staff-form-courses', 'area' => true, 'max' => 2000, 'hint' => t('staff.field.lines_hint')],
        ['name' => 'courses_kk', 'label' => t('staff.field.courses_kk'), 'testid' => 'staff-form-courses-kk', 'area' => true, 'max' => 2000],
        ['name' => 'awards', 'label' => t('staff.field.awards'), 'testid' => 'staff-form-awards', 'area' => true, 'max' => 2000, 'hint' => t('staff.field.lines_hint')],
        ['name' => 'awards_kk', 'label' => t('staff.field.awards_kk'), 'testid' => 'staff-form-awards-kk', 'area' => true, 'max' => 2000],
    ] as $fd) { include __DIR__ . '/../partials/section-field.php'; }
    $gSel = (string)($old['group_id'] ?? ''); ?>
    <div class="field" data-field="group_id">
      <label for="f-group_id"><?= e(t('staff.field.group')) ?></label>
      <select class="input" id="f-group_id" name="group_id" data-testid="staff-form-group">
        <option value=""><?= e(t('staff.group_none')) ?></option>
        <?php foreach ($groupOptions as $gid => $gname): ?>
        <option value="<?= (int)$gid ?>"<?= $gSel === (string)$gid ? ' selected' : '' ?>><?= e($gname) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="field__hint"><?= e(t('staff.field.group_hint')) ?></span>
      <?php if (!empty($errors['group_id'])): ?><span class="field__error" data-testid="staff-form-group-error"><?= e($errors['group_id']) ?></span><?php endif; ?>
    </div>
    <label class="check"><input type="checkbox" name="is_leader" value="1"<?= !empty($old['is_leader']) ? ' checked' : '' ?> data-testid="staff-form-leader"> <?= e(t('staff.field.leader')) ?></label>
    <span class="field__hint"><?= e(t('staff.field.leader_hint')) ?></span>
    <?php
    include __DIR__ . '/../partials/media-field.php';
    if (!empty($errors['photo_media_id'])): ?><span class="field__error" data-testid="staff-form-photo-error"><?= e($errors['photo_media_id']) ?></span><?php endif;
    include __DIR__ . '/../partials/section-form-end.php'; ?>
  </form>
</div>
