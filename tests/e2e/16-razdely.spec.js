// @ts-check
// «Разделы сайта» (settings-sections, только superadmin): выключенный раздел -> 404, нет в меню, карте сайта, меню админки. I-38.
const { test, expect } = require('@playwright/test');
const { trackPageErrors, expectNoPageErrors, dbQuery } = require('./helpers');
const { freshSite, loginAs, insert } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED|ERR_TUNNEL_CONNECTION_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const media = () => dbQuery('SELECT COALESCE(MAX(id),0) AS id FROM media')[0].id;
// ключ раздела -> [путь на сайте, ключ пункта меню сайта, функция наполнения]
const SECTIONS = {
  staff: ['/pedagogi', 'pedagogi', () => insert('staff', { full_name: 'Иванова Анна', position: 'Воспитатель', is_published: 1, sort: 1 })],
  groups: ['/gruppy', 'gruppy', () => insert('groups', { name: 'Ромашка', is_published: 1, sort: 1 })],
  news: ['/novosti', 'novosti', () => insert('news', { slug: 'n-1', title: 'Новость 1', status: 'published', published_at: '2026-10-01 10:00:00', author_id: 1 })],
  gallery: ['/fotogalereya', 'fotogalereya', () => insert('albums', { slug: 'a-1', title: 'Альбом', is_published: 1, sort: 1 })],
  videos: ['/video', 'video', () => insert('videos', { title: 'Видео', source: 'youtube', youtube_id: 'dQw4w9WgXcQ', is_published: 1, sort: 1 })],
  achievements: ['/dostizheniya', 'dostizheniya', () => insert('achievements', { year: 2026, title: 'Победа', is_published: 1, sort: 1 })],
  reviews: ['/otzyvy', 'otzyvy', () => insert('reviews', { author: 'Мама', text: 'Отлично', is_published: 1, sort: 1 })],
};

const toggleSection = async (page, key, on) => {
  await page.goto('/admin/settings');
  await page.getByTestId('settings-tab-look').click();
  const box = page.getByTestId(`settings-section-${key}`);
  if (on) await box.check(); else await box.uncheck();
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
};

for (const [key, [path, navKey, fill]] of Object.entries(SECTIONS)) {
  test(`settings-section-${key}: выключение -> /ru${path} и /kk${path} 404, нет в меню сайта, sitemap.xml и меню админки; включение возвращает (I-38)`, async ({ page }) => {
    fill();
    if (!['news', 'gallery', 'staff'].includes(key)) insert('menu_items', { menu: 'main', sort: 20, type: 'section', section_key: key });
    await loginAs(page, 'superadmin');
    expect((await page.goto('/ru' + path)).status()).toBe(200);
    await expect(page.getByTestId(`nav-${navKey}`)).toHaveCount(1);
    expect(await (await page.request.get('/sitemap.xml')).text()).toContain('/ru' + path);
    await page.goto('/admin');
    await expect(page.getByTestId(`nav-${key}`)).toHaveCount(1);

    await toggleSection(page, key, false);
    for (const l of ['ru', 'kk']) {
      expect((await page.goto(`/${l}${path}`)).status(), l).toBe(404);
      await expect(page.getByTestId('site-404')).toBeVisible();
    }
    await page.goto('/ru');
    await expect(page.getByTestId(`nav-${navKey}`)).toHaveCount(0);
    const map = await (await page.request.get('/sitemap.xml')).text();
    expect(map).not.toContain(`/ru${path}`);
    expect(map).not.toContain(`/kk${path}`);
    await page.goto('/admin');
    await expect(page.getByTestId(`nav-${key}`)).toHaveCount(0);

    await toggleSection(page, key, true);
    expect((await page.goto('/ru' + path)).status()).toBe(200);
    await expect(page.getByTestId(`nav-${navKey}`)).toHaveCount(1);
  });
}

test('settings-sections: у admin блока «Разделы сайта» нет, подмена в POST не выключает раздел', async ({ page }) => {
  insert('staff', { full_name: 'Иванова Анна', position: 'Воспитатель', is_published: 1, sort: 1 });
  await loginAs(page, 'admin');
  await page.goto('/admin/settings');
  await expect(page.getByTestId('settings-sections')).toHaveCount(0);
  await page.getByTestId('settings-tab-main').click();
  await page.getByTestId('settings-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  expect((await page.goto('/ru/pedagogi')).status()).toBe(200);
});

test('settings-section-news: выключенные новости скрыты и на главной (блок новостей), прямая ссылка на новость — 404', async ({ page }) => {
  insert('news', { slug: 'n-1', title: 'Новость про осень', status: 'published', published_at: '2026-10-01 10:00:00', author_id: 1 });
  await loginAs(page, 'superadmin');
  await page.goto('/ru');
  await expect(page.getByText('Новость про осень').first()).toBeVisible();
  await toggleSection(page, 'news', false);
  await page.goto('/ru');
  await expect(page.getByText('Новость про осень')).toHaveCount(0);
  expect((await page.goto('/ru/novosti/n-1')).status()).toBe(404);
});
