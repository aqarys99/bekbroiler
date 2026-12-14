// @ts-check
// Документы по ТЗ «Атамекен» (задача F): PDF-версия для Word, «Только скачать», запрет скачивания; I-36.
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { fx } = require('./media-helpers');
const { freshSite, loginAs } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const PAGE = 1; // стартовая страница «О нас» (slug o-nas)
const flash = (page) => page.getByTestId('admin-flash');
const doc = (id) => dbQuery(`SELECT * FROM documents WHERE id=${id}`)[0];
const lastDoc = () => Number(dbQuery('SELECT MAX(id) AS m FROM documents')[0].m);

/** Открыть форму добавления документа на экране страницы и выбрать файлы. */
async function openAdd(page, file, pdf) {
  await page.goto(`/admin/pages/${PAGE}`);
  await page.getByTestId('page-docs-add').click();
  await expect(page.getByTestId('page-docs-form')).toBeVisible();
  await page.getByTestId('page-docs-file').setInputFiles(fx(file));
  if (pdf) await page.getByTestId('page-docs-pdf').setInputFiles(fx(pdf));
}

test('page-docs-pdf: для Word поле «PDF-версия» появляется, для PDF — скрыто', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.pdf');
  await expect(page.getByTestId('page-docs-pdf')).toBeHidden();
  await page.getByTestId('page-docs-file').setInputFiles(fx('doc.docx'));
  await expect(page.getByTestId('page-docs-pdf')).toBeVisible();
});

test('page-docs-view-mode: Word без PDF — только «Только скачать», подсказка, «Разрешить скачивание» включено и заблокировано; с PDF — Читалка и Книга доступны', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx');
  const mode = page.getByTestId('page-docs-view-mode');
  await expect(mode).toHaveValue('download');
  await expect(mode.locator('option[value="book"]')).toBeDisabled();
  await expect(mode.locator('option[value="reader"]')).toBeDisabled();
  await expect(page.getByTestId('page-docs-mode-hint')).toBeVisible();
  await expect(page.getByTestId('page-docs-allow-download')).toBeChecked();
  await expect(page.getByTestId('page-docs-allow-download')).toBeDisabled();
  await page.getByTestId('page-docs-pdf').setInputFiles(fx('doc.pdf'));
  await expect(mode.locator('option[value="book"]')).toBeEnabled();
  await expect(mode.locator('option[value="reader"]')).toBeEnabled();
  await expect(page.getByTestId('page-docs-mode-hint')).toBeHidden();
  await mode.selectOption('book');
  await expect(page.getByTestId('page-docs-allow-download')).toBeEnabled();
});

test('Word + PDF-версия (I-36): документ открывается на сайте через PDF, оригинал скачивается; оба файла «используются» в медиатеке и не удаляются', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx', 'doc.pdf');
  await page.getByTestId('page-docs-title').fill('Устав садика');
  await page.getByTestId('page-docs-view-mode').selectOption('reader');
  await page.getByTestId('page-docs-save').click();
  await expect(flash(page)).toHaveText('Документ сохранён');
  const row = page.getByTestId('page-docs-row');
  await expect(row.getByTestId('page-docs-row-type')).toHaveText('DOCX');
  await expect(row.getByTestId('page-docs-row-pdf')).toBeVisible();
  await expect(row.getByTestId('page-docs-row-mode')).toHaveText('Читалка');
  const id = lastDoc();
  expect(doc(id).pdf_media_id).not.toBeNull();
  // сайт
  await page.goto('/ru/o-nas');
  const d = page.getByTestId('page-doc');
  await expect(d).toHaveCount(1);
  await expect(d.getByTestId('page-doc-title')).toHaveText('Устав садика');
  await expect(d.getByTestId('page-doc-open')).toHaveAttribute('href', `/ru/dokumenty/${id}`);
  await expect(d.getByTestId('page-doc-download')).toHaveAttribute('href', `/ru/dokumenty/${id}/skachat`);
  const view = await page.request.get(`/ru/dokumenty/${id}`);
  expect(view.status()).toBe(200);
  expect(await view.text()).toContain('docview-title');
  const dl = await page.request.get(`/ru/dokumenty/${id}/skachat`);
  expect(dl.status()).toBe(200);
  expect(dl.headers()['content-disposition']).toContain('attachment');
  expect(dl.headers()['content-type']).toContain('wordprocessingml');
  // список документов на сайте: ссылка ведёт в просмотр
  await page.goto('/ru/dokumenty');
  await expect(page.getByTestId('documents-item')).toHaveAttribute('href', `/ru/dokumenty/${id}`);
  // медиатека: оба файла используются документом и не удаляются
  const mediaIds = [doc(id).media_id, doc(id).pdf_media_id].map(Number);
  const csrf = /name="_csrf" value="([0-9a-f]{64})"/.exec(await (await page.request.get('/admin/media')).text());
  for (const m of mediaIds) {
    await page.goto(`/admin/media/${m}`);
    await expect(page.getByTestId('media-usage-item').first()).toContainText('Устав садика');
    const r = await page.request.post(`/admin/media/${m}/delete`, { form: { _csrf: csrf ? csrf[1] : '' }, maxRedirects: 0 });
    expect([302, 409, 422]).toContain(r.status());
    expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM media WHERE id=${m}`)[0].c)).toBe(1);
  }
});

test('Только скачать (I-36): Word без PDF — на сайте только «Скачать», страницы просмотра нет (404), в списке ссылка на файл', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx');
  await page.getByTestId('page-docs-title').fill('Приказ №1');
  await page.getByTestId('page-docs-save').click();
  await expect(flash(page)).toHaveText('Документ сохранён');
  const id = lastDoc();
  expect(doc(id).view_mode).toBe('download');
  expect(doc(id).pdf_media_id).toBeNull();
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-doc-open')).toHaveCount(0);
  await expect(page.getByTestId('page-doc-download')).toHaveAttribute('href', `/ru/dokumenty/${id}/skachat`);
  expect((await page.request.get(`/ru/dokumenty/${id}`)).status()).toBe(404);
  expect((await page.request.get(`/ru/dokumenty/${id}/skachat`)).status()).toBe(200);
});

test('page-docs-allow-download: «Разрешить скачивание» выключено — нет кнопки «Скачать» и /skachat отдаёт 404; включить обратно — возвращается (I-36)', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.pdf');
  await page.getByTestId('page-docs-title').fill('Только читать');
  await page.getByTestId('page-docs-allow-download').uncheck();
  await page.getByTestId('page-docs-save').click();
  await expect(flash(page)).toHaveText('Документ сохранён');
  const id = lastDoc();
  expect(Number(doc(id).allow_download)).toBe(0);
  await expect(page.getByTestId('page-docs-row-nodl')).toBeVisible();
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-doc-open')).toBeVisible();
  await expect(page.getByTestId('page-doc-download')).toHaveCount(0);
  expect((await page.request.get(`/ru/dokumenty/${id}/skachat`)).status()).toBe(404);
  const view = await page.request.get(`/ru/dokumenty/${id}`);
  expect(view.status()).toBe(200);
  expect(await view.text()).not.toContain('docview-download');
  // включаем обратно через форму правки
  await page.goto(`/admin/documents/${id}/edit`);
  await page.getByTestId('documents-edit-allow-download').check();
  await page.getByTestId('documents-edit-save').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-doc-download')).toBeVisible();
  expect((await page.request.get(`/ru/dokumenty/${id}/skachat`)).status()).toBe(200);
});

test('documents-pdf-attach / documents-pdf-remove: прикрепить PDF к готовому Word-документу, затем убрать — режим возвращается к «Только скачать»', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx');
  await page.getByTestId('page-docs-title').fill('Договор');
  await page.getByTestId('page-docs-save').click();
  const id = lastDoc();
  await page.goto(`/admin/documents/${id}/edit`);
  await expect(page.getByTestId('documents-pdf-none')).toBeVisible();
  await expect(page.getByTestId('documents-edit-view-mode')).toHaveValue('download');
  await page.getByTestId('documents-pdf-file').setInputFiles(fx('doc.pdf'));
  await page.getByTestId('documents-pdf-attach').click();
  await expect(flash(page)).toHaveText('PDF-версия прикреплена');
  await expect(page.getByTestId('documents-pdf-current')).toBeVisible();
  await expect(page.getByTestId('documents-edit-view-mode').locator('option[value="reader"]')).toBeEnabled();
  await page.getByTestId('documents-edit-view-mode').selectOption('reader');
  await page.getByTestId('documents-edit-save').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-doc-open')).toBeVisible();
  // убрать PDF
  await page.goto(`/admin/documents/${id}/edit`);
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('documents-pdf-remove').click();
  await expect(flash(page)).toHaveText('PDF-версия убрана, документ доступен только для скачивания');
  expect(doc(id).pdf_media_id).toBeNull();
  expect(doc(id).view_mode).toBe('download');
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-doc-open')).toHaveCount(0);
  await expect(page.getByTestId('page-doc-download')).toBeVisible();
  expect((await page.request.get(`/ru/dokumenty/${id}`)).status()).toBe(404);
});

test('documents-pdf-attach: подделка под PDF (jpg) отклоняется, у PDF-документа отдельная версия не нужна', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx');
  await page.getByTestId('page-docs-title').fill('Для проверки');
  await page.getByTestId('page-docs-save').click();
  const id = lastDoc();
  await page.goto(`/admin/documents/${id}/edit`);
  await page.getByTestId('documents-pdf-file').setInputFiles(fx('fake.php.jpg'));
  await page.getByTestId('documents-pdf-attach').click();
  await expect(flash(page)).toContainText('PDF-версия не прикреплена');
  expect(doc(id).pdf_media_id).toBeNull();
  // PDF-документ: раздела PDF-версии нет
  await openAdd(page, 'doc.pdf');
  await page.getByTestId('page-docs-title').fill('Сам PDF');
  await page.getByTestId('page-docs-save').click();
  await page.goto(`/admin/documents/${lastDoc()}/edit`);
  await expect(page.getByTestId('documents-pdf-section')).toHaveCount(0);
});

test('documents: удаление документа освобождает оба файла (в «где используется» пусто)', async ({ page }) => {
  await loginAs(page, 'admin');
  await openAdd(page, 'doc.docx', 'doc.pdf');
  await page.getByTestId('page-docs-title').fill('Временный');
  await page.getByTestId('page-docs-save').click();
  const id = lastDoc();
  const ids = [doc(id).media_id, doc(id).pdf_media_id].map(Number);
  await page.goto(`/admin/pages/${PAGE}`);
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('page-docs-row-delete').click();
  await expect(flash(page)).toHaveText('Документ удалён');
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM documents WHERE id=${id}`)[0].c)).toBe(0);
  for (const m of ids) {
    const r = await page.request.get(`/admin/media/${m}`);
    if (r.status() === 200) expect(await r.text()).not.toContain('Временный');
  }
});

test('documents: editor не открывает экран правки страницы с документами (403), POST добавления -> 403', async ({ page }) => {
  await loginAs(page, 'editor');
  expect((await page.goto(`/admin/pages/${PAGE}`)).status()).toBe(403);
  const r = await page.request.post(`/admin/pages/${PAGE}/documents`, { form: { title: 'x' }, maxRedirects: 0 });
  expect(r.status()).toBe(403);
});
