// @ts-check
// Общие хелперы E2E по ТЗ «Атамекен»: настройки и кэш сайта, прямые вставки в БД, вход под ролью, токен сброса пароля.
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const { expect } = require('@playwright/test');
const { STORAGE, OWNER, EDITOR, ADMIN, resetApp, execSql, dbQuery, login } = require('./helpers');
const { upload, fx } = require('./media-helpers');

const q = (s) => String(s).replace(/'/g, "''");
const sql = (v) => (v === null || v === undefined ? 'NULL' : typeof v === 'number' ? String(v) : `'${q(v)}'`);

/** Сбросить кэш страниц сайта (после прямых правок БД; админка делает это сама при любом POST). */
function flushCache() {
  const dir = path.join(STORAGE, 'cache');
  if (!fs.existsSync(dir)) return;
  for (const f of fs.readdirSync(dir)) if (f.startsWith('site-')) fs.rmSync(path.join(dir, f), { force: true });
}

/** Записать настройку (значение хранится как JSON) и сбросить кэш. */
function setSetting(key, value) {
  execSql(`INSERT INTO settings (key, value) VALUES ('${q(key)}', '${q(JSON.stringify(value))}') ON CONFLICT(key) DO UPDATE SET value = excluded.value`);
  flushCache();
}

/** INSERT одной строки: insert('staff', {name: 'x'}) -> id. */
function insert(table, row) {
  const cols = Object.keys(row);
  execSql(`INSERT INTO ${table} (${cols.join(',')}) VALUES (${cols.map((c) => sql(row[c])).join(',')})`);
  flushCache();
  return Number(dbQuery('SELECT last_insert_rowid() AS id')[0].id || dbQuery(`SELECT MAX(id) AS id FROM ${table}`)[0].id);
}
const lastId = (table) => Number(dbQuery(`SELECT COALESCE(MAX(id),0) AS id FROM ${table}`)[0].id);

/** Свежее приложение: установлено, есть editor и admin, тема atameken (если не указано иное). */
function freshSite({ theme = 'atameken', admin = true, editor = true, settings = {} } = {}) {
  resetApp({ installed: true, withEditor: editor, withAdmin: admin });
  setSetting('theme', theme);
  for (const [k, v] of Object.entries(settings)) setSetting(k, v);
}

const USERS = { superadmin: OWNER, admin: ADMIN, editor: EDITOR };
/** Войти под ролью: 'superadmin' | 'admin' | 'editor'. */
const loginAs = (page, role) => login(page, USERS[role]);

/** Выложить токен сброса пароля (в БД хранится sha256) и вернуть сам токен. */
function makeResetToken(loginName, { expiresInSec = 3600 } = {}) {
  const token = crypto.randomBytes(24).toString('hex');
  const uid = Number(dbQuery(`SELECT id FROM users WHERE login='${q(loginName)}'`)[0].id);
  const exp = new Date(Date.now() + expiresInSec * 1000).toISOString().slice(0, 19).replace('T', ' ');
  execSql(`INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (${uid}, '${crypto.createHash('sha256').update(token).digest('hex')}', '${exp}')`);
  return token;
}

/** Загрузить фото и вернуть id медиа. */
async function photo(page, file = 'small.jpg', name) {
  return (await upload(page, fx(file), name ? { name } : {})).id;
}

/** Выбрать фото в поле «Выбрать из медиатеки» формы (по имени файла). */
async function pickPhoto(page, name) {
  await page.getByTestId('media-picker-open').first().click();
  const modal = page.getByTestId('media-picker-modal');
  await expect(modal).toBeVisible();
  await page.locator(`[data-testid="media-picker-item"][title="${name}"]`).click();
  await page.getByTestId('media-picker-confirm').click();
  await expect(modal).toBeHidden();
}

/** Тело HTML страницы сайта (без перехода). */
async function html(page, url) {
  const r = await page.request.get(url);
  return { status: r.status(), text: await r.text() };
}

module.exports = { q, sql, flushCache, setSetting, insert, lastId, freshSite, loginAs, USERS, makeResetToken, photo, pickPhoto, html };
