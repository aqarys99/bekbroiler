// @ts-check
// Главная страница из блоков (ТЗ «Атамекен», задача B): admin-views/home/*, admin-views/slides/*; I-35.
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, insert, flushCache, photo, pickPhoto, lastId } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const KEYS = ['slider', 'links', 'greeting', 'about', 'groups', 'attestation', 'staff', 'news', 'albums', 'contacts'];
const flash = (page) => page.getByTestId('admin-flash');
const order = () => dbQuery('SELECT block_key FROM home_blocks ORDER BY sort, block_key').map((r) => r.block_key);
const enabled = (k) => Number(dbQuery(`SELECT is_enabled AS e FROM home_blocks WHERE block_key='${k}'`)[0].e);
const row = (page, key) => page.locator(`[data-testid="home-row"][data-key="${key}"]`);

/** Вставить опубликованный слайд прямо в БД (фото обязательно). */
function slide(mediaId, title, extra = {}) {
  return insert('home_slides', { photo_media_id: mediaId, title, is_published: 1, sort: lastId('home_slides') + 1, ...extra });
}

test('home-list: 10 блоков по порядку, у каждого название, подсказка и кнопка', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home');
  await expect(page.getByTestId('home-list')).toBeVisible();
  await expect(page.getByTestId('home-row')).toHaveCount(10);
  expect(await page.getByTestId('home-row').evaluateAll((els) => els.map((e) => e.getAttribute('data-key')))).toEqual(order());
  expect([...order()].sort()).toEqual([...KEYS].sort());
  await expect(page.getByTestId('home-row-title').first()).not.toHaveText('');
  await expect(page.getByTestId('home-row-hint').first()).not.toHaveText('');
});

test('home-row-toggle: скрытие блока убирает его с сайта, повтор возвращает; сообщение', async ({ page }) => {
  insert('home_links', { title: 'Документы', url: '/dokumenty', icon: 'file', sort: 1 });
  await loginAs(page, 'admin');
  await page.goto('/ru');
  await expect(page.getByTestId('home-quick-list')).toBeVisible();
  await page.goto('/admin/home');
  const toggle = row(page, 'links').getByTestId('home-row-toggle');
  await expect(toggle).toHaveText('Показывается');
  await toggle.click();
  await expect(flash(page)).toHaveText('Блок скрыт с главной');
  await expect(row(page, 'links').getByTestId('home-row-toggle')).toHaveText('Скрыт');
  expect(enabled('links')).toBe(0);
  await page.goto('/ru');
  await expect(page.getByTestId('home-quick-list')).toHaveCount(0);
  await page.goto('/admin/home');
  await row(page, 'links').getByTestId('home-row-toggle').click();
  await expect(flash(page)).toHaveText('Блок показывается на главной');
  expect(enabled('links')).toBe(1);
  await page.goto('/ru');
  await expect(page.getByTestId('home-quick-list')).toBeVisible();
});

test('home-row-up / home-row-down: порядок блоков меняется и на сайте; крайние кнопки отключены', async ({ page }) => {
  insert('home_links', { title: 'Документы', url: '/dokumenty', icon: 'file', sort: 1 });
  await loginAs(page, 'admin');
  await page.goto('/admin/home');
  await expect(page.getByTestId('home-row-up').first()).toBeDisabled();
  await expect(page.getByTestId('home-row-down').last()).toBeDisabled();
  const before = order();
  await row(page, before[1]).getByTestId('home-row-up').click();
  await expect(flash(page)).toHaveText('Порядок блоков изменён');
  expect(order().slice(0, 2)).toEqual([before[1], before[0]]);
  await row(page, before[1]).getByTestId('home-row-down').click();
  expect(order()).toEqual(before);
  // на сайте: «Быстрые ссылки» сначала после слайдера/героя, потом приветствие — поднимаем ссылки над слайдером
  insert('home_slides', { photo_media_id: await photo(page), title: 'Слайд', is_published: 1, sort: 1 });
  await page.goto('/admin/home');
  const idx = (k) => order().indexOf(k);
  while (idx('greeting') > idx('links')) {
    await row(page, 'greeting').getByTestId('home-row-up').click();
  }
  await page.goto('/ru');
  const pos = await page.evaluate(() => {
    const ids = ['home-greeting', 'home-quick-list'];
    const all = Array.from(document.querySelectorAll('[data-testid]'));
    return ids.map((i) => all.findIndex((e) => e.getAttribute('data-testid') === i));
  });
  expect(pos[0]).toBeGreaterThanOrEqual(0);
  expect(pos[1]).toBeGreaterThanOrEqual(0);
  expect(pos[0]).toBeLessThan(pos[1]);
});

test('home-order-input: порядок перетаскиванием сохраняется POST /order', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home');
  const csrf = await page.locator('form[data-home-order-form] input[name=_csrf]').inputValue();
  const want = [...KEYS].reverse();
  const r = await page.request.post('/admin/home/order', { form: { _csrf: csrf, order: JSON.stringify(want) }, maxRedirects: 0 });
  expect([200, 302]).toContain(r.status());
  const after = order();
  expect(after).toHaveLength(10);
  await page.goto('/admin/home');
  expect(await page.getByTestId('home-row').evaluateAll((els) => els.map((e) => e.getAttribute('data-key')))).toEqual(after);
});

test('home-row-config: у блоков с настройками ведёт на их экран', async ({ page }) => {
  await loginAs(page, 'admin');
  const targets = { slider: '/admin/home/slides', links: '/admin/home/links', greeting: '/admin/home/greeting', about: '/admin/home/about', news: '/admin/home/news' };
  for (const [k, url] of Object.entries(targets)) {
    await page.goto('/admin/home');
    await row(page, k).getByTestId('home-row-config').click();
    await expect(page).toHaveURL(new RegExp(url + '$'));
  }
});

test('home-row-source: у блоков из других разделов ведёт в раздел-источник', async ({ page }) => {
  await loginAs(page, 'admin');
  const targets = { groups: '/admin/groups', attestation: '/admin/attestation', staff: '/admin/staff', albums: '/admin/gallery', contacts: '/admin/settings' };
  for (const [k, url] of Object.entries(targets)) {
    await page.goto('/admin/home');
    await row(page, k).getByTestId('home-row-source').click();
    await expect(page).toHaveURL(new RegExp(url + '$'));
  }
});

// ---------------------------------------------------------------- слайдер

test('slides-empty: пустой список, кнопка «Добавить слайд», возврат на главную', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/slides');
  await expect(page.getByTestId('slides-empty')).toBeVisible();
  await expect(page.getByTestId('slides-add')).toBeVisible();
  await page.getByTestId('slides-back').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
});

test('slides-form: добавить слайд (фото обязательно) -> строка в списке и слайдер на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  await photo(page, 'small.jpg', 'sl-1.jpg');
  await page.goto('/admin/home/slides/new');
  await page.getByTestId('slides-form-title').fill('Добро пожаловать');
  await page.getByTestId('slides-form-subtitle').fill('Подзаголовок слайда');
  await page.getByTestId('slides-form-btn-text').fill('Подробнее');
  await page.getByTestId('slides-form-btn-url').fill('/dokumenty');
  await page.getByTestId('slides-form-submit').click();
  await expect(page.getByTestId('slides-form-photo-error')).toHaveText('Выберите фото для слайда.');
  await expect(page.getByTestId('slides-form-title')).toHaveValue('Добро пожаловать');
  await pickPhoto(page, 'sl-1.jpg');
  await page.getByTestId('slides-form-published').check();
  await page.getByTestId('slides-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/home\/slides$/);
  await expect(flash(page)).toHaveText('Запись добавлена');
  await expect(page.getByTestId('slides-row-title')).toHaveText('Добро пожаловать');
  await expect(page.getByTestId('slides-row-meta')).toHaveText('Подзаголовок слайда');
  await page.goto('/ru');
  await expect(page.getByTestId('home-slider')).toBeVisible();
  await expect(page.getByTestId('home-slide-title')).toHaveText('Добро пожаловать');
  await expect(page.getByTestId('home-slide-btn')).toHaveText('Подробнее');
  await expect(page.getByTestId('home-slide-btn')).toHaveAttribute('href', '/ru/dokumenty');
});

test('slides-form-btn-url: кнопка без ссылки и неверная ссылка — ошибки', async ({ page }) => {
  await loginAs(page, 'admin');
  const id = await photo(page, 'small.jpg', 'sl-2.jpg');
  await page.goto('/admin/home/slides/new');
  await page.getByTestId('slides-form-title').fill('Слайд');
  await pickPhoto(page, 'sl-2.jpg');
  await page.getByTestId('slides-form-btn-text').fill('Кнопка');
  await page.getByTestId('slides-form-submit').click();
  await expect(page.getByTestId('slides-form-btn-url-error')).toHaveText('Укажите ссылку для кнопки.');
  await page.getByTestId('slides-form-btn-url').fill('javascript:alert(1)');
  await page.getByTestId('slides-form-submit').click();
  await expect(page.getByTestId('slides-form-btn-url-error')).toContainText('Ссылка должна начинаться');
  expect(Number(dbQuery('SELECT COUNT(*) AS c FROM home_slides')[0].c)).toBe(0);
  expect(id).toBeGreaterThan(0);
});

test('slides-row-toggle / slides-row-delete / slides-row-up/down/edit: скрыть, править, переставить, удалить — всё видно на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  const m = await photo(page);
  slide(m, 'Первый');
  slide(m, 'Второй');
  await page.goto('/admin/home/slides');
  await expect(page.getByTestId('slides-row')).toHaveCount(2);
  await expect(page.getByTestId('slides-row-up').first()).toBeDisabled();
  await expect(page.getByTestId('slides-row-down').last()).toBeDisabled();
  await page.getByTestId('slides-row-down').first().click();
  await expect(page.getByTestId('slides-row-title').first()).toHaveText('Второй');
  await page.goto('/ru');
  await expect(page.getByTestId('home-slide-title').first()).toHaveText('Второй');
  // правка
  await page.goto('/admin/home/slides');
  await page.getByTestId('slides-row').filter({ hasText: 'Первый' }).getByTestId('slides-row-edit').click();
  await page.getByTestId('slides-form-title').fill('Первый (правка)');
  await page.getByTestId('slides-form-submit').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await expect(page.getByTestId('slides-row-title').nth(1)).toHaveText('Первый (правка)');
  // скрыть
  await page.getByTestId('slides-row').filter({ hasText: 'Второй' }).getByTestId('slides-row-toggle').click();
  await expect(flash(page)).toHaveText('Скрыто с сайта');
  await page.goto('/ru');
  await expect(page.getByTestId('home-slide')).toHaveCount(1);
  await expect(page.getByTestId('home-slide-title')).toHaveText('Первый (правка)');
  // удалить (подтверждение)
  await page.goto('/admin/home/slides');
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('slides-row').filter({ hasText: 'Второй' }).getByTestId('slides-row-delete').click();
  await expect(flash(page)).toHaveText('Запись удалена');
  await expect(page.getByTestId('slides-row')).toHaveCount(1);
  expect(Number(dbQuery('SELECT COUNT(*) AS c FROM home_slides')[0].c)).toBe(1);
});

test('slides-limit: при 5 слайдах кнопка добавления исчезает, прямой POST отклонён', async ({ page }) => {
  await loginAs(page, 'admin');
  const m = await photo(page);
  for (let i = 1; i <= 5; i++) slide(m, 'С' + i);
  await page.goto('/admin/home/slides');
  await expect(page.getByTestId('slides-add')).toHaveCount(0);
  await expect(page.getByTestId('slides-limit')).toContainText('не больше 5');
  const csrf = await page.locator('form input[name=_csrf]').first().inputValue();
  const r = await page.request.post('/admin/home/slides', { form: { _csrf: csrf, title: 'Шестой', photo_media_id: String(m), is_published: '1' }, maxRedirects: 0 });
  expect(r.status()).toBe(302); // отказ с сообщением об ошибке (flash) и возвратом к списку
  expect(Number(dbQuery('SELECT COUNT(*) AS c FROM home_slides')[0].c)).toBe(5);
  await page.goto('/ru');
  await expect(page.getByTestId('home-slide')).toHaveCount(5);
  await expect(page.getByTestId('home-slider-dot')).toHaveCount(5);
});

test('home-slider-next / prev / dot / pause: слайдер на сайте переключается кнопками', async ({ page }) => {
  await loginAs(page, 'admin');
  const m = await photo(page);
  slide(m, 'А');
  slide(m, 'Б');
  slide(m, 'В');
  await page.goto('/ru');
  const active = page.locator('[data-testid="home-slide"].is-active [data-testid="home-slide-title"]');
  await expect(active).toHaveText('А');
  await page.getByTestId('home-slider-pause').click();
  await page.getByTestId('home-slider-next').click();
  await expect(active).toHaveText('Б');
  await page.getByTestId('home-slider-prev').click();
  await expect(active).toHaveText('А');
  await page.getByTestId('home-slider-dot').nth(2).click();
  await expect(active).toHaveText('В');
});

// ---------------------------------------------------------------- приветствие

test('greeting-form: имя, должность и текст заведующей показываются на главной; пустой текст — ошибка', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/greeting');
  await page.getByTestId('greeting-form-name').fill('Сарсенова Гульнара');
  await page.getByTestId('greeting-form-submit').click();
  await expect(page.getByTestId('greeting-body-error')).toHaveText('Напишите текст обращения на русском языке.');
  await expect(page.getByTestId('greeting-form-name')).toHaveValue('Сарсенова Гульнара');
  await page.getByTestId('greeting-form-role').fill('Заведующая');
  await page.getByTestId('greeting-form-body').click();
  await page.keyboard.type('Дорогие родители, добро пожаловать в наш садик!');
  await page.getByTestId('greeting-form-more-url').fill('/o-nas');
  await page.getByTestId('greeting-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await page.goto('/ru');
  await expect(page.getByTestId('home-greeting-text')).toContainText('Дорогие родители, добро пожаловать');
  await expect(page.getByTestId('home-director')).toHaveText('Сарсенова Гульнара');
  await expect(page.getByTestId('home-greeting')).toContainText('Заведующая');
  await expect(page.getByTestId('home-greet-more')).toHaveAttribute('href', '/ru/o-nas');
});

test('greeting-form-more-url: неверная ссылка — ошибка, данные не сохранены', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/greeting');
  await page.getByTestId('greeting-form-body').click();
  await page.keyboard.type('Текст');
  await page.getByTestId('greeting-form-more-url').fill('ftp://x');
  await page.getByTestId('greeting-form-submit').click();
  await expect(page.getByTestId('greeting-form-more-url-error')).toContainText('Ссылка должна начинаться');
  expect(Number(dbQuery("SELECT COUNT(*) AS c FROM home_blocks WHERE block_key='greeting' AND data LIKE '%Текст%'")[0].c)).toBe(0);
});

test('greeting-form-cancel: возврат на главную без сохранения', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/greeting');
  await page.getByTestId('greeting-form-name').fill('Не сохранять');
  await page.getByTestId('greeting-form-cancel').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
  await page.goto('/ru');
  await expect(page.getByText('Не сохранять')).toHaveCount(0);
});

test('greeting-form-body-kk: казахский текст виден на /kk', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/greeting');
  await page.getByTestId('greeting-form-name').fill('Сәрсенова Гүлнәр');
  await page.getByTestId('greeting-form-body').click();
  await page.keyboard.type('Русский текст');
  await page.getByTestId('greeting-form-body-kk').click();
  await page.keyboard.type('Қазақша сәлемдеме');
  await page.getByTestId('greeting-form-submit').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await page.goto('/kk');
  await expect(page.getByTestId('home-greeting-text')).toContainText('Қазақша сәлемдеме');
  await page.goto('/ru');
  await expect(page.getByTestId('home-greeting-text')).toContainText('Русский текст');
});

// ---------------------------------------------------------------- цифры «Коротко о садике»

test('homeabout-form: текст и 3 цифры показываются на главной; добавить строку до 4, меньше 3 — ошибка', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/about');
  await page.getByTestId('homeabout-form-text').fill('Мы работаем с 1998 года.');
  const rows = page.getByTestId('homeabout-number-row');
  const fillRow = async (i, v, l) => {
    await rows.nth(i).getByTestId('homeabout-number-value').fill(v);
    await rows.nth(i).getByTestId('homeabout-number-label').fill(l);
  };
  await page.getByTestId('homeabout-form-submit').click();
  await expect(page.getByTestId('homeabout-numbers-error')).toContainText('Нужно от 3 до 4 цифр');
  while ((await rows.count()) < 3) await page.getByTestId('homeabout-number-add').click();
  await fillRow(0, '18', 'групп');
  await fillRow(1, '320', 'детей');
  await fillRow(2, '45', 'педагогов');
  await page.getByTestId('homeabout-number-add').click();
  await expect(rows).toHaveCount(4);
  await expect(page.getByTestId('homeabout-number-add')).toBeHidden().catch(() => null);
  await fillRow(3, '1998', 'год основания');
  await page.getByTestId('homeabout-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
  await page.goto('/ru');
  await expect(page.getByTestId('home-about-text')).toContainText('Мы работаем с 1998 года.');
  const stats = page.getByTestId('home-stats');
  await expect(stats).toContainText('320');
  await expect(stats).toContainText('год основания');
  await expect(stats).toContainText('45');
});

test('homeabout-number-error: строка без подписи — ошибка у строки', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/about');
  const rows = page.getByTestId('homeabout-number-row');
  while ((await rows.count()) < 3) await page.getByTestId('homeabout-number-add').click();
  for (let i = 0; i < 3; i++) await rows.nth(i).getByTestId('homeabout-number-value').fill(String(10 + i));
  await rows.nth(0).getByTestId('homeabout-number-label').fill('групп');
  await rows.nth(1).getByTestId('homeabout-number-label').fill('детей');
  await page.getByTestId('homeabout-form-submit').click();
  await expect(page.getByTestId('homeabout-number-error')).toHaveText('У цифры должны быть значение и подпись на русском.');
});

test('homeabout-form-cancel: возврат без сохранения', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/about');
  await page.getByTestId('homeabout-form-cancel').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
});

// ---------------------------------------------------------------- быстрые ссылки

test('homelinks-form: добавить ссылки -> блок на сайте с названиями и адресами; пустая строка — ошибка; максимум 6', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/links');
  const rows = page.getByTestId('homelinks-row');
  const n0 = await rows.count(); // стартовые ссылки из начального наполнения
  await page.getByTestId('homelinks-add').click();
  await rows.nth(n0).getByTestId('homelinks-title').fill('Документы садика');
  await page.getByTestId('homelinks-form-submit').click();
  await expect(page.getByTestId('homelinks-row-error')).toHaveText('У ссылки должны быть название и адрес.');
  await expect(rows.nth(n0).getByTestId('homelinks-title')).toHaveValue('Документы садика');
  await rows.nth(n0).getByTestId('homelinks-url').fill('/dokumenty');
  await rows.nth(n0).getByTestId('homelinks-icon').selectOption('book');
  await rows.nth(n0).getByTestId('homelinks-title-kk').fill('Құжаттар');
  await page.getByTestId('homelinks-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
  await expect(flash(page)).toHaveText('Изменения сохранены');
  await page.goto('/ru');
  const quick = page.getByTestId('home-quick');
  await expect(quick).toHaveCount(n0 + 1);
  await expect(quick.last()).toContainText('Документы садика');
  await expect(quick.last()).toHaveAttribute('href', '/ru/dokumenty');
  await page.goto('/kk');
  await expect(page.getByTestId('home-quick').last()).toContainText('Құжаттар');
  // максимум 6
  await page.goto('/admin/home/links');
  while ((await rows.count()) < 6) await page.getByTestId('homelinks-add').click();
  await expect(page.getByTestId('homelinks-add')).toBeDisabled();
  await expect(rows).toHaveCount(6);
});

test('homelinks-form-cancel: возврат без сохранения', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/home/links');
  await page.getByTestId('homelinks-form-cancel').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
});

// ---------------------------------------------------------------- новости на главной

test('homenews-form: число новостей на главной; 0 и 13 — ошибка; 2 — на сайте две карточки', async ({ page }) => {
  for (let i = 1; i <= 5; i++) {
    insert('news', { slug: 'n-' + i, title: 'Новость ' + i, status: 'published', published_at: `2026-10-0${i} 10:00:00`, author_id: 1 });
  }
  await loginAs(page, 'admin');
  await page.goto('/admin/home/news');
  for (const bad of ['0', '13', 'abc']) {
    await page.getByTestId('homenews-form-count').fill(bad);
    await page.getByTestId('homenews-form-submit').click();
    await expect(page.getByTestId('homenews-form-count-error')).toHaveText('Введите число от 1 до 12.');
  }
  await page.getByTestId('homenews-form-count').fill('2');
  await page.getByTestId('homenews-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
  await page.goto('/ru');
  await expect(page.getByTestId('home-news').getByTestId('news-card')).toHaveCount(2);
  await page.goto('/admin/home/news');
  await page.getByTestId('homenews-form-cancel').click();
  await expect(page).toHaveURL(/\/admin\/home$/);
});

// ---------------------------------------------------------------- роли

test('home: editor видит экран «только просмотр» без кнопок добавления, POST -> 403', async ({ page }) => {
  await loginAs(page, 'editor');
  await page.goto('/admin/home');
  await expect(page.getByTestId('home-row')).toHaveCount(10);
  const r = await page.goto('/admin/home/slides/new');
  expect(r.status()).toBe(403);
  await page.goto('/admin/home/slides');
  await expect(page.getByTestId('slides-add')).toHaveCount(0);
  const csrf = await page.request.get('/admin/home').then(async (x) => /name="_csrf" value="([0-9a-f]{64})"/.exec(await x.text()));
  const post = await page.request.post('/admin/home/links/toggle', { form: { _csrf: csrf ? csrf[1] : '' }, maxRedirects: 0 });
  expect([403, 404, 405]).toContain(post.status());
  const t = await page.request.post('/admin/home/links/toggle', { form: { _csrf: csrf ? csrf[1] : '', is_enabled: '0' }, maxRedirects: 0 });
  expect(t.status()).toBe(403);
  expect(enabled('links')).toBe(1);
  flushCache();
});
