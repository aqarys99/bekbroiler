// @ts-check
// Новости по ТЗ «Атамекен» (задача E): рубрики и фильтр, ссылка на видео, альбом ↔ новость, лимит фото в альбоме; I-31.
const { test, expect } = require('@playwright/test');
const { dbQuery, execSql, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, insert, lastId, flushCache, photo } = require('./tz-helpers');
const { csrfOf } = require('./auth-helpers');
const { openNew, fillRu, flash, encode } = require('./news-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const rubricRow = (page, name) => page.getByTestId('rubric-row').filter({ has: page.locator(`input[value="${name}"]`) });
const album = (title, extra = {}) => insert('albums', { slug: 'a-' + Math.random().toString(36).slice(2, 8), title, is_published: 1, sort: 1, ...extra });
const slugOf = (id) => dbQuery(`SELECT slug FROM news WHERE id=${id}`)[0].slug;
const news = (title, extra = {}) => insert('news', { slug: 'n-' + Math.random().toString(36).slice(2, 8), title, status: 'published', published_at: '2026-10-01 10:00:00', author_id: 1, ...extra });

// ---------------------------------------------------------------- рубрики

test('rubric-list: стартовые рубрики, кнопка «К новостям» и ссылка из формы новости', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/news/rubrics');
  await expect(page.getByTestId('rubric-row')).toHaveCount(3);
  await page.getByTestId('rubric-back').click();
  await expect(page).toHaveURL(/\/admin\/news$/);
  await page.goto('/admin/news/new');
  await page.getByTestId('news-rubrics-manage').click();
  await expect(page).toHaveURL(/\/admin\/news\/rubrics$/);
});

test('rubric-add: добавить рубрику; пустое название и дубль — ошибки', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/news/rubrics');
  await page.getByTestId('rubric-add').click();
  await expect(page.getByTestId('rubric-error')).toHaveText('Введите название рубрики');
  await page.getByTestId('rubric-name').fill('Конкурсы');
  await page.getByTestId('rubric-name-kk').fill('Байқаулар');
  await page.getByTestId('rubric-add').click();
  await expect(flash(page)).toHaveText('Рубрика добавлена');
  await expect(rubricRow(page, 'Конкурсы')).toBeVisible();
  await page.getByTestId('rubric-name').fill('конкурсы');
  await page.getByTestId('rubric-add').click();
  await expect(page.getByTestId('rubric-error')).toHaveText('Такая рубрика уже есть');
  await page.getByTestId('rubric-name').fill('я'.repeat(60));
  await page.getByTestId('rubric-name').evaluate((el) => el.removeAttribute('maxlength'));
  await page.getByTestId('rubric-name').fill('я'.repeat(61));
  await page.getByTestId('rubric-add').click();
  await expect(page.getByTestId('rubric-error')).toContainText('Не больше');
});

test('rubric-save / rubric-row-name: переименование рубрики видно в форме новости и на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  const rid = Number(dbQuery('SELECT id FROM news_rubrics ORDER BY sort, id LIMIT 1')[0].id);
  const nid = news('Новость с рубрикой', { rubric_id: rid });
  await page.goto('/admin/news/rubrics');
  const row = page.locator(`[data-testid="rubric-row"][data-rubric-id="${rid}"]`);
  await row.getByTestId('rubric-row-name').fill('Переименованная');
  await row.getByTestId('rubric-row-name-kk').fill('Қайта аталған');
  await row.getByTestId('rubric-save').click();
  await expect(flash(page)).toHaveText('Рубрика сохранена');
  await expect(row.getByTestId('rubric-row-count')).toHaveText('Новостей: 1');
  await page.goto('/ru/novosti');
  await expect(page.getByTestId('news-card-rubric')).toHaveText('Переименованная');
  await page.goto('/kk/novosti');
  await expect(page.getByTestId('news-card-rubric')).toHaveText('Қайта аталған');
  expect(nid).toBeGreaterThan(0);
});

test('rubric-delete: рубрика с новостями не удаляется (кнопка отключена, прямой POST отклонён); пустая удаляется', async ({ page }) => {
  await loginAs(page, 'admin');
  const rid = Number(dbQuery('SELECT id FROM news_rubrics ORDER BY sort, id LIMIT 1')[0].id);
  news('Привязанная', { rubric_id: rid });
  await page.goto('/admin/news/rubrics');
  const used = page.locator(`[data-testid="rubric-row"][data-rubric-id="${rid}"]`);
  await expect(used.getByTestId('rubric-delete')).toBeDisabled();
  const csrf = await csrfOf(page, '/admin/news/rubrics');
  const r = await page.request.post(`/admin/news/rubrics/${rid}/delete`, { form: { _csrf: csrf }, maxRedirects: 0 });
  expect([302, 422]).toContain(r.status());
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM news_rubrics WHERE id=${rid}`)[0].c)).toBe(1);
  // пустая рубрика
  await page.getByTestId('rubric-name').fill('Пустая');
  await page.getByTestId('rubric-add').click();
  await expect(flash(page)).toHaveText('Рубрика добавлена');
  page.once('dialog', (d) => d.accept());
  await rubricRow(page, 'Пустая').getByTestId('rubric-delete').click();
  await expect(flash(page)).toHaveText('Рубрика удалена');
  await expect(rubricRow(page, 'Пустая')).toHaveCount(0);
});

test('news-rubric: рубрика выбирается в форме новости и показывается карточкой; фильтр на сайте /novosti?rubric=', async ({ page }) => {
  await loginAs(page, 'admin');
  const r = dbQuery('SELECT id, name FROM news_rubrics ORDER BY sort, id');
  await openNew(page);
  await fillRu(page, { title: 'Праздник осени', body: 'Текст' });
  await page.getByTestId('news-rubric').selectOption(String(r[0].id));
  await page.getByTestId('news-submit').click();
  await expect(page).toHaveURL(/\/admin\/news$/);
  news('Объявление без рубрики');
  news('Другая рубрика', { rubric_id: Number(r[1].id) });
  flushCache();
  await page.goto('/ru/novosti');
  await expect(page.getByTestId('news-card')).toHaveCount(3);
  await expect(page.getByTestId('news-rubrics')).toBeVisible();
  await page.getByTestId('news-rubric-filter').filter({ hasText: String(r[0].name) }).click();
  await expect(page).toHaveURL(new RegExp(`rubric=${r[0].id}`));
  await expect(page.getByTestId('news-card')).toHaveCount(1);
  await expect(page.getByTestId('news-card')).toContainText('Праздник осени');
  await page.getByTestId('news-card-rubric').click();
  await expect(page.getByTestId('news-card')).toHaveCount(1);
  await page.getByTestId('news-rubric-all').click();
  await expect(page.getByTestId('news-card')).toHaveCount(3);
  // несуществующая рубрика: фильтр игнорируется, 200 без ошибки
  const resp = await page.goto('/ru/novosti?rubric=99999');
  expect(resp.status()).toBe(200);
  await expect(page.getByTestId('news-card')).toHaveCount(3);
});

test('news-rubric: на странице новости показана рубрика ссылкой на фильтр', async ({ page }) => {
  const r = dbQuery('SELECT id, name FROM news_rubrics ORDER BY sort, id LIMIT 1')[0];
  const id = news('С рубрикой', { rubric_id: Number(r.id) });
  await page.goto(`/ru/novosti/${slugOf(id)}`);
  await expect(page.getByTestId('news-rubric')).toHaveText(String(r.name));
  await page.getByTestId('news-rubric').click();
  await expect(page).toHaveURL(new RegExp(`rubric=${r.id}`));
});

// ---------------------------------------------------------------- видео-ссылка

test('news-video-url: ссылка на YouTube — плеер на странице новости; Instagram — кнопка-ссылка; чужая ссылка — ошибка', async ({ page }) => {
  await loginAs(page, 'admin');
  await openNew(page);
  await fillRu(page, { title: 'Новость с видео', body: 'Текст' });
  await page.getByTestId('news-video-url').fill('https://example.com/video');
  await page.getByTestId('news-submit').click();
  await expect(page.getByText('Укажите ссылку на ролик YouTube или публикацию Instagram').first()).toBeVisible();
  expect(Number(dbQuery("SELECT COUNT(*) AS c FROM news WHERE title='Новость с видео'")[0].c)).toBe(0);
  await page.getByTestId('news-video-url').fill('https://youtu.be/dQw4w9WgXcQ');
  await page.getByTestId('news-submit').click();
  await expect(page).toHaveURL(/\/admin\/news$/);
  const id = Number(dbQuery("SELECT id FROM news WHERE title='Новость с видео'")[0].id);
  await page.goto(`/ru/novosti/${slugOf(id)}`);
  await expect(page.getByTestId('news-video')).toBeVisible();
  // Instagram
  await page.goto(`/admin/news/${id}/edit`);
  await page.getByTestId('news-video-url').fill('https://www.instagram.com/p/ABC123xyz/');
  await page.getByTestId('news-submit').click();
  await expect(page).toHaveURL(/\/admin\/news$/);
  await page.goto(`/ru/novosti/${slugOf(id)}`);
  const link = page.getByTestId('news-video-instagram');
  await expect(link).toHaveAttribute('href', 'https://www.instagram.com/p/ABC123xyz/');
  await expect(link).toHaveAttribute('rel', /noopener/);
  // очистка ссылки убирает блок
  await page.goto(`/admin/news/${id}/edit`);
  await page.getByTestId('news-video-url').fill('');
  await page.getByTestId('news-submit').click();
  await page.goto(`/ru/novosti/${slugOf(id)}`);
  await expect(page.getByTestId('news-video')).toHaveCount(0);
});

// ---------------------------------------------------------------- альбом <-> новость (I-31)

test('news-album (I-31): альбом, отмеченный в форме новости, виден на странице новости и выбран в форме альбома', async ({ page }) => {
  await loginAs(page, 'admin');
  const a = album('Утренник 8 марта');
  album('Чужой альбом');
  await openNew(page);
  await fillRu(page, { title: 'Праздник мам', body: 'Текст новости' });
  await page.getByTestId(`news-album-${a}`).check();
  await page.getByTestId('news-submit').click();
  await expect(page).toHaveURL(/\/admin\/news$/);
  const nid = Number(dbQuery("SELECT id FROM news WHERE title='Праздник мам'")[0].id);
  expect(dbQuery(`SELECT news_id FROM albums WHERE id=${a}`)[0].news_id).toBe(nid);
  await page.goto(`/ru/novosti/${slugOf(nid)}`);
  await expect(page.getByTestId('news-albums')).toContainText('Утренник 8 марта');
  await expect(page.getByTestId('news-albums')).not.toContainText('Чужой альбом');
  await page.goto(`/admin/gallery/${a}`);
  await expect(page.getByTestId('gallery-form-news')).toHaveValue(String(nid));
  // удаление новости не удаляет альбом
  await page.goto('/admin/news');
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('news-row').filter({ hasText: 'Праздник мам' }).getByTestId('news-row-delete').click();
  await expect(page.getByTestId('news-row').filter({ hasText: 'Праздник мам' })).toHaveCount(0);
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM albums WHERE id=${a}`)[0].c)).toBe(1);
  expect(dbQuery(`SELECT news_id FROM albums WHERE id=${a}`)[0].news_id).toBeNull();
});

test('gallery-form-news (I-31): новость выбрана в форме альбома -> альбом на странице новости, галочка в форме новости', async ({ page }) => {
  await loginAs(page, 'admin');
  const nid = news('Новость для альбома');
  const a = album('Фото к новости');
  await page.goto(`/admin/gallery/${a}`);
  await page.getByTestId('gallery-edit-toggle').click().catch(() => null);
  await page.getByTestId('gallery-form-news').selectOption(String(nid));
  await page.getByTestId('gallery-form-submit').click();
  await page.goto(`/ru/novosti/${slugOf(nid)}`);
  await expect(page.getByTestId('news-albums')).toContainText('Фото к новости');
  await page.goto(`/admin/news/${nid}/edit`);
  await expect(page.getByTestId(`news-album-${a}`)).toBeChecked();
  // скрытый альбом на сайте не показывается
  await page.goto('/admin/gallery');
  execSql(`UPDATE albums SET is_published=0 WHERE id=${a}`);
  flushCache();
  await page.goto(`/ru/novosti/${slugOf(nid)}`);
  await expect(page.getByTestId('news-albums')).toHaveCount(0);
});

// ---------------------------------------------------------------- лимит фото в альбоме

test('gallery limit (I-31): в альбоме не больше 100 фото — сообщение, лишние не добавляются', async ({ page }) => {
  await loginAs(page, 'admin');
  const a = album('Огромный альбом');
  const extra = await photo(page, 'small.jpg', 'extra.jpg');
  // 99 служебных медиа и 99 связей прямо в БД (лимит константа Album::MAX_PHOTOS = 100, подменить нельзя), плюс ещё одно реальное фото
  execSql(`INSERT INTO media (type, original_name, path, mime, size, status) WITH RECURSIVE c(i) AS (SELECT 1 UNION ALL SELECT i+1 FROM c WHERE i < 99)
    SELECT 'image', 'fill-' || i || '.jpg', 'images/fill/' || i || '.jpg', 'image/jpeg', 1, 'ready' FROM c`);
  const first = Number(dbQuery("SELECT MIN(id) AS m FROM media WHERE original_name LIKE 'fill-%'")[0].m);
  execSql(`INSERT INTO album_media (album_id, media_id, sort) SELECT ${a}, id, id FROM media WHERE original_name LIKE 'fill-%'`);
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM album_media WHERE album_id=${a}`)[0].c)).toBe(99);
  const real = await photo(page, 'small2.jpg', 'extra2.jpg');
  const csrf = await csrfOf(page, `/admin/gallery/${a}`);
  // добавляем два фото при одном свободном месте
  const post = (ids) => page.request.post(`/admin/gallery/${a}/photos`, {
    data: encode({ _csrf: csrf, media_ids: ids }), headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, maxRedirects: 0,
  });
  const r = await post([extra, real]);
  expect(r.status()).toBe(302);
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM album_media WHERE album_id=${a}`)[0].c)).toBe(100);
  await page.goto(`/admin/gallery/${a}`);
  await expect(page.getByTestId('admin-flash')).toContainText('не больше 100 фото');
  await expect(page.getByTestId('gallery-photos-title')).toContainText('100');
  // ещё одно — уже нет места
  const r2 = await post([real]);
  expect(r2.status()).toBe(302);
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM album_media WHERE album_id=${a}`)[0].c)).toBe(100);
  expect(first).toBeGreaterThan(0);
  expect(lastId('media')).toBeGreaterThan(100);
});
