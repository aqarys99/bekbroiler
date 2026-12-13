-- ТЗ разделы 3 и 4: поля педагогов и групп, режим дня группы, связь альбом -> группа.

ALTER TABLE staff ADD COLUMN is_leader INTEGER NOT NULL DEFAULT 0;
ALTER TABLE staff ADD COLUMN experience_total INTEGER NULL;
ALTER TABLE staff ADD COLUMN courses TEXT NOT NULL DEFAULT '';
ALTER TABLE staff ADD COLUMN courses_kk TEXT NOT NULL DEFAULT '';
ALTER TABLE staff ADD COLUMN awards TEXT NOT NULL DEFAULT '';
ALTER TABLE staff ADD COLUMN awards_kk TEXT NOT NULL DEFAULT '';

-- Старое значение, не сопоставимое с ключами ТЗ (напр. «высшая», «первая»), не теряем:
-- оно дописывается в начало поля «Курсы» (видно в форме педагога), категория при этом становится пустой.
UPDATE staff SET courses = 'Категория (старая): ' || trim(category) || CASE WHEN courses <> '' THEN char(10) || courses ELSE '' END
WHERE trim(category) <> ''
  AND category NOT IN ('teacher', 'moderator', 'expert', 'researcher', 'master')
  AND NOT (category LIKE '%одератор%' OR category LIKE '%ксперт%' OR category LIKE '%арапшы%'
        OR category LIKE '%сследоват%' OR category LIKE '%зерттеуші%' OR category LIKE '%астер%'
        OR category LIKE '%шебер%' OR category LIKE '%едагог%');

-- Свободные значения категории -> ключи из списка ТЗ (остальное — «без категории»).
UPDATE staff SET category = CASE
    WHEN category IN ('teacher', 'moderator', 'expert', 'researcher', 'master') THEN category
    WHEN category LIKE '%одератор%' THEN 'moderator'
    WHEN category LIKE '%ксперт%' OR category LIKE '%арапшы%' THEN 'expert'
    WHEN category LIKE '%сследоват%' OR category LIKE '%зерттеуші%' THEN 'researcher'
    WHEN category LIKE '%астер%' OR category LIKE '%шебер%' THEN 'master'
    WHEN category LIKE '%едагог%' THEN 'teacher'
    ELSE ''
END;

ALTER TABLE groups ADD COLUMN age_category TEXT NOT NULL DEFAULT '';
ALTER TABLE groups ADD COLUMN lang TEXT NOT NULL DEFAULT '';
ALTER TABLE groups ADD COLUMN assistant_id INTEGER NULL REFERENCES staff(id) ON DELETE SET NULL;
ALTER TABLE groups ADD COLUMN photo_media_id INTEGER NULL REFERENCES media(id) ON DELETE RESTRICT;
ALTER TABLE groups ADD COLUMN description TEXT NOT NULL DEFAULT '';
ALTER TABLE groups ADD COLUMN description_kk TEXT NOT NULL DEFAULT '';
CREATE INDEX idx_groups_photo ON groups (photo_media_id);
CREATE INDEX idx_groups_assistant ON groups (assistant_id);

CREATE TABLE group_schedule (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  group_id   INTEGER NOT NULL REFERENCES groups(id) ON DELETE CASCADE,
  time_range TEXT    NOT NULL,
  text       TEXT    NOT NULL,
  text_kk    TEXT    NOT NULL DEFAULT '',
  sort       INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX idx_group_schedule_group ON group_schedule (group_id, sort);

ALTER TABLE albums ADD COLUMN group_id INTEGER NULL REFERENCES groups(id) ON DELETE SET NULL;
CREATE INDEX idx_albums_group ON albums (group_id);
