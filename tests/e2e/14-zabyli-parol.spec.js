// @ts-check
// «Забыли пароль?» и сброс по токену (I-40). Токен берём из БД (письмо в тестах не читаем).
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors, execSql } = require('./helpers');
const { freshSite, loginAs, makeResetToken, USERS } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const ask = async (page, email) => {
  await page.goto('/admin/forgot');
  await page.getByTestId('forgot-email').fill(email);
  await page.getByTestId('forgot-submit').click();
};

test('forgot-form: известный и неизвестный email получают один и тот же ответ forgot-sent', async ({ page }) => {
  execSql("UPDATE users SET email='admin@example.test' WHERE login='aliya'");
  await ask(page, 'admin@example.test');
  await expect(page.getByTestId('forgot-sent')).toBeVisible();
  const known = (await page.getByTestId('forgot-sent').innerText()).trim();
  await ask(page, 'nobody@example.test');
  await expect(page.getByTestId('forgot-sent')).toBeVisible();
  expect((await page.getByTestId('forgot-sent').innerText()).trim()).toBe(known);
  expect(page.url()).toMatch(/\/admin\/forgot$/);
});

test('forgot-email: пустой и неверный email — ошибка у поля, ответа forgot-sent нет', async ({ page }) => {
  await ask(page, '');
  await expect(page.getByTestId('forgot-form').locator('.field__error')).toBeVisible();
  await expect(page.getByTestId('forgot-sent')).toHaveCount(0);
  await ask(page, 'не-почта');
  await expect(page.getByTestId('forgot-form').locator('.field__error')).toBeVisible();
});

test('forgot-back: ссылка возвращает на страницу входа', async ({ page }) => {
  await page.goto('/admin/forgot');
  await page.getByTestId('forgot-back').click();
  await expect(page).toHaveURL(/\/admin\/login$/);
});

test('reset-form: по токену задаётся новый пароль, вход со старым закрыт, с новым открыт', async ({ page }) => {
  const token = makeResetToken('editor');
  await page.goto(`/admin/reset/${token}`);
  await page.getByTestId('reset-password').fill('Brand-new-pass-2026');
  await page.getByTestId('reset-password-confirm').fill('Brand-new-pass-2026');
  await page.getByTestId('reset-submit').click();
  await expect(page).toHaveURL(/\/admin\/login/);
  await page.getByTestId('login-login').fill(USERS.editor.login);
  await page.getByTestId('login-password').fill(USERS.editor.password);
  await page.getByTestId('login-submit').click();
  await expect(page.getByTestId('login-error')).toBeVisible();
  await page.getByTestId('login-password').fill('Brand-new-pass-2026');
  await page.getByTestId('login-submit').click();
  await expect(page).toHaveURL(/\/admin$/);
});

test('reset-form: слабый пароль и несовпадение подтверждения — ошибки, токен остаётся рабочим', async ({ page }) => {
  const token = makeResetToken('editor');
  await page.goto(`/admin/reset/${token}`);
  await page.getByTestId('reset-password').fill('123');
  await page.getByTestId('reset-password-confirm').fill('123');
  await page.getByTestId('reset-submit').click();
  await expect(page.getByTestId('reset-form')).toBeVisible();
  await expect(page.getByTestId('reset-form').locator('.field__error, [role="alert"]').first()).toBeVisible();
  await page.getByTestId('reset-password').fill('Brand-new-pass-2026');
  await page.getByTestId('reset-password-confirm').fill('Other-pass-2026');
  await page.getByTestId('reset-submit').click();
  await expect(page.getByTestId('reset-form')).toBeVisible();
  await expect(page.getByTestId('reset-invalid')).toHaveCount(0);
});

test('reset-invalid: токен одноразовый — повторное открытие после сброса показывает ошибку и ссылку reset-again', async ({ page }) => {
  const token = makeResetToken('editor');
  await page.goto(`/admin/reset/${token}`);
  await page.getByTestId('reset-password').fill('Brand-new-pass-2026');
  await page.getByTestId('reset-password-confirm').fill('Brand-new-pass-2026');
  await page.getByTestId('reset-submit').click();
  await expect(page).toHaveURL(/\/admin\/login/);
  await page.goto(`/admin/reset/${token}`);
  await expect(page.getByTestId('reset-invalid')).toBeVisible();
  await expect(page.getByTestId('reset-form')).toHaveCount(0);
  await page.getByTestId('reset-again').click();
  await expect(page).toHaveURL(/\/admin\/forgot$/);
});

test('reset-invalid: просроченный и выдуманный токены не принимаются', async ({ page }) => {
  const old = makeResetToken('editor', { expiresInSec: -60 });
  await page.goto(`/admin/reset/${old}`);
  await expect(page.getByTestId('reset-invalid')).toBeVisible();
  await page.goto('/admin/reset/' + 'a'.repeat(48));
  await expect(page.getByTestId('reset-invalid')).toBeVisible();
  const before = dbQuery("SELECT password_hash FROM users WHERE login='editor'")[0].password_hash;
  // POST на просроченный токен пароль не меняет
  const r = await page.request.post(`/admin/reset/${old}`, { form: { new_password: 'Hacked-pass-2026', new_password_confirm: 'Hacked-pass-2026' }, maxRedirects: 0 });
  expect([302, 400, 403, 410, 419, 422]).toContain(r.status());
  expect(dbQuery("SELECT password_hash FROM users WHERE login='editor'")[0].password_hash).toBe(before);
});

test('I-40: после сброса пароля уже открытая сессия пользователя перестаёт работать', async ({ page, browser }) => {
  await loginAs(page, 'editor');
  await page.goto('/admin');
  const token = makeResetToken('editor');
  const ctx = await browser.newContext();
  const p = await ctx.newPage();
  await p.goto(`/admin/reset/${token}`);
  await p.getByTestId('reset-password').fill('Brand-new-pass-2026');
  await p.getByTestId('reset-password-confirm').fill('Brand-new-pass-2026');
  await p.getByTestId('reset-submit').click();
  await expect(p).toHaveURL(/\/admin\/login/);
  await ctx.close();
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/admin\/login/);
});
