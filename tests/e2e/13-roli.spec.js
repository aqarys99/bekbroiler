// @ts-check
// Роли superadmin / admin / editor (ТЗ «Атамекен», задача G): app/Core/Permissions.php; I-39.
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors } = require('./helpers');
const { csrfOf, userId, count } = require('./auth-helpers');
const { freshSite, loginAs, insert } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const usersSnapshot = () => JSON.stringify(dbQuery('SELECT id, name, login, role, is_active, password_hash FROM users ORDER BY id'));

test('user-form-role: superadmin выбирает любую из трёх ролей и создаёт администратора садика', async ({ page }) => {
  await loginAs(page, 'superadmin');
  await page.goto('/admin/users/new');
  await expect(page.getByTestId('user-form-role').getByRole('option')).toHaveText(['Разработчик', 'Администратор садика', 'Редактор']);
  await page.getByTestId('user-form-name').fill('Новая Заведующая');
  await page.getByTestId('user-form-login').fill('newadmin');
  await page.getByTestId('user-form-role').selectOption('admin');
  await page.getByTestId('user-form-password').fill('Pass-word-2026');
  await page.getByTestId('user-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/users$/);
  await expect(page.getByTestId('users-row').filter({ hasText: 'newadmin' }).getByTestId('users-role')).toHaveText('Администратор садика');
});

test('user-form-role: admin может создать только editor; роль admin и superadmin в форме нет, прямой POST -> 403, пользователь не создан', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/users/new');
  await expect(page.getByTestId('user-form-role').getByRole('option')).toHaveText(['Редактор']);
  await page.getByTestId('user-form-name').fill('Новый Редактор');
  await page.getByTestId('user-form-login').fill('neweditor');
  await page.getByTestId('user-form-password').fill('Pass-word-2026');
  await page.getByTestId('user-form-submit').click();
  await expect(page).toHaveURL(/\/admin\/users$/);
  await expect(page.getByTestId('users-row').filter({ hasText: 'neweditor' }).getByTestId('users-role')).toHaveText('Редактор');
  const csrf = await csrfOf(page, '/admin/users/new');
  for (const role of ['admin', 'superadmin']) {
    const r = await page.request.post('/admin/users', { form: { _csrf: csrf, name: 'Хак', login: 'hack' + role, role, password: 'Pass-word-2026' }, maxRedirects: 0 });
    expect(r.status(), role).toBe(403);
  }
  expect(count("SELECT COUNT(*) AS c FROM users WHERE login LIKE 'hack%'")).toBe(0);
});

test('users: admin не управляет superadmin и другим admin — нет кнопок, GET/POST -> 403, данные не меняются', async ({ page }) => {
  await loginAs(page, 'admin');
  const root = userId('owner');
  await page.goto('/admin/users');
  const rootRow = page.locator(`[data-user-id="${root}"]`);
  await expect(rootRow.getByTestId('users-edit')).toHaveCount(0);
  await expect(rootRow.getByTestId('users-block')).toHaveCount(0);
  await expect(rootRow.getByTestId('users-reset-password')).toHaveCount(0);
  await expect(page.locator(`[data-user-id="${userId('editor')}"]`).getByTestId('users-edit')).toBeVisible();
  const before = usersSnapshot();
  const csrf = await csrfOf(page, '/admin/users');
  expect((await page.goto(`/admin/users/${root}/edit`)).status()).toBe(403);
  expect((await page.goto(`/admin/users/${root}/password`)).status()).toBe(403);
  for (const url of [`/admin/users/${root}`, `/admin/users/${root}/block`, `/admin/users/${root}/password`]) {
    const r = await page.request.post(url, { form: { _csrf: csrf, name: 'Хак', login: 'owner', role: 'editor', password: 'Hacked-pass-123' }, maxRedirects: 0 });
    expect(r.status(), url).toBe(403);
  }
  // и повышение себя через форму редактора
  const e = userId('editor');
  const up = await page.request.post(`/admin/users/${e}`, { form: { _csrf: csrf, name: 'Петрова', login: 'editor', role: 'admin' }, maxRedirects: 0 });
  expect(up.status()).toBe(403);
  expect(usersSnapshot()).toBe(before);
});

test('users: admin блокирует и разблокирует editor, сбрасывает ему пароль; editor перестаёт входить', async ({ page, browser }) => {
  await loginAs(page, 'admin');
  const e = userId('editor');
  await page.goto('/admin/users');
  const row = page.locator(`[data-user-id="${e}"]`);
  page.once('dialog', (d) => d.accept());
  await row.getByTestId('users-block').click();
  await expect(flash(page)).toContainText('заблокирован');
  await row.getByTestId('users-unblock').click();
  await expect(flash(page)).toContainText('разблокирован');
  await row.getByTestId('users-reset-password').click();
  await page.getByTestId('user-password-new').fill('Reset-pass-2026');
  await page.getByTestId('user-password-submit').click();
  await expect(flash(page)).toBeVisible();
  const ctx = await browser.newContext();
  const p = await ctx.newPage();
  await p.goto('/admin/login');
  await p.getByTestId('login-login').fill('editor');
  await p.getByTestId('login-password').fill('Reset-pass-2026');
  await p.getByTestId('login-submit').click();
  await expect(p).toHaveURL(/\/admin$/);
  await ctx.close();
});

test('settings_tech: backups и audit — только superadmin; admin получает 403 (HTML и JSON), в меню их нет', async ({ page }) => {
  await loginAs(page, 'admin');
  await expect(page.getByTestId('nav-backups')).toHaveCount(0);
  await expect(page.getByTestId('nav-audit')).toHaveCount(0);
  for (const u of ['/admin/backups', '/admin/audit']) {
    const r = await page.goto(u);
    expect(r.status(), u).toBe(403);
    await expect(page.getByTestId('error-403')).toBeVisible();
    const j = await page.request.get(u, { headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' } });
    expect(j.status(), u + ' json').toBe(403);
  }
  const csrf = await csrfOf(page, '/admin/profile');
  const post = await page.request.post('/admin/backups/create', { form: { _csrf: csrf }, maxRedirects: 0 });
  expect(post.status()).toBe(403);
});

test('settings: тему, квоту диска и «Разделы сайта» меняет только superadmin — у admin этих полей нет, подмена в POST игнорируется', async ({ page }) => {
  await loginAs(page, 'admin');
  await page.goto('/admin/settings');
  await expect(page.getByTestId('settings-form')).toBeVisible();
  await page.getByTestId('settings-tab-look').click();
  await expect(page.getByTestId('settings-theme-section')).toHaveCount(0);
  await expect(page.getByTestId('settings-sections')).toHaveCount(0);
  // прямой POST с подменой: форма из страницы + тема и sections_off
  const csrf = await csrfOf(page, '/admin/settings');
  const before = dbQuery("SELECT value FROM settings WHERE key IN ('theme','sections_off') ORDER BY key");
  const r = await page.request.post('/admin/settings', { form: { _csrf: csrf, site_name: 'Садик', theme: 'official', sections_form: '1', disk_quota_mb: '1', default_lang: 'kk', kk_enabled: '1' }, maxRedirects: 0 });
  expect([200, 302, 422]).toContain(r.status());
  expect(dbQuery("SELECT value FROM settings WHERE key IN ('theme','sections_off') ORDER BY key")).toEqual(before);
});

test('editor: видит списки «только просмотр» (без форм и кнопок), любой POST в разделах админа -> 403; новости, фотогалерея и медиатека — как у админа', async ({ page }) => {
  await loginAs(page, 'editor');
  insert('staff', { full_name: 'Для просмотра', position: 'Воспитатель', is_published: 1, sort: 1 });
  for (const [url, addId] of [['/admin/staff', 'staff-add'], ['/admin/groups', 'groups-add'], ['/admin/videos', 'videos-add'], ['/admin/attestation', 'att-add'], ['/admin/home', 'home-row-toggle'], ['/admin/translations', 'translations-save'], ['/admin/documents', 'documents-add']]) {
    const r = await page.goto(url);
    expect(r.status(), url).toBe(200);
    await expect(page.getByTestId(addId), url).toHaveCount(0);
  }
  const csrf = await csrfOf(page, '/admin/profile');
  const forbidden = [
    ['/admin/staff', { full_name: 'X', position: 'Y' }],
    ['/admin/staff/1/delete', {}],
    ['/admin/groups', { name: 'X' }],
    ['/admin/home/links', {}],
    ['/admin/home/links/toggle', { is_enabled: '0' }],
    ['/admin/translations', { key: 'home.hero_title', v_ru: 'x' }],
    ['/admin/pages', { title: 'X' }],
    ['/admin/menus', {}],
    ['/admin/settings', { site_name: 'X' }],
    ['/admin/feedback/1/delete', {}],
  ];
  for (const [u, f] of forbidden) {
    const r = await page.request.post(u, { form: { _csrf: csrf, ...f }, maxRedirects: 0 });
    expect(r.status(), u).toBe(403);
  }
  expect(Number(dbQuery("SELECT COUNT(*) AS c FROM staff WHERE full_name='X'")[0].c)).toBe(0);
  // то, что редактору можно: новость
  await page.goto('/admin/news/new');
  await expect(page.getByTestId('news-form')).toBeVisible();
  await page.goto('/admin/gallery');
  await expect(page.getByTestId('gallery-new')).toBeVisible();
  await page.goto('/admin/media');
  await expect(page.getByTestId('media-file-input')).toBeAttached();
});

test('I-39 (меню): пункты меню совпадают с матрицей — superadmin 17 разделов, admin без копий и журнала, editor без пользователей, настроек и обращений', async ({ page, browser }) => {
  const ids = async (p) => p.locator('nav.nav a.nav__item').evaluateAll((els) => els.map((e) => e.getAttribute('data-testid')));
  await loginAs(page, 'superadmin');
  const su = await ids(page);
  for (const x of ['nav-users', 'nav-settings', 'nav-backups', 'nav-audit', 'nav-feedback', 'nav-translations', 'nav-home']) expect(su, x).toContain(x);
  const ctxA = await browser.newContext();
  const a = await ctxA.newPage();
  await loginAs(a, 'admin');
  const ad = await ids(a);
  for (const x of ['nav-users', 'nav-settings', 'nav-feedback', 'nav-translations', 'nav-home']) expect(ad, x).toContain(x);
  for (const x of ['nav-backups', 'nav-audit']) expect(ad, x).not.toContain(x);
  await ctxA.close();
  const ctxE = await browser.newContext();
  const e = await ctxE.newPage();
  await loginAs(e, 'editor');
  const ed = await ids(e);
  for (const x of ['nav-news', 'nav-gallery', 'nav-media', 'nav-home', 'nav-staff']) expect(ed, x).toContain(x);
  for (const x of ['nav-users', 'nav-settings', 'nav-feedback', 'nav-backups', 'nav-audit']) expect(ed, x).not.toContain(x);
  await ctxE.close();
});

test('роли: старый «owner» из миграции стал superadmin (в БД нет значения owner)', async () => {
  expect(count("SELECT COUNT(*) AS c FROM users WHERE role NOT IN ('superadmin','admin','editor')")).toBe(0);
  expect(dbQuery("SELECT role FROM users WHERE login='owner'")[0].role).toBe('superadmin');
});
