// @ts-check
// Обращения (ТЗ «Атамекен», задача D): форма на сайте /kontakty -> раздел «Обращения»; I-37.
const { test, expect } = require('@playwright/test');
const { dbQuery, trackPageErrors, expectNoPageErrors, execSql } = require('./helpers');
const { freshSite, loginAs, insert } = require('./tz-helpers');

test.beforeEach(({ page }) => {
  freshSite();
  trackPageErrors(page, { ignoreConsole: /status of 4\d\d|net::ERR_FAILED/ });
});
test.afterEach(() => expectNoPageErrors());

const flash = (page) => page.getByTestId('admin-flash');
const count = () => Number(dbQuery('SELECT COUNT(*) AS c FROM feedback')[0].c);

/** Заполнить форму на сайте; капчу решаем по тексту вопроса «сколько будет A + B?». */
async function fillForm(page, { name = 'Айжан Нурова', phone = '+7 701 123 45 67', message = 'Хотим записать ребёнка в среднюю группу.', captcha } = {}) {
  await page.getByTestId('feedback-name').fill(name);
  await page.getByTestId('feedback-phone').fill(phone);
  await page.getByTestId('feedback-message').fill(message);
  const label = await page.locator('label[for="fb-captcha"]').innerText();
  const [a, b] = (label.match(/\d+/g) || []).map(Number);
  await page.getByTestId('feedback-captcha').fill(captcha ?? String(a + b));
}

for (const lang of ['ru', 'kk']) {
  test(`feedback-form (${lang}): форма на /${lang}/kontakty с капчей -> «Спасибо» и запись в админке «Обращения»; I-37`, async ({ page, browser }) => {
    await page.goto(`/${lang}/kontakty`);
    await expect(page.getByTestId('feedback-form')).toBeVisible();
    // ловушка для ботов: поле вне потока, недоступно с клавиатуры и скринридеру
    await expect(page.getByTestId('feedback-website')).toHaveAttribute('tabindex', '-1');
    await expect(page.locator('.at-fhp')).toHaveAttribute('aria-hidden', 'true');
    await fillForm(page);
    await page.getByTestId('feedback-submit').click();
    await expect(page.getByTestId('feedback-sent')).toBeVisible();
    expect(count()).toBe(1);
    const row = dbQuery('SELECT name, phone, status, lang FROM feedback')[0];
    expect(row).toMatchObject({ name: 'Айжан Нурова', phone: '+7 701 123 45 67', status: 'new', lang });
    // в другой части системы: админка, меню со счётчиком, список
    const ctx = await browser.newContext();
    const ap = await ctx.newPage();
    await loginAs(ap, 'admin');
    await expect(ap.getByTestId('nav-feedback-count')).toHaveText('1');
    await ap.goto('/admin/feedback');
    await expect(ap.getByTestId('feedback-row')).toHaveCount(1);
    await expect(ap.getByTestId('feedback-row-name')).toHaveText('Айжан Нурова');
    await expect(ap.getByTestId('feedback-row-phone')).toHaveText('+7 701 123 45 67');
    await expect(ap.getByTestId('feedback-row-text')).toContainText('записать ребёнка');
    await expect(ap.getByTestId('feedback-row-status')).toHaveText('Новое');
    await ctx.close();
  });
}

test('feedback-error-captcha: неверная капча — ошибка, введённые поля сохранены, запись не создаётся', async ({ page }) => {
  await page.goto('/ru/kontakty');
  await fillForm(page, { captcha: '999' });
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-error-captcha')).toHaveText('Неверный ответ на проверочный вопрос.');
  await expect(page.getByTestId('feedback-name')).toHaveValue('Айжан Нурова');
  expect(count()).toBe(0);
});

test('feedback-error-name / phone / message: пустая форма — ошибки у каждого поля', async ({ page }) => {
  await page.goto('/ru/kontakty');
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-error-name')).toBeVisible();
  await expect(page.getByTestId('feedback-error-phone')).toBeVisible();
  await expect(page.getByTestId('feedback-error-message')).toBeVisible();
  await expect(page.getByTestId('feedback-error-captcha')).toBeVisible();
  expect(count()).toBe(0);
  await page.getByTestId('feedback-name').fill('А');
  await page.getByTestId('feedback-phone').fill('abc');
  await page.getByTestId('feedback-message').fill('кс');
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-error-name')).toHaveText('Укажите имя (от 2 знаков).');
  await expect(page.getByTestId('feedback-error-phone')).toContainText('Укажите телефон');
  await expect(page.getByTestId('feedback-error-message')).toContainText('Напишите сообщение');
});

test('feedback-website (honeypot): заполненная скрытая ловушка — «успех» для бота, но обращение не сохраняется', async ({ page }) => {
  await page.goto('/ru/kontakty');
  await fillForm(page);
  await page.getByTestId('feedback-website').evaluate((el) => { /** @type {HTMLInputElement} */ (el).value = 'http://spam.example'; });
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-sent')).toBeVisible();
  expect(count()).toBe(0);
});

test('feedback-error-form: POST без CSRF-токена отклонён и не сохраняется', async ({ page }) => {
  const r = await page.request.post('/ru/kontakty', { form: { name: 'Бот', phone: '+7 701 000 00 00', message: 'Сообщение бота', captcha: '1' }, maxRedirects: 0 });
  expect([302, 400, 403]).toContain(r.status());
  expect(count()).toBe(0);
  await page.goto('/ru/kontakty');
  await expect(page.getByTestId('feedback-error-form')).toHaveText(/Страница устарела/);
});

test('feedback-error-form: лимит попыток по IP (8 в час) — «Слишком много попыток»', async ({ page }) => {
  await page.goto('/ru/kontakty');
  for (let i = 0; i < 8; i++) {
    await fillForm(page, { captcha: '0' });
    await page.getByTestId('feedback-submit').click();
    await expect(page.getByTestId('feedback-error-captcha')).toBeVisible();
  }
  await fillForm(page);
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-error-form')).toHaveText('Слишком много попыток. Попробуйте позже.');
  expect(count()).toBe(0);
});

test('feedback: XSS в полях формы выводится в админке текстом', async ({ page, browser }) => {
  await page.goto('/ru/kontakty');
  await fillForm(page, { name: '<b>Икс</b>', message: '<script>window.__x=1</script> текст' });
  await page.getByTestId('feedback-submit').click();
  await expect(page.getByTestId('feedback-sent')).toBeVisible();
  const ctx = await browser.newContext();
  const ap = await ctx.newPage();
  await loginAs(ap, 'admin');
  await ap.goto('/admin/feedback');
  await expect(ap.getByTestId('feedback-row-name')).toHaveText('<b>Икс</b>');
  await expect(ap.getByTestId('feedback-row-text')).toContainText('<script>');
  expect(await ap.evaluate(() => /** @type {any} */ (window).__x)).toBeUndefined();
  await ctx.close();
});

test('feedback-row-done / feedback-row-reopen / feedback-filter: отметить обработанным, вернуть, фильтр по статусу, счётчик в меню', async ({ page }) => {
  insert('feedback', { name: 'Первый П.', phone: '+7 701 111 11 11', message: 'Сообщение первое', status: 'new', lang: 'ru', ip: '127.0.0.1', created_at: '2026-12-01 10:00:00' });
  insert('feedback', { name: 'Второй В.', phone: '+7 701 222 22 22', message: 'Сообщение второе', status: 'new', lang: 'ru', ip: '127.0.0.1', created_at: '2026-12-01 10:00:00' });
  await loginAs(page, 'admin');
  await page.goto('/admin/feedback');
  await expect(page.getByTestId('nav-feedback-count')).toHaveText('2');
  await expect(page.getByTestId('feedback-row')).toHaveCount(2);
  const first = page.getByTestId('feedback-row').filter({ hasText: 'Первый П.' });
  await first.getByTestId('feedback-row-done').click();
  await expect(flash(page)).toHaveText('Обращение отмечено как обработанное.');
  await expect(page.getByTestId('feedback-row').filter({ hasText: 'Первый П.' }).getByTestId('feedback-row-status')).toHaveText('Обработано');
  await expect(page.getByTestId('nav-feedback-count')).toHaveText('1');
  await page.getByTestId('feedback-filter-new').click();
  await expect(page).toHaveURL(/status=new/);
  await expect(page.getByTestId('feedback-row')).toHaveCount(1);
  await expect(page.getByTestId('feedback-row-name')).toHaveText('Второй В.');
  await page.getByTestId('feedback-filter-done').click();
  await expect(page.getByTestId('feedback-row')).toHaveCount(1);
  await expect(page.getByTestId('feedback-row-name')).toHaveText('Первый П.');
  await page.getByTestId('feedback-row-reopen').click();
  await expect(flash(page)).toHaveText('Обращение возвращено в новые.');
  await expect(page.getByTestId('feedback-empty')).toBeVisible();
  await page.getByTestId('feedback-filter-all').click();
  await expect(page.getByTestId('feedback-row')).toHaveCount(2);
  await expect(page.getByTestId('nav-feedback-count')).toHaveText('2');
  const acts = dbQuery("SELECT action FROM audit_log WHERE action LIKE 'feedback.%' ORDER BY id").map((r) => r.action);
  expect(acts).toEqual(['feedback.done', 'feedback.new']);
});

test('feedback-row-delete: подтверждение, запись и счётчик исчезают, действие в журнале', async ({ page }) => {
  insert('feedback', { name: 'Удаляемый У.', phone: '+7 701 333 33 33', message: 'Сообщение к удалению', status: 'new', lang: 'ru', ip: '127.0.0.1', created_at: '2026-12-01 10:00:00' });
  await loginAs(page, 'admin');
  await page.goto('/admin/feedback');
  let msg = '';
  page.once('dialog', (d) => { msg = d.message(); d.accept(); });
  await page.getByTestId('feedback-row-delete').click();
  expect(msg).toContain('Удаляемый У.');
  await expect(flash(page)).toHaveText('Обращение удалено.');
  await expect(page.getByTestId('feedback-empty')).toBeVisible();
  await expect(page.getByTestId('nav-feedback-count')).toHaveCount(0);
  expect(count()).toBe(0);
  expect(dbQuery("SELECT COUNT(*) AS c FROM audit_log WHERE action='feedback.delete'")[0].c).toBe(1);
});

test('feedback: editor не видит раздел (нет пункта меню, 403 на странице и POST)', async ({ page }) => {
  const id = insert('feedback', { name: 'Чужой Ч.', phone: '+7 701 444 44 44', message: 'Телефон родителя', status: 'new', lang: 'ru', ip: '127.0.0.1', created_at: '2026-12-01 10:00:00' });
  await loginAs(page, 'editor');
  await expect(page.getByTestId('nav-feedback')).toHaveCount(0);
  const r = await page.goto('/admin/feedback');
  expect(r.status()).toBe(403);
  await expect(page.getByText('Чужой Ч.')).toHaveCount(0);
  const csrf = /name="_csrf" value="([0-9a-f]{64})"/.exec(await (await page.request.get('/admin/profile')).text());
  const del = await page.request.post(`/admin/feedback/${id}/delete`, { form: { _csrf: csrf ? csrf[1] : '' }, maxRedirects: 0 });
  expect(del.status()).toBe(403);
  expect(count()).toBe(1);
  execSql('DELETE FROM feedback');
});
