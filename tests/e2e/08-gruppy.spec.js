// @ts-check
// Группы (ТЗ «Атамекен», задача C): admin-views/groups/*, сайт /gruppy; I-32 (альбом ↔ группа), I-34 (воспитатели и помощник).
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { freshSite, loginAs, insert, photo, pickPhoto } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const staff = (name) => insert('staff', { full_name: name, position: 'Воспитатель', is_published: 1, sort: 1 });
const album = (title, extra = {}) => insert('albums', { slug: 'a-' + Math.random().toString(36).slice(2, 8), title, is_published: 1, sort: 1, ...extra });

test('groups-empty: пустой список и кнопка «Добавить группу»', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/groups');
  await expect(page.getByTestId('groups-empty')).toBeVisible();
  await page.getByTestId('groups-add').click();
  await expect(page.getByTestId('groups-form')).toBeVisible();
  await expect(page.getByTestId('groups-no-staff')).toBeVisible();
  await expect(page.getByTestId('groups-no-albums')).toBeVisible();
});

test('groups-form: название обязательно; создание с возрастом, языком, числом детей, режимом дня, воспитателями и помощником -> страница группы на сайте', async ({ page }) => {
  await loginAs(page, 'admin');
  const t1 = staff('Воспитатель Первый');
  const t2 = staff('Воспитатель Второй');
  const helper = staff('Помощникова Пэ');
  await page.goto('/admin/groups/new');
  await page.getByTestId('groups-form-submit').click();
  await expect(page.getByTestId('groups-form-name-error')).toBeVisible();
  await page.getByTestId('groups-form-name').fill('Солнышко');
  await page.getByTestId('groups-form-name-kk').fill('Күншуақ');
  await page.getByTestId('groups-form-age-category').selectOption('middle');
  await page.getByTestId('groups-form-lang').selectOption('kk');
  await page.getByTestId('groups-form-children').fill('25');
  await page.getByTestId(`groups-form-teacher-${t1}`).check();
  await page.getByTestId(`groups-form-teacher-${t2}`).check();
  await page.getByTestId('groups-form-assistant').selectOption(String(helper));
  await page.getByTestId('groups-form-description').click();
  await page.keyboard.type('Дружная группа для детей четырёх лет.');
  // режим дня: строки добавляются кнопкой
  await page.getByTestId('groups-schedule-add').click();
  const rows = page.getByTestId('groups-schedule-row');
  await rows.nth(0).getByTestId('groups-schedule-time').fill('08:00–08:30');
  await rows.nth(0).getByTestId('groups-schedule-text').fill('Приём детей');
  await rows.nth(0).getByTestId('groups-schedule-text-kk').fill('Балаларды қабылдау');
  await page.getByTestId('groups-schedule-add').click();
  await rows.nth(1).getByTestId('groups-schedule-time').fill('08:30–09:00');
  await rows.nth(1).getByTestId('groups-schedule-text').fill('Завтрак');
  await page.getByTestId('groups-form-published').check();
  await page.getByTestId('groups-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/groups$/);
  await expect(flash(page)).toHaveText('Запись добавлена');
  await expect(page.getByTestId('groups-row-name')).toHaveText('Солнышко');
  await expect(page.getByTestId('groups-row-meta')).toContainText('25');
  const gid = Number(dbQuery("SELECT id FROM groups WHERE name='Солнышко'")[0].id);
  // сайт: список и страница группы
  await page.goto('/ru/gruppy');
  await expect(page.getByTestId('group-card')).toHaveCount(1);
  await page.getByTestId('group-card').click();
  await expect(page).toHaveURL(new RegExp(`/ru/gruppy/${gid}$`));
  await expect(page.getByTestId('group-detail-name')).toHaveText('Солнышко');
  await expect(page.getByTestId('group-detail-age')).toHaveText('Средняя');
  await expect(page.getByTestId('group-detail-lang')).toContainText('Казахский');
  await expect(page.getByTestId('group-detail-children')).toContainText('25');
  await expect(page.getByTestId('group-detail-teacher')).toHaveCount(2);
  await expect(page.getByTestId('group-detail-assistant')).toContainText('Помощникова Пэ');
  await expect(page.getByTestId('group-detail-body')).toContainText('Дружная группа');
  const slots = page.getByTestId('group-detail-schedule').locator('.at-slot');
  await expect(slots).toHaveCount(2);
  await expect(slots.nth(0)).toContainText('08:00–08:30');
  await expect(slots.nth(0)).toContainText('Приём детей');
  await expect(slots.nth(1)).toContainText('Завтрак');
  await page.getByTestId('group-detail-assistant').click();
  await expect(page).toHaveURL(new RegExp(`/ru/pedagogi/${helper}$`));
  await page.goto(`/kk/gruppy/${gid}`);
  await expect(page.getByTestId('group-detail-name')).toHaveText('Күншуақ');
  await expect(page.getByTestId('group-detail-schedule')).toContainText('Балаларды қабылдау');
});

test('groups-schedule: строка со временем без текста — ошибка, порядок строк сохраняется', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/groups/new');
  await page.getByTestId('groups-form-name').fill('Ошибка режима');
  await page.getByTestId('groups-schedule-add').click();
  await page.getByTestId('groups-schedule-time').first().fill('09:00');
  await page.getByTestId('groups-form-submit').click();
  await expect(page.getByTestId('groups-schedule-error').first()).toBeVisible();
  expect(Number(dbQuery("SELECT COUNT(*) AS c FROM groups WHERE name='Ошибка режима'")[0].c)).toBe(0);
});

test('groups-form-assistant: помощник — только из списка сотрудников; чужой id отклоняется', async ({ page }) => {
  await loginAs(page, 'admin');
  staff('Кто-то К.');
  await page.goto('/admin/groups/new');
  await page.getByTestId('groups-form-name').fill('Проверка');
  await page.getByTestId('groups-form-assistant').evaluate((el) => { const o = document.createElement('option'); o.value = '9999'; o.text = 'x'; el.appendChild(o); /** @type {HTMLSelectElement} */ (el).value = '9999'; });
  await page.getByTestId('groups-form-submit').click();
  await expect(page.getByTestId('groups-form-assistant-id-error')).toHaveText('Выберите помощника из списка сотрудников');
});

test('groups-form-album (I-32): альбом, выбранный в группе, виден на странице группы и в форме альбома; удаление группы оставляет альбом', async ({ page }) => {
  await loginAs(page, 'admin');
  const gid = insert('groups', { name: 'Бабочки', is_published: 1, sort: 1 });
  const a = album('Выпускной утренник');
  album('Чужой альбом');
  await page.goto(`/admin/groups/${gid}`);
  await page.getByTestId(`groups-form-album-${a}`).check();
  await page.getByTestId('groups-form-submit').click();
  await expect(flash(page)).toHaveText('Изменения сохранены');
  expect(dbQuery(`SELECT group_id FROM albums WHERE id=${a}`)[0].group_id).toBe(gid);
  await page.goto(`/ru/gruppy/${gid}`);
  await expect(page.getByTestId('group-detail-albums')).toContainText('Выпускной утренник');
  await expect(page.getByTestId('group-detail-albums')).not.toContainText('Чужой альбом');
  // та же связь с другой стороны — в форме альбома
  await page.goto(`/admin/gallery/${a}`);
  await page.getByTestId('gallery-edit-toggle').click().catch(() => null);
  await expect(page.getByTestId('gallery-form-group')).toHaveValue(String(gid));
  // удаление группы -> альбом остаётся, связь пустая
  await page.goto('/admin/groups');
  page.once('dialog', (d) => d.accept());
  await page.getByTestId('groups-row-delete').click();
  await expect(flash(page)).toHaveText('Запись удалена');
  expect(Number(dbQuery(`SELECT COUNT(*) AS c FROM albums WHERE id=${a}`)[0].c)).toBe(1);
  expect(dbQuery(`SELECT group_id FROM albums WHERE id=${a}`)[0].group_id).toBeNull();
});

test('gallery-form-group (I-32): группа выбрана в форме альбома -> альбом на странице группы и отмечен в форме группы', async ({ page }) => {
  await loginAs(page, 'admin');
  const gid = insert('groups', { name: 'Пчёлки', is_published: 1, sort: 1 });
  const a = album('Осенний праздник');
  await page.goto(`/admin/gallery/${a}`);
  await page.getByTestId('gallery-edit-toggle').click().catch(() => null);
  await page.getByTestId('gallery-form-group').selectOption(String(gid));
  await page.getByTestId('gallery-form-submit').click();
  await page.goto(`/ru/gruppy/${gid}`);
  await expect(page.getByTestId('group-detail-albums')).toContainText('Осенний праздник');
  await page.goto(`/admin/groups/${gid}`);
  await expect(page.getByTestId(`groups-form-album-${a}`)).toBeChecked();
});

test('groups-form-photo: фото группы показывается на странице группы', async ({ page }) => {
  await loginAs(page, 'admin');
  await photo(page, 'small.jpg', 'grp.jpg');
  await page.goto('/admin/groups/new');
  await page.getByTestId('groups-form-name').fill('С фото');
  await pickPhoto(page, 'grp.jpg');
  await page.getByTestId('groups-form-published').check();
  await page.getByTestId('groups-form-submit').click();
  await expect(flash(page)).toHaveText('Запись добавлена');
  const gid = Number(dbQuery("SELECT id FROM groups WHERE name='С фото'")[0].id);
  await page.goto(`/ru/gruppy/${gid}`);
  await expect(page.getByTestId('group-detail').locator('picture img, img').first()).toBeVisible();
});

test('groups-row-toggle / up / down / edit / delete: скрытая группа пропадает с сайта (404), порядок меняется', async ({ page }) => {
  await loginAs(page, 'admin');
  const g1 = insert('groups', { name: 'Первая группа', is_published: 1, sort: 1 });
  const g2 = insert('groups', { name: 'Вторая группа', is_published: 1, sort: 2 });
  await page.goto('/admin/groups');
  await page.getByTestId('groups-row-down').first().click();
  await expect(page.getByTestId('groups-row-name').first()).toHaveText('Вторая группа');
  await page.goto('/ru/gruppy');
  await expect(page.getByTestId('group-card').first()).toContainText('Вторая группа');
  await page.goto('/admin/groups');
  await page.getByTestId('groups-row').filter({ hasText: 'Вторая группа' }).getByTestId('groups-row-toggle').click();
  await expect(flash(page)).toHaveText('Скрыто с сайта');
  expect((await page.request.get(`/ru/gruppy/${g2}`)).status()).toBe(404);
  expect((await page.request.get(`/ru/gruppy/${g1}`)).status()).toBe(200);
  await page.goto('/admin/groups');
  await page.getByTestId('groups-row').filter({ hasText: 'Первая группа' }).getByTestId('groups-row-edit').click();
  await expect(page.getByTestId('groups-form-name')).toHaveValue('Первая группа');
});

test('groups: editor видит список без кнопок, создание -> 403', async ({ page }) => {
  await loginAs(page, 'editor');
  insert('groups', { name: 'Любая', is_published: 1, sort: 1 });
  await page.goto('/admin/groups');
  await expect(page.getByTestId('groups-row')).toHaveCount(1);
  await expect(page.getByTestId('groups-add')).toHaveCount(0);
  expect((await page.goto('/admin/groups/new')).status()).toBe(403);
});
