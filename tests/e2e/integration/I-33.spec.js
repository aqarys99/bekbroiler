// @ts-check
// I-33: галерея обычной страницы (pages.album_id) -> фото на сайте; фото альбома страницы не удаляется из медиатеки.
const { test, expect } = require('@playwright/test');
const { dbQuery, execSql, trackPageErrors, expectNoPageErrors } = require('../helpers');
const { freshSite, loginAs, insert, photo } = require('../tz-helpers');
const { csrfOf } = require('../auth-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

test('I-33: альбом, выбранный в форме страницы, виден на сайте галереей; фото из него медиатека не даёт удалить', async ({ page }) => {
  await loginAs(page, 'admin');
  const m = await photo(page, 'small.jpg', 'page-photo.jpg');
  const a = insert('albums', { slug: 'a-page', title: 'Альбом страницы', is_published: 1, sort: 1 });
  execSql(`INSERT INTO album_media (album_id, media_id, sort) VALUES (${a}, ${m}, 1)`);
  await page.goto('/admin/pages/1');
  await page.getByTestId('pages-form-album').selectOption(String(a));
  await page.getByTestId('pages-form-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  expect(dbQuery('SELECT album_id FROM pages WHERE id=1')[0].album_id).toBe(a);
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-gallery')).toBeVisible();
  await expect(page.getByTestId('page-gallery-photo')).toHaveCount(1);
  // фото используется -> удаление из медиатеки запрещено (RESTRICT), файл остаётся
  const csrf = await csrfOf(page, '/admin/media');
  const r = await page.request.post(`/admin/media/${m}/delete`, { form: { _csrf: csrf }, maxRedirects: 0, headers: { Accept: 'application/json' } });
  expect([409, 422, 302, 403]).toContain(r.status());
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM media WHERE id=${m}`)[0].c)).toBe(1);
  // снятие альбома со страницы убирает галерею с сайта
  await page.goto('/admin/pages/1');
  await page.getByTestId('pages-form-album').selectOption('');
  await page.getByTestId('pages-form-submit').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  await page.goto('/ru/o-nas');
  await expect(page.getByTestId('page-gallery')).toHaveCount(0);
});
