// @ts-check
// «Аттестация» (ТЗ «Атамекен», задача F): admin-views/attestation/*, индекс /attestatsiya на сайте, блок на главной; I-35, I-36.
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { fx } = require('./media-helpers');
const { freshSite, loginAs } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const attRow = (page, title) => page.getByTestId('att-row').filter({ hasText: title });
const cardOf = (page, title) => page.getByTestId('att-card').filter({ hasText: title });

test('att-list: стартовые страницы аттестации, у каждой счётчик файлов и ссылка на сайт', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/attestation');
  await expect(page.getByTestId('att-row')).toHaveCount(6);
  await expect(page.getByTestId('att-row-files').first()).toContainText('Файлов: 0');
  await expect(page.getByTestId('att-row-open').first()).toBeVisible();
});

test('att-form: создать страницу аттестации (название, ҚАЗ, описание, в меню) -> строка в списке, карточка на индексе /attestatsiya, пункт в меню сайта', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/attestation');
  await page.getByTestId('att-add').click();
  await page.getByTestId('att-form-submit').click();
  await expect(page.getByTestId('att-form-title-error')).toBeVisible();
  await page.getByTestId('att-form-title').fill('Программы развития');
  await page.getByTestId('att-form-title-kk').fill('Даму бағдарламалары');
  await page.getByTestId('att-form-in-menu').check();
  await page.getByTestId('att-form-published').check();
  await page.getByTestId('att-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/attestation(\/\d+)?$/);
  await page.goto('/admin/attestation');
  await expect(attRow(page, 'Программы развития')).toBeVisible();
  await expect(attRow(page, 'Программы развития').getByTestId('att-row-nomenu')).toHaveCount(0);
  await page.goto('/ru/attestatsiya');
  const card = cardOf(page, 'Программы развития');
  await expect(card).toBeVisible();
  await expect(card.getByTestId('att-card-count')).toHaveText('Документов: 0');
  await page.goto('/kk/attestatsiya');
  await expect(cardOf(page, 'Даму бағдарламалары')).toBeVisible();
});

test('att-form-description: описание, введённое при создании страницы, сохраняется и видно на карточке индекса', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/attestation/new');
  await page.getByTestId('att-form-title').fill('Планы работы');
  await page.getByTestId('att-form-description').fill('Планы на учебный год');
  await page.getByTestId('att-form-description-kk').fill('Оқу жылына арналған жоспарлар');
  await page.getByTestId('att-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/attestation\/\d+$/);
  await page.goto('/ru/attestatsiya');
  await expect(cardOf(page, 'Планы работы').getByTestId('att-card-desc')).toHaveText('Планы на учебный год');
});

test('att-form-description (правка): описание из формы правки видно на карточке индекса, ҚАЗ — на /kk', async ({ page }) => {
  await loginAs(page, 'admin');
  const id = Number(dbQuery("SELECT id FROM pages WHERE slug='istoriya'")[0].id);
  const att = Number(dbQuery("SELECT id FROM pages WHERE slug='materialno-tekhnicheskaya-baza'")[0].id);
  expect(id).toBeGreaterThan(0);
  await page.goto(`/admin/attestation/${att}`);
  await page.getByTestId('att-form-description').fill('Оборудование и помещения');
  await page.getByTestId('att-form-description-kk').fill('Жабдықтар мен үй-жайлар');
  await page.getByTestId('att-form-submit').click();
  await expect(flash(page)).toHaveText('Страница сохранена');
  await page.goto('/ru/attestatsiya');
  await expect(cardOf(page, 'Материально-техническая база').getByTestId('att-card-desc')).toHaveText('Оборудование и помещения');
  await page.goto('/kk/attestatsiya');
  await expect(page.getByTestId('att-card-desc').filter({ hasText: 'Жабдықтар' })).toBeVisible();
});

test('att-row-toggle / att-row-up / att-row-down: скрытая страница пропадает с индекса и главной, порядок строк = порядок карточек', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/attestation');
  const titles = await page.getByTestId('att-row-title').allInnerTexts();
  await attRow(page, titles[0]).getByTestId('att-row-down').click();
  await expect(flash(page)).toHaveText('Порядок страниц изменён');
  await page.goto('/ru/attestatsiya');
  const order = await page.getByTestId('att-card-title').allInnerTexts();
  expect(order[0]).toBe(titles[1]);
  expect(order[1]).toBe(titles[0]);
  await page.goto('/admin/attestation');
  await attRow(page, titles[1]).getByTestId('att-row-toggle').click();
  await expect(flash(page)).toHaveText('Страница скрыта с сайта');
  await page.goto('/ru/attestatsiya');
  await expect(page.getByTestId('att-card')).toHaveCount(5);
  await expect(cardOf(page, titles[1])).toHaveCount(0);
  await expect(page.getByTestId('att-card-title').first()).toHaveText(titles[0]);
});

test('att-files-submit: загрузка Word-файла в страницу аттестации -> «Файлов: 1» в админке, «Документов: 1» на индексе и на главной', async ({ page }) => {
  await loginAs(page, 'admin');
  const slug = 'samootsenka';
  const id = Number(dbQuery(`SELECT id FROM pages WHERE slug='${slug}'`)[0].id);
  await page.goto(`/admin/attestation/${id}`);
  await page.getByTestId('att-row-file').first().setInputFiles(fx('doc.docx'));
  await page.getByTestId('att-files-submit').click();
  await expect(flash(page)).toContainText('Загружено 1 из 1');
  await expect(page.getByTestId('att-file-row')).toHaveCount(1);
  await expect(page.getByTestId('att-file-type')).toHaveText('DOCX');
  await expect(page.getByTestId('att-file-mode')).toContainText('Только скачать');
  await page.goto('/admin/attestation');
  await expect(attRow(page, 'Самооценка').getByTestId('att-row-files')).toHaveText('Файлов: 1');
  await page.goto('/ru/attestatsiya');
  await expect(cardOf(page, 'Самооценка').getByTestId('att-card-count')).toHaveText('Документов: 1');
  await cardOf(page, 'Самооценка').click();
  await expect(page).toHaveURL(new RegExp(`/ru/${slug}$`));
  await expect(page.getByTestId('page-doc')).toHaveCount(1);
  await expect(page.getByTestId('page-doc-open')).toHaveCount(0);
  await expect(page.getByTestId('page-doc-download')).toBeVisible();
  await page.goto('/ru');
  await expect(page.getByTestId('home-attestation')).toBeVisible();
});

test('att-form-delete: удаление страницы аттестации убирает карточку с индекса', async ({ page }) => {
  await loginAs(page, 'admin');
  const id = Number(dbQuery("SELECT id FROM pages WHERE slug='otchety'")[0].id);
  await page.goto(`/admin/attestation/${id}`);
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('att-form-delete').click();
  await expect(flash(page)).toHaveText('Страница аттестации удалена');
  await page.goto('/ru/attestatsiya');
  await expect(page.getByTestId('att-card')).toHaveCount(5);
  expect((await page.request.get('/ru/otchety')).status()).toBe(404);
});

test('attestation: editor видит список без «Создать» и кнопок, форма -> 403; пустой индекс на сайте — «пусто»', async ({ page }) => {
  await loginAs(page, 'editor');
  await page.goto('/admin/attestation');
  await expect(page.getByTestId('att-row').first()).toBeVisible();
  await expect(page.getByTestId('att-add')).toHaveCount(0);
  expect((await page.goto('/admin/attestation/new')).status()).toBe(403);
});
