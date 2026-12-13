-- Переопределённые строки интерфейса сайта (раздел «Переводы»): язык — колонка, поэтому третий язык добавляется без миграции.
CREATE TABLE theme_strings (
  theme      TEXT NOT NULL,
  lang       TEXT NOT NULL,
  key        TEXT NOT NULL,
  value      TEXT NOT NULL,
  updated_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now')),
  PRIMARY KEY (theme, lang, key)
);
