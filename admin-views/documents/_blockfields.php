<?php
/**
 * Поля блока файла: краткое описание ҚАЗ/РУС, способ показа, «Разрешить скачивание», (при добавлении) PDF-версия.
 * @var string $bfPrefix id-префикс @var string $bfTest data-testid-префикс @var array $bfValues @var array $bfErrors
 * @var ?string $bfExt расширение файла (null — ещё не выбран) @var bool $bfHasPdf есть PDF-версия @var bool $bfPdfInput показывать выбор PDF-версии
 */
$v = $bfValues;
$mode = in_array($v['view_mode'] ?? 'reader', \App\Models\Document::VIEW_MODES, true) ? (string)($v['view_mode'] ?? 'reader') : 'reader';
$allow = ($v['allow_download'] ?? '1') !== '0' && ($v['allow_download'] ?? true) !== false && ($v['allow_download'] ?? 1) !== 0;
$errHtml = static fn(string $n): string => !empty($bfErrors[$n]) ? '<span class="field__error" data-testid="' . e($bfTest) . '-error-' . e($n) . '">' . e($bfErrors[$n]) . '</span>' : '';
?>
<div class="doc-block" data-mode-scope data-ext="<?= e(strtolower((string)$bfExt)) ?>" data-has-pdf="<?= $bfHasPdf ? '1' : '0' ?>">
  <div class="field">
    <label for="<?= e($bfPrefix) ?>-desc"><?= e(t('documents.form.desc')) ?> <span class="muted"><?= e(t('pages.field.optional')) ?></span></label>
    <textarea class="input" id="<?= e($bfPrefix) ?>-desc" name="description" rows="2" maxlength="500" data-testid="<?= e($bfTest) ?>-desc"><?= e((string)($v['description'] ?? '')) ?></textarea>
    <?= $errHtml('description') ?>
  </div>
  <div class="field">
    <label for="<?= e($bfPrefix) ?>-desc-kk"><?= e(t('documents.form.desc_kk')) ?> <span class="muted"><?= e(t('pages.field.optional')) ?></span></label>
    <textarea class="input" id="<?= e($bfPrefix) ?>-desc-kk" name="description_kk" rows="2" maxlength="500" data-testid="<?= e($bfTest) ?>-desc-kk"><?= e((string)($v['description_kk'] ?? '')) ?></textarea>
    <?= $errHtml('description_kk') ?>
  </div>
  <?php if (!empty($bfPdfInput)): ?>
  <div class="field" data-role="pdf-field" hidden>
    <label for="<?= e($bfPrefix) ?>-pdf"><?= e(t('documents.pdf.title')) ?> <span class="muted"><?= e(t('pages.field.optional')) ?></span></label>
    <input class="input" type="file" id="<?= e($bfPrefix) ?>-pdf" name="pdf_file" accept=".pdf,application/pdf" data-role="pdf-input" data-testid="<?= e($bfTest) ?>-pdf">
    <span class="field__hint"><?= e(t('documents.pdf.hint')) ?></span>
  </div>
  <?php endif; ?>
  <div class="field">
    <label for="<?= e($bfPrefix) ?>-view-mode"><?= e(t('documents.form.view_mode')) ?></label>
    <select class="input select" id="<?= e($bfPrefix) ?>-view-mode" name="view_mode" data-role="mode" data-testid="<?= e($bfTest) ?>-view-mode">
      <option value="book"<?= $mode === 'book' ? ' selected' : '' ?>><?= e(t('documents.view.book')) ?></option>
      <option value="reader"<?= $mode === 'reader' ? ' selected' : '' ?>><?= e(t('documents.view.reader')) ?></option>
      <option value="download"<?= $mode === 'download' ? ' selected' : '' ?>><?= e(t('documents.view.download')) ?></option>
    </select>
    <span class="field__hint" data-role="mode-hint" data-testid="<?= e($bfTest) ?>-mode-hint" hidden><?= e(t('documents.view.need_pdf')) ?></span>
    <span class="field__hint"><?= e(t('documents.view.hint')) ?></span>
  </div>
  <div class="field">
    <input type="hidden" name="allow_download" value="0">
    <label class="check"><input type="checkbox" name="allow_download" value="1" data-role="allow"<?= $allow ? ' checked' : '' ?> data-testid="<?= e($bfTest) ?>-allow-download"> <?= e(t('documents.form.allow_download')) ?></label>
    <span class="field__hint"><?= e(t('documents.form.allow_download_hint')) ?></span>
  </div>
</div>
