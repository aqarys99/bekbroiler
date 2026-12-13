-- Главная страница из блоков: порядок и показ блоков, слайды, приветствие, цифры, быстрые ссылки.
CREATE TABLE home_blocks (
  block_key  TEXT    PRIMARY KEY,
  sort       INTEGER NOT NULL DEFAULT 0,
  is_enabled INTEGER NOT NULL DEFAULT 1,
  data       TEXT    NOT NULL DEFAULT '{}'
);
INSERT INTO home_blocks (block_key, sort, is_enabled, data) VALUES
  ('slider', 1, 1, '{}'),
  ('links', 2, 1, '{}'),
  ('greeting', 3, 1, '{}'),
  ('about', 4, 1, '{}'),
  ('groups', 5, 1, '{}'),
  ('attestation', 6, 1, '{}'),
  ('staff', 7, 1, '{}'),
  ('news', 8, 1, '{"count":3}'),
  ('albums', 9, 1, '{}'),
  ('contacts', 10, 1, '{}');

CREATE TABLE home_slides (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  photo_media_id INTEGER NOT NULL REFERENCES media(id) ON DELETE RESTRICT,
  title          TEXT    NOT NULL,
  title_kk       TEXT    NOT NULL DEFAULT '',
  subtitle       TEXT    NOT NULL DEFAULT '',
  subtitle_kk    TEXT    NOT NULL DEFAULT '',
  btn_text       TEXT    NOT NULL DEFAULT '',
  btn_text_kk    TEXT    NOT NULL DEFAULT '',
  btn_url        TEXT    NOT NULL DEFAULT '',
  is_published   INTEGER NOT NULL DEFAULT 1,
  sort           INTEGER NOT NULL DEFAULT 0,
  created_at     TEXT    NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now'))
);
CREATE INDEX idx_home_slides_photo ON home_slides (photo_media_id);

-- одна строка (id = 1)
CREATE TABLE home_greeting (
  id             INTEGER PRIMARY KEY CHECK (id = 1),
  photo_media_id INTEGER NULL REFERENCES media(id) ON DELETE RESTRICT,
  name           TEXT NOT NULL DEFAULT '',
  name_kk        TEXT NOT NULL DEFAULT '',
  role           TEXT NOT NULL DEFAULT '',
  role_kk        TEXT NOT NULL DEFAULT '',
  body           TEXT NOT NULL DEFAULT '',
  body_kk        TEXT NOT NULL DEFAULT '',
  more_url       TEXT NOT NULL DEFAULT ''
);
INSERT INTO home_greeting (id) VALUES (1);
CREATE INDEX idx_home_greeting_photo ON home_greeting (photo_media_id);

-- блок «Коротко о садике»: текст и цифры
CREATE TABLE home_about (
  id       INTEGER PRIMARY KEY CHECK (id = 1),
  text     TEXT NOT NULL DEFAULT '',
  text_kk  TEXT NOT NULL DEFAULT ''
);
INSERT INTO home_about (id) VALUES (1);

CREATE TABLE home_numbers (
  id       INTEGER PRIMARY KEY AUTOINCREMENT,
  value    TEXT    NOT NULL,
  label    TEXT    NOT NULL,
  label_kk TEXT    NOT NULL DEFAULT '',
  sort     INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE home_links (
  id       INTEGER PRIMARY KEY AUTOINCREMENT,
  title    TEXT    NOT NULL,
  title_kk TEXT    NOT NULL DEFAULT '',
  url      TEXT    NOT NULL,
  icon     TEXT    NOT NULL DEFAULT 'file',
  sort     INTEGER NOT NULL DEFAULT 0
);
INSERT INTO home_links (title, title_kk, url, icon, sort) VALUES
  ('Аттестация', 'Аттестаттау', '/attestatsiya', 'file', 1),
  ('Документы', 'Құжаттар', '/dokumenty', 'book', 2),
  ('Контакты', 'Байланыс', '/kontakty', 'pin', 3);
