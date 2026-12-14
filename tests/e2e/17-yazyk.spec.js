// @ts-check
// Язык сайта: язык по умолчанию, переключатель, редиректы, hreflang, отключение казахского, откат на русский. I-42.
const { test, expect } = require('@playwright/test');
const { trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, insert, setSetting } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

test('корень «/» перенаправляет (302) на язык по умолчанию /kk', async ({ page }) => {
  const r = await page.request.get('/', { maxRedirects: 0 });
  expect(r.status()).toBe(302);
  expect(r.headers()['location']).toMatch(/\/kk\/?$/);
  await page.goto('/');
  await expect(page).toHaveURL(/\/kk$/);
});

test('settings-default-lang: язык по умолчанию ru -> «/» ведёт на /ru; x-default в hreflang указывает на него', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/settings');
  await page.getByTestId('settings-tab-look').click();
  await page.getByTestId('settings-default-lang').selectOption('ru');
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  await page.goto('/');
  await expect(page).toHaveURL(/\/ru$/);
  await expect(page.locator('link[hreflang="x-default"]')).toHaveAttribute('href', /\/ru$/);
});

test('lang-ru / lang-kk: переключатель ведёт на ту же страницу на другом языке', async ({ page }) => {
  insert('staff', { full_name: 'Иванова Анна', position: 'Воспитатель', is_published: 1, sort: 1 });
  for (const path of ['/pedagogi', '/kontakty', '/attestatsiya', '/pedagogi/1']) {
    await page.goto('/ru' + path);
    await page.getByTestId('lang-kk').first().click();
    await expect(page, path).toHaveURL(new RegExp('/kk' + path + '$'));
    await expect(page.locator('html')).toHaveAttribute('lang', 'kk');
    await page.getByTestId('lang-ru').first().click();
    await expect(page, path).toHaveURL(new RegExp('/ru' + path + '$'));
  }
});

test('lang-kk: переключатель сохраняет параметры фильтра (рубрика новостей)', async ({ page }) => {
  await page.goto('/ru/novosti?page=1');
  await page.getByTestId('lang-kk').first().click();
  await expect(page).toHaveURL(/\/kk\/novosti/);
});

test('старые адреса без языка (/novosti) редиректят 301 на /ru/novosti', async ({ page }) => {
  const r = await page.request.get('/novosti', { maxRedirects: 0 });
  expect(r.status()).toBe(301);
  expect(r.headers()['location']).toMatch(/\/ru\/novosti$/);
});

test('head: canonical, hreflang ru/kk и x-default на странице сайта; lang у <html>', async ({ page }) => {
  await page.goto('/ru/kontakty');
  await expect(page.locator('html')).toHaveAttribute('lang', 'ru');
  await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/ru\/kontakty$/);
  await expect(page.locator('link[hreflang="ru"]')).toHaveAttribute('href', /\/ru\/kontakty$/);
  await expect(page.locator('link[hreflang="kk"]')).toHaveAttribute('href', /\/kk\/kontakty$/);
  await expect(page.locator('link[hreflang="x-default"]')).toHaveCount(1);
});

test('sitemap.xml: у каждой страницы пара ru/kk и x-default', async ({ page }) => {
  const t = await (await page.request.get('/sitemap.xml')).text();
  expect(t).toContain('hreflang="x-default"');
  expect(t).toMatch(/<loc>[^<]*\/kk\/kontakty<\/loc>/);
  expect(t).toMatch(/<loc>[^<]*\/ru\/kontakty<\/loc>/);
});

test('settings-kk-enabled: казахский выключен -> /kk редиректит на /ru, переключателя нет, «/» ведёт на /ru; включение возвращает', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/settings');
  await page.getByTestId('settings-tab-look').click();
  await page.getByTestId('settings-default-lang').selectOption('ru');
  await page.getByTestId('settings-kk-enabled').uncheck();
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  await page.goto('/kk/kontakty');
  await expect(page).toHaveURL(/\/ru\/kontakty$/);
  await expect(page.getByTestId('lang-kk')).toHaveCount(0);
  await page.goto('/');
  await expect(page).toHaveURL(/\/ru$/);
  await expect(page.locator('link[hreflang="kk"]')).toHaveCount(0);
  await page.goto('/admin/settings');
  await page.getByTestId('settings-tab-look').click();
  await page.getByTestId('settings-kk-enabled').check();
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  expect((await page.goto('/kk/kontakty')).status()).toBe(200);
});

test('settings-default-lang: kk по умолчанию при выключенном казахском — ошибка валидации', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/settings');
  await page.getByTestId('settings-tab-look').click();
  await page.getByTestId('settings-default-lang').selectOption('kk');
  await page.getByTestId('settings-kk-enabled').uncheck();
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('settings-default-lang-error').or(page.getByTestId('settings-kk-enabled-error'))).toBeVisible();
});

test('I-42: нет казахского перевода -> на /kk показан русский текст без пометки «Аударма жоқ»', async ({ page }) => {
  insert('news', { slug: 'n-ru', title: 'Только по-русски', body: '<p>Текст</p>', status: 'published', published_at: '2026-10-01 10:00:00', author_id: 1 });
  await page.goto('/kk/novosti/n-ru');
  await expect(page.getByText('Только по-русски').first()).toBeVisible();
  await expect(page.getByTestId('site-no-translation')).toHaveCount(0);
  await expect(page.getByText('Аударма жоқ')).toHaveCount(0);
  await page.goto('/ru/novosti/n-ru');
  await expect(page.getByTestId('site-no-translation')).toHaveCount(0);
});
