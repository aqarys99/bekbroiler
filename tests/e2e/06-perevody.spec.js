// @ts-check
// «Переводы» (ТЗ «Атамекен», задача A): admin-views/translations/index.php; I-41 (сброс кэша сайта), I-42 (/ → язык по умолчанию, переключатель).
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const row = (page, key) => page.locator(`[data-testid="translations-row"][data-key="${key}"]`);
const KEY = 'home.hero_title';
const DEFAULT_RU = 'Счастливое детство каждого ребёнка — наша главная цель';

test('translations-list: таблица строк темы, у каждой ключ и поля KK/RU', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/translations');
  await expect(page.getByTestId('translations-list')).toBeVisible();
  expect(await page.getByTestId('translations-row').count()).toBeGreaterThan(20);
  await expect(row(page, KEY).getByTestId('translations-value-ru')).toHaveValue(DEFAULT_RU);
  await expect(row(page, KEY).getByTestId('translations-value-kk')).not.toHaveValue('');
  await expect(page.getByTestId('translations-custom')).toHaveCount(0);
});

test('translations-search: поиск по ключу и по тексту, сброс поиска, пустой результат', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/translations');
  await page.getByTestId('translations-search').fill('home.hero_title');
  await page.getByTestId('translations-search-apply').click();
  await expect(page).toHaveURL(/q=home\.hero_title/);
  await expect(page.getByTestId('translations-row')).toHaveCount(1);
  await page.getByTestId('translations-search').fill('Счастливое детство');
  await page.getByTestId('translations-search-apply').click();
  await expect(row(page, KEY)).toBeVisible();
  await page.getByTestId('translations-search').fill('такого-текста-нет-нигде-zzz');
  await page.getByTestId('translations-search-apply').click();
  await expect(page.getByTestId('translations-empty')).toBeVisible();
  await page.getByTestId('translations-search-reset').click();
  await expect(page).toHaveURL(/\/admin\/translations$/);
  expect(await page.getByTestId('translations-row').count()).toBeGreaterThan(20);
});

test('translations-save: правка строки сразу видна на сайте (кэш сброшен), «изменено» у строки; I-41', async ({ page }) => {
  await loginAs(page, 'admin');
  // прогреваем кэш страницы: старый текст
  await page.goto('/ru');
  await expect(page.getByTestId('home-title')).toHaveText(DEFAULT_RU);
  await page.goto('/admin/translations?q=' + KEY);
  await row(page, KEY).getByTestId('translations-value-ru').fill('Новый заголовок главной');
  await row(page, KEY).getByTestId('translations-value-kk').fill('Жаңа тақырып');
  await row(page, KEY).getByTestId('translations-save').click();
  await expect(flash(page)).toHaveText('Перевод сохранён');
  await expect(row(page, KEY).getByTestId('translations-custom')).toBeVisible();
  await page.goto('/ru');
  await expect(page.getByTestId('home-title')).toHaveText('Новый заголовок главной');
  await page.goto('/kk');
  await expect(page.getByTestId('home-title')).toHaveText('Жаңа тақырып');
});

test('translations-reset: «Сбросить» возвращает текст темы и на сайте; I-41', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/translations?q=' + KEY);
  await row(page, KEY).getByTestId('translations-value-ru').fill('Временный текст');
  await row(page, KEY).getByTestId('translations-save').click();
  await expect(flash(page)).toHaveText('Перевод сохранён');
  await page.goto('/ru');
  await expect(page.getByTestId('home-title')).toHaveText('Временный текст');
  await page.goto('/admin/translations?q=' + KEY);
  page.once('dialog', (d) => d.accept());
  await row(page, KEY).getByTestId('translations-reset').click();
  await expect(flash(page)).toHaveText('Исходный текст возвращён');
  await expect(row(page, KEY).getByTestId('translations-custom')).toHaveCount(0);
  await expect(row(page, KEY).getByTestId('translations-value-ru')).toHaveValue(DEFAULT_RU);
  await page.goto('/ru');
  await expect(page.getByTestId('home-title')).toHaveText(DEFAULT_RU);
});

test('translations-errors: слишком длинный текст — ошибка, ничего не сохранено', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/translations?q=' + KEY);
  // maxlength=2000 в поле не даёт ввести больше — снимаем атрибут, чтобы проверить серверную проверку
  await row(page, KEY).getByTestId('translations-value-ru').evaluate((el) => el.removeAttribute('maxlength'));
  await row(page, KEY).getByTestId('translations-value-ru').fill('я'.repeat(2001));
  await row(page, KEY).getByTestId('translations-save').click();
  await expect(page.getByTestId('translations-errors')).toContainText('Текст слишком длинный');
  expect(Number(dbQuery('SELECT COUNT(*) AS c FROM theme_strings')[0].c)).toBe(0);
});

test('translations: подстановка :name из исходной строки должна остаться', async ({ page }) => {
  const key = 'home.since';
  await loginAs(page, 'admin');
  await page.goto('/admin/translations?q=' + key);
  const r = row(page, key);
  await expect(r).toBeVisible();
  await r.getByTestId('translations-value-ru').fill('Без подстановки');
  await r.getByTestId('translations-save').click();
  await expect(page.getByTestId('translations-errors')).toContainText('подстановки');
});

test('translations: editor видит таблицу, но без сохранения (POST -> 403)', async ({ page }) => {
  await loginAs(page, 'editor');
  await page.goto('/admin/translations');
  await expect(page.getByTestId('translations-row').first()).toBeVisible();
  await expect(page.getByTestId('translations-save')).toHaveCount(0);
  const r = await page.request.post('/admin/translations', { form: { key: KEY, v_ru: 'x' }, maxRedirects: 0 });
  expect(r.status()).toBe(403);
});
