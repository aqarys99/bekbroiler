// @ts-check
// Педагоги (ТЗ «Атамекен», задача C): admin-views/staff/*, сайт /pedagogi; I-34 (группа ↔ педагог).
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, insert } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const staff = (name, extra = {}) => insert('staff', { full_name: name, position: 'Воспитатель', is_published: 1, sort: Number(dbQuery('SELECT COALESCE(MAX(sort),0)+1 AS s FROM staff')[0].s), ...extra });

test('staff-empty: пустой список и кнопка «Добавить»', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/staff');
  await expect(page.getByTestId('staff-empty')).toBeVisible();
  await expect(page.getByTestId('staff-add')).toBeVisible();
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-list')).toHaveCount(0);
});

test('staff-form: обязательные ФИО и должность — ошибки; создание с категорией, стажем, курсами, наградами -> карточка на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/staff');
  await page.getByTestId('staff-add').click();
  await page.getByTestId('staff-form-submit').click();
  await expect(page.getByTestId('staff-form-name-error')).toBeVisible();
  await expect(page.getByTestId('staff-form-position-error')).toBeVisible();
  await page.getByTestId('staff-form-name').fill('Ахметова Айгерим Сериковна');
  await page.getByTestId('staff-form-name-kk').fill('Ахметова Айгерім Серікқызы');
  await page.getByTestId('staff-form-position').fill('Воспитатель');
  await page.getByTestId('staff-form-position-kk').fill('Тәрбиеші');
  await page.getByTestId('staff-form-category').selectOption('moderator');
  await page.getByTestId('staff-form-education').fill('Высшее педагогическое');
  await page.getByTestId('staff-form-experience-total').fill('12');
  await page.getByTestId('staff-form-experience').fill('9');
  await page.getByTestId('staff-form-courses').fill('Курс по ФГОС\nКурс по инклюзии');
  await page.getByTestId('staff-form-awards').fill('Грамота акимата');
  await page.getByTestId('staff-form-published').check();
  await page.getByTestId('staff-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/staff$/);
  await expect(flash(page)).toHaveText('Запись добавлена');
  await expect(page.getByTestId('staff-row-name')).toHaveText('Ахметова Айгерим Сериковна');
  await page.goto('/ru/pedagogi');
  const card = page.getByTestId('staff-card');
  await expect(card).toHaveCount(1);
  await expect(card).toContainText('Ахметова Айгерим Сериковна');
  await card.click();
  await expect(page.getByTestId('staff-detail-name')).toHaveText('Ахметова Айгерим Сериковна');
  await expect(page.getByTestId('staff-detail-position')).toHaveText('Воспитатель');
  await expect(page.getByTestId('staff-detail-category')).toHaveText('Педагог-модератор');
  await expect(page.getByTestId('staff-detail-exp-total')).toContainText('12');
  await expect(page.getByTestId('staff-detail-exp')).toContainText('9');
  await expect(page.getByTestId('staff-detail-education')).toHaveText('Высшее педагогическое');
  await expect(page.getByTestId('staff-detail-courses').locator('li')).toHaveText(['Курс по ФГОС', 'Курс по инклюзии']);
  await expect(page.getByTestId('staff-detail-awards')).toContainText('Грамота акимата');
  await page.goto('/kk/pedagogi');
  await expect(page.getByTestId('staff-card')).toContainText('Ахметова Айгерім Серікқызы');
});

test('staff-form-category: неизвестная категория отклоняется', async ({ page }) => {
  await loginAs(page, 'admin');
  const id = staff('Тест Тестович');
  await page.goto(`/admin/staff/${id}`);
  await page.getByTestId('staff-form-category').evaluate((el) => { const o = document.createElement('option'); o.value = 'genius'; o.text = 'x'; el.appendChild(o); /** @type {HTMLSelectElement} */ (el).value = 'genius'; });
  await page.getByTestId('staff-form-submit').click();
  await expect(page.getByTestId('staff-form-category-error')).toHaveText('Выберите категорию из списка');
});

test('staff-form-leader: «Руководство» — отдельный блок над педагогами на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  staff('Сарсенова Гульнара', { position: 'Заведующая', is_leader: 1 });
  const t = staff('Иванова Мария');
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-leaders-title')).toBeVisible();
  await expect(page.getByTestId('staff-leaders')).toContainText('Сарсенова Гульнара');
  await expect(page.getByTestId('staff-list')).toContainText('Иванова Мария');
  await expect(page.getByTestId('staff-list')).not.toContainText('Сарсенова Гульнара');
  // через форму: отметить второго руководителем
  await page.goto(`/admin/staff/${t}`);
  await page.getByTestId('staff-form-leader').check();
  await page.getByTestId('staff-form-submit').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  expect(Number(dbQuery(`SELECT is_leader AS l FROM staff WHERE id=${t}`)[0].l)).toBe(1);
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-leaders').getByTestId('staff-card')).toHaveCount(2);
  await expect(page.getByTestId('staff-teachers-title')).toHaveCount(0);
});

test('staff-filter: фильтр по должности и категории на сайте, сброс, пустой результат', async ({ page }) => {
  staff('Ахметова А.', { position: 'Воспитатель', category: 'moderator' });
  staff('Бекова Б.', { position: 'Логопед', category: 'expert' });
  staff('Жумабаева Ж.', { position: 'Воспитатель', category: 'expert' });
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-card')).toHaveCount(3);
  await page.getByTestId('staff-filter-position').selectOption('Воспитатель');
  await page.getByTestId('staff-filter-apply').click();
  await expect(page.getByTestId('staff-card')).toHaveCount(2);
  await page.getByTestId('staff-filter-category').selectOption('expert');
  await page.getByTestId('staff-filter-apply').click();
  await expect(page.getByTestId('staff-card')).toHaveCount(1);
  await expect(page.getByTestId('staff-card')).toContainText('Жумабаева Ж.');
  await page.getByTestId('staff-filter-reset').click();
  await expect(page).toHaveURL(/\/ru\/pedagogi$/);
  await expect(page.getByTestId('staff-card')).toHaveCount(3);
  // мусорное значение игнорируется
  await page.goto('/ru/pedagogi?position=%3Cscript%3E&category=zzz');
  await expect(page.getByTestId('staff-card')).toHaveCount(3);
});

test('staff-row-toggle / staff-row-up / staff-row-down / staff-row-edit / staff-row-delete: скрытие, порядок, правка и удаление отражаются на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  staff('Первая П.');
  staff('Вторая В.');
  await page.goto('/admin/staff');
  await expect(page.getByTestId('staff-row')).toHaveCount(2);
  await page.getByTestId('staff-row-down').first().click();
  await expect(page.getByTestId('staff-row-name').first()).toHaveText('Вторая В.');
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-card').first()).toContainText('Вторая В.');
  await page.goto('/admin/staff');
  await page.getByTestId('staff-row').filter({ hasText: 'Вторая' }).getByTestId('staff-row-toggle').click();
  await expect(flash(page)).toHaveText('Скрыто с сайта');
  await page.goto('/ru/pedagogi');
  await expect(page.getByTestId('staff-card')).toHaveCount(1);
  await page.goto('/admin/staff');
  await page.getByTestId('staff-row').filter({ hasText: 'Первая' }).getByTestId('staff-row-edit').click();
  await page.getByTestId('staff-form-position').fill('Музыкальный руководитель');
  await page.getByTestId('staff-form-submit').click();
  await expect(page.getByTestId('staff-row').filter({ hasText: 'Первая' }).getByTestId('staff-row-meta')).toContainText('Музыкальный руководитель');
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('staff-row').filter({ hasText: 'Первая' }).getByTestId('staff-row-delete').click();
  await expect(flash(page)).toHaveText('Запись удалена');
  await expect(page.getByTestId('staff-row')).toHaveCount(1);
});

test('staff-detail-group (I-34): группа, выбранная в форме педагога, видна в карточке и в списке воспитателей группы; удаление педагога снимает связь', async ({ page }) => {
  await loginAs(page, 'admin');
  const gid = insert('groups', { name: 'Ромашка', is_published: 1, sort: 1 });
  const sid = staff('Нурлан Н.');
  await page.goto(`/admin/staff/${sid}`);
  await page.getByTestId('staff-form-group').selectOption(String(gid));
  await page.getByTestId('staff-form-submit').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM group_teachers WHERE group_id=${gid} AND staff_id=${sid}`)[0].c)).toBe(1);
  await page.goto(`/ru/pedagogi/${sid}`);
  await expect(page.getByTestId('staff-detail-group')).toHaveText('Ромашка');
  await page.getByTestId('staff-detail-group').click();
  await expect(page).toHaveURL(new RegExp(`/ru/gruppy/${gid}$`));
  await expect(page.getByTestId('group-detail-teacher')).toContainText('Нурлан Н.');
  await page.goto(`/admin/groups/${gid}`);
  await expect(page.getByTestId(`groups-form-teacher-${sid}`)).toBeChecked();
  // удаление педагога убирает его из группы
  await page.goto('/admin/staff');
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('staff-row-delete').click();
  await expect(flash(page)).toHaveText('Запись удалена');
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM group_teachers WHERE group_id=${gid}`)[0].c)).toBe(0);
  await page.goto(`/ru/gruppy/${gid}`);
  await expect(page.getByTestId('group-detail-teacher')).toHaveCount(0);
});

test('staff: скрытый педагог недоступен на сайте (404 карточки)', async ({ page }) => {
  const id = staff('Скрытая С.', { is_published: 0 });
  const r = await page.goto(`/ru/pedagogi/${id}`);
  expect(r.status()).toBe(404);
  await expect(page.getByTestId('site-404')).toBeVisible();
});

test('staff: editor видит список без кнопок, форма добавления -> 403', async ({ page }) => {
  await loginAs(page, 'editor');
  staff('Чья-то Ч.');
  await page.goto('/admin/staff');
  await expect(page.getByTestId('staff-row')).toHaveCount(1);
  await expect(page.getByTestId('staff-add')).toHaveCount(0);
  await expect(page.getByTestId('staff-row-delete')).toHaveCount(0);
  expect((await page.goto('/admin/staff/new')).status()).toBe(403);
});
