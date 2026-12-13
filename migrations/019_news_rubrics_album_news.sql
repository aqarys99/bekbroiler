-- ТЗ разд. 6–7: рубрики новостей, ссылка на видео, привязка альбома к новости, порядок альбомов.
CREATE TABLE news_rubrics (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  name    TEXT    NOT NULL,
  name_kk TEXT    NOT NULL DEFAULT '',
  sort    INTEGER NOT NULL DEFAULT 0
);
INSERT INTO news_rubrics (name, name_kk, sort) VALUES
  ('Мероприятия', 'Іс-шаралар', 1),
  ('Объявления', 'Хабарландырулар', 2),
  ('Достижения', 'Жетістіктер', 3);

ALTER TABLE news ADD COLUMN rubric_id INTEGER NULL REFERENCES news_rubrics(id) ON DELETE SET NULL;
ALTER TABLE news ADD COLUMN video_url TEXT NOT NULL DEFAULT '';
CREATE INDEX idx_news_rubric ON news (rubric_id);

ALTER TABLE albums ADD COLUMN news_id INTEGER NULL REFERENCES news(id) ON DELETE SET NULL;
CREATE INDEX idx_albums_news ON albums (news_id);

-- порядок альбомов: по умолчанию как раньше (новые по дате сверху), дальше правится перетаскиванием
UPDATE albums SET sort = (
  SELECT COUNT(*) + 1 FROM albums b
  WHERE COALESCE(b.event_date, substr(b.created_at, 1, 10)) > COALESCE(albums.event_date, substr(albums.created_at, 1, 10))
     OR (COALESCE(b.event_date, substr(b.created_at, 1, 10)) = COALESCE(albums.event_date, substr(albums.created_at, 1, 10)) AND b.id > albums.id)
);
