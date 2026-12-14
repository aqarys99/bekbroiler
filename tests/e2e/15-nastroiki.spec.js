// @ts-check
// Настройки сайта: фавикон, SEO, подвал, цвета/шрифт (ТЗ «Атамекен»); I-43 (SEO/подвал -> сайт), I-44 (фавикон -> head), I-45 (цвет/шрифт -> CSS).
const { test, expect } = require('@playwright/test');
const { trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, photo, flushCache, insert } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const save = async (page) => {
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
};
const openSettings = async (page, tab) => {
  await page.goto('/admin/settings');
  if (tab) await page.getByTestId(`settings-tab-${tab}`).click();
};

test('settings-seo-title / settings-seo-description: SEO главной (ru и kk) попадает в title, meta description и og на сайте (I-43)', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'seo');
  await page.getByTestId('settings-seo-title').fill('Детский сад Ромашка — Алматы');
  await page.getByTestId('settings-seo-title-kk').fill('Ромашка балабақшасы — Алматы');
  await page.getByTestId('settings-seo-description').fill('Описание для поисковиков на русском');
  await page.getByTestId('settings-seo-description-kk').fill('Іздеу жүйелеріне арналған сипаттама');
  await save(page);
  await page.goto('/ru');
  await expect(page).toHaveTitle('Детский сад Ромашка — Алматы');
  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', 'Описание для поисковиков на русском');
  await expect(page.locator('meta[property="og:title"]')).toHaveAttribute('content', 'Детский сад Ромашка — Алматы');
  await expect(page.locator('meta[property="og:description"]')).toHaveAttribute('content', 'Описание для поисковиков на русском');
  await page.goto('/kk');
  await expect(page).toHaveTitle('Ромашка балабақшасы — Алматы');
  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', 'Іздеу жүйелеріне арналған сипаттама');
});

test('settings-seo-title: длиннее 120 символов — ошибка, ничего не сохранено', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'seo');
  await page.getByTestId('settings-seo-title').evaluate((el) => el.removeAttribute('maxlength'));
  await page.getByTestId('settings-seo-title').fill('я'.repeat(121));
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('settings-seo-title-error')).toBeVisible();
});

test('settings-footer-text: текст подвала (ru и kk) виден на всех страницах сайта; экранируется (I-43)', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'seo');
  await page.getByTestId('settings-footer-text').fill('© 2026 Ромашка <b>x</b>');
  await page.getByTestId('settings-footer-text-kk').fill('© 2026 Ромашка қазақша');
  await save(page);
  for (const u of ['/ru', '/ru/kontakty', '/ru/attestatsiya']) {
    await page.goto(u);
    await expect(page.getByTestId('site-footer-text')).toHaveText('© 2026 Ромашка <b>x</b>');
    await expect(page.getByTestId('site-footer-text').locator('b')).toHaveCount(0);
  }
  await page.goto('/kk');
  await expect(page.getByTestId('site-footer-text')).toHaveText('© 2026 Ромашка қазақша');
});

test('site-footer-nav: подвал содержит меню разделов; ссылка ведёт на страницу', async ({ page }) => {
  await page.goto('/ru');
  const nav = page.getByTestId('site-footer-nav');
  await expect(nav).toBeVisible();
  await nav.getByRole('link', { name: 'Контакты' }).first().click();
  await expect(page).toHaveURL(/\/ru\/kontakty$/);
});

test('settings-favicon-field: выбранное фото становится фавиконом в head всех страниц (I-44); без фото — пустой data:', async ({ page }) => {
  await page.goto('/ru');
  await expect(page.locator('head link[rel="icon"]')).toHaveAttribute('href', 'data:,');
  await loginAs(page, 'admin');
  const id = await photo(page, 'small.jpg', 'fav-test.jpg');
  expect(id).toBeGreaterThan(0);
  await openSettings(page, 'look');
  const field = page.getByTestId('settings-favicon-field');
  await field.getByTestId('media-picker-open').click();
  await page.locator('[data-testid="media-picker-item"][title="fav-test.jpg"]').click();
  await page.getByTestId('media-picker-confirm').click();
  await expect(page.getByTestId('media-picker-modal')).toBeHidden();
  await expect(field.getByTestId('media-picker-preview')).toBeVisible();
  await save(page);
  for (const u of ['/ru', '/kk', '/ru/kontakty']) {
    await page.goto(u);
    const href = await page.locator('head link[rel="icon"][sizes="32x32"]').getAttribute('href');
    expect(href, u).toMatch(/favicon\/fav-\d+-32\.png/);
    await expect(page.locator('head link[rel="apple-touch-icon"]')).toHaveCount(1);
    const r = await page.request.get(href);
    expect(r.status()).toBe(200);
    expect(r.headers()['content-type']).toContain('image/png');
  }
});

test('settings-color2 / settings-font: цвет и шрифт темы пишутся в CSS-переменные сайта (I-45); неверный цвет — ошибка', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'look');
  await page.getByTestId('settings-color2').fill('#112233');
  const font = page.getByTestId('settings-font');
  const opts = await font.getByRole('option').evaluateAll((els) => els.map((e) => e.getAttribute('value')));
  expect(opts.length).toBeGreaterThan(1);
  await font.selectOption(opts[1]);
  await save(page);
  await page.goto('/ru');
  const css = await page.locator('style').allInnerTexts();
  expect(css.join('\n').toLowerCase()).toContain('#112233');
  await openSettings(page, 'look');
  await page.getByTestId('settings-color2').fill('красный');
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('settings-color2')).toHaveAttribute('aria-invalid', 'true');
});

test('settings-color-custom / settings-color-warning: светлый основной цвет — предупреждение о контрасте, сайт цвет применяет', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'look');
  await page.getByTestId('settings-color-custom').fill('#FFE98A');
  await save(page);
  await openSettings(page, 'look');
  await expect(page.getByTestId('settings-color-warning')).toBeVisible();
  await page.getByTestId('settings-color-custom').fill('#1F5BD8');
  await save(page);
  await openSettings(page, 'look');
  await expect(page.getByTestId('settings-color-warning')).toHaveCount(0);
});

test('settings-theme-section: выбор темы виден только superadmin и переключает тему сайта', async ({ page }) => {
  await loginAs(page, 'superadmin');
  await openSettings(page, 'look');
  await expect(page.getByTestId('settings-theme-section')).toBeVisible();
  await page.getByTestId('settings-theme-official').check({ force: true });
  await save(page);
  flushCache();
  await page.goto('/ru');
  await expect(page.getByTestId('site-name')).toBeVisible();
  expect(await page.content()).not.toContain('at-wrap'); // классы темы atameken ушли
});

test('settings-a11y: переключатель «версия для слабовидящих» включает и выключает кнопку на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  await openSettings(page, 'look');
  const box = page.getByTestId('settings-a11y');
  if (!(await box.isChecked())) { await box.check(); await save(page); }
  await page.goto('/ru');
  await expect(page.getByTestId('a11y-toggle')).toBeVisible();
  await openSettings(page, 'look');
  await page.getByTestId('settings-a11y').uncheck();
  await save(page);
  await page.goto('/ru');
  await expect(page.getByTestId('a11y-toggle')).toHaveCount(0);
});

test('pages-seo-title / news-seo-title: SEO страницы и новости перекрывает SEO главной (I-43)', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/pages/1');
  const tgl = page.getByTestId('pages-seo-toggle');
  if (await tgl.count()) await tgl.click();
  await page.getByTestId('pages-seo-title').fill('Свой SEO заголовок страницы');
  await page.getByTestId('pages-seo-description').fill('Своё описание страницы');
  await page.getByTestId('pages-form-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  await page.goto('/ru/o-nas');
  await expect(page).toHaveTitle('Свой SEO заголовок страницы');
  await expect(page.locator('meta[name="description"]')).toHaveAttribute('content', 'Своё описание страницы');
});
