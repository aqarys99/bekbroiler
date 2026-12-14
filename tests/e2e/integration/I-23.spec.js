// @ts-check
const { test, expect } = require('@playwright/test');
const { resetApp, login, execSql, trackPageErrors, expectNoPageErrors } = require('../helpers');
const { OWNER, EDITOR } = require('../auth-helpers');

// Полный обход ссылок и кнопок — в tests/e2e/crawl.spec.js. Здесь — состав меню по ролям (матрица app/Core/Permissions.php).


test.beforeEach(({ page }) => {
  resetApp({ installed: true, withEditor: true });
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d/ });
});
test.afterEach(() => expectNoPageErrors());

const menu = (page) => page.locator('nav.nav a.nav__item').evaluateAll((els) => els.map((e) => e.getAttribute('data-testid')));
const hrefs = (page) => page.locator('nav.nav a.nav__item').evaluateAll((els) => els.map((e) => e.getAttribute('href')));

test('I-23: в меню superadmin все разделы, включая резервные копии и журнал; каждая ссылка открывается', async ({ page }) => {
  await login(page, OWNER);
  const ids = await menu(page);
  for (const id of ['nav-dashboard', 'nav-home', 'nav-news', 'nav-documents', 'nav-gallery', 'nav-videos', 'nav-media', 'nav-pages', 'nav-staff', 'nav-groups',
    'nav-feedback', 'nav-menus', 'nav-translations', 'nav-settings', 'nav-users', 'nav-backups', 'nav-audit']) expect(ids, id).toContain(id);
  for (const h of await hrefs(page)) expect((await page.goto(h)).status(), h).toBe(200);
});

test('I-23: в меню admin нет резервных копий и журнала; остальные ссылки открываются', async ({ page }) => {
  await login(page, OWNER);
  execSql("UPDATE users SET role='admin' WHERE login='editor'");
  await page.context().clearCookies();
  await login(page, EDITOR);
  const ids = await menu(page);
  expect(ids).toContain('nav-users');
  expect(ids).toContain('nav-settings');
  expect(ids).toContain('nav-feedback');
  expect(ids).not.toContain('nav-backups');
  expect(ids).not.toContain('nav-audit');
  for (const h of await hrefs(page)) expect((await page.goto(h)).status(), h).toBe(200);
  for (const u of ['/admin/backups', '/admin/audit']) expect((await page.goto(u)).status(), u).toBe(403);
});

test('I-23: в меню editor нет пользователей, настроек, обращений, копий и журнала; остальные ссылки открываются', async ({ page }) => {
  await login(page, EDITOR);
  const ids = await menu(page);
  for (const id of ['nav-news', 'nav-gallery', 'nav-media', 'nav-documents', 'nav-staff']) expect(ids, id).toContain(id);
  for (const id of ['nav-users', 'nav-settings', 'nav-feedback', 'nav-backups', 'nav-audit']) expect(ids, id).not.toContain(id);
  const links = await hrefs(page);
  expect(links).toContain('/admin');
  for (const h of links) expect((await page.goto(h)).status(), h).toBe(200);
  for (const u of ['/admin/users', '/admin/settings', '/admin/feedback', '/admin/backups', '/admin/audit']) {
    expect((await page.goto(u)).status(), u).toBe(403);
    await expect(page.getByTestId('error-403')).toBeVisible();
  }
});
