// @ts-check
// I-35: главная из блоков: порядок и включённость блоков из админки, данные других разделов (новости, группы, педагоги) на главной.
const { test, expect } = require('@playwright/test');
const { trackPageErrors, expectNoPageErrors } = require('../helpers');
const { freshSite, loginAs, insert } = require('../tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

test('I-35: новость, группа и педагог из своих разделов появляются в блоках главной; скрытие блока в «Главной странице» убирает его', async ({ page }) => {
  insert('news', { slug: 'n-home', title: 'Новость на главную', status: 'published', published_at: '2026-10-01 10:00:00', author_id: 1 });
  insert('groups', { name: 'Группа Ромашка', is_published: 1, sort: 1 });
  insert('staff', { full_name: 'Иванова Анна Петровна', position: 'Воспитатель', is_published: 1, sort: 1 });
  await page.goto('/ru');
  await expect(page.getByTestId('home-news')).toContainText('Новость на главную');
  await expect(page.getByTestId('home-groups')).toContainText('Группа Ромашка');
  await expect(page.getByTestId('home-staff')).toContainText('Иванова Анна Петровна');
  await loginAs(page, 'admin');
  await page.goto('/admin/home');
  const row = page.getByTestId('home-row').and(page.locator('[data-key="staff"]'));
  await row.getByTestId('home-row-toggle').click();
  await expect(page.getByTestId('admin-flash')).toBeVisible();
  await page.goto('/ru');
  await expect(page.getByTestId('home-staff')).toHaveCount(0);
  await expect(page.getByTestId('home-news')).toBeVisible();
});

test('I-35: скрытый или неопубликованный материал на главную не попадает', async ({ page }) => {
  insert('news', { slug: 'n-draft', title: 'Черновик не виден', status: 'draft', published_at: '2026-10-01 10:00:00', author_id: 1 });
  insert('groups', { name: 'Скрытая группа', is_published: 0, sort: 1 });
  await page.goto('/ru');
  await expect(page.getByText('Черновик не виден')).toHaveCount(0);
  await expect(page.getByText('Скрытая группа')).toHaveCount(0);
});
