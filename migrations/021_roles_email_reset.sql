-- migrator: foreign_keys=off
-- Три роли (superadmin | admin | editor), email пользователя, сброс пароля по ссылке.
-- Все прежние «owner» становятся superadmin: так никто не теряет доступ.
CREATE TABLE users_new (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  name          TEXT    NOT NULL,
  login         TEXT    NOT NULL UNIQUE COLLATE NOCASE,
  password_hash TEXT    NOT NULL,
  role          TEXT    NOT NULL DEFAULT 'editor' CHECK (role IN ('superadmin','admin','editor')),
  is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0,1)),
  last_login_at TEXT    NULL,
  created_at    TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now')),
  updated_at    TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now')),
  auth_version  INTEGER NOT NULL DEFAULT 1,
  locale        TEXT    NOT NULL DEFAULT 'ru',
  email         TEXT    NULL
);

INSERT INTO users_new (id, name, login, password_hash, role, is_active, last_login_at, created_at, updated_at, auth_version, locale)
SELECT id, name, login, password_hash,
       CASE role WHEN 'owner' THEN 'superadmin' ELSE 'editor' END,
       is_active, last_login_at, created_at, updated_at, auth_version, locale
FROM users;

DROP TABLE users;
ALTER TABLE users_new RENAME TO users;

CREATE UNIQUE INDEX idx_users_email ON users (email COLLATE NOCASE) WHERE email IS NOT NULL;

CREATE TABLE password_resets (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash TEXT    NOT NULL UNIQUE,
  expires_at TEXT    NOT NULL,
  used_at    TEXT    NULL,
  created_at TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now'))
);
CREATE INDEX idx_password_resets_user ON password_resets (user_id);
