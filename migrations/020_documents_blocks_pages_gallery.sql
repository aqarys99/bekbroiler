-- Блоки файлов (ТЗ §3): описание, запрет скачивания, PDF-версия для Word/Excel; фотогалерея обычной страницы.
ALTER TABLE documents ADD COLUMN description TEXT NOT NULL DEFAULT '';
ALTER TABLE documents ADD COLUMN description_kk TEXT NOT NULL DEFAULT '';
ALTER TABLE documents ADD COLUMN allow_download INTEGER NOT NULL DEFAULT 1;
ALTER TABLE documents ADD COLUMN pdf_media_id INTEGER NULL REFERENCES media(id) ON DELETE RESTRICT;
CREATE INDEX idx_documents_pdf_media ON documents (pdf_media_id);

-- Word/Excel без PDF-версии: только «Только скачать» (Word раньше открывался docx-просмотрщиком)
UPDATE documents SET view_mode = 'download'
WHERE pdf_media_id IS NULL
  AND media_id IN (SELECT id FROM media WHERE lower(path) NOT LIKE '%.pdf');

-- Фотогалерея страницы: альбом целиком и/или набор фото из медиатеки
ALTER TABLE pages ADD COLUMN album_id INTEGER NULL REFERENCES albums(id) ON DELETE SET NULL;
CREATE TABLE page_photos (
  page_id  INTEGER NOT NULL REFERENCES pages(id) ON DELETE CASCADE,
  media_id INTEGER NOT NULL REFERENCES media(id) ON DELETE RESTRICT,
  sort     INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (page_id, media_id)
);
CREATE INDEX idx_page_photos_media ON page_photos (media_id);

-- Раздел «Аттестация» теперь имеет собственный адрес /attestatsiya (список подразделов):
-- пустая страница с таким адресом удаляется вместе с пунктом меню, непустая получает другой адрес.
DELETE FROM menu_items WHERE page_id IN (
  SELECT p.id FROM pages p WHERE p.slug = 'attestatsiya'
    AND NOT EXISTS (SELECT 1 FROM documents d WHERE d.page_id = p.id) AND trim(p.body) = '' AND trim(p.body_kk) = '');
DELETE FROM pages WHERE slug = 'attestatsiya'
  AND NOT EXISTS (SELECT 1 FROM documents d WHERE d.page_id = pages.id) AND trim(body) = '' AND trim(body_kk) = '';
UPDATE pages SET slug = 'attestatsiya-dokumenty' WHERE slug = 'attestatsiya'
  AND NOT EXISTS (SELECT 1 FROM pages x WHERE x.slug = 'attestatsiya-dokumenty');
-- «attestatsiya-dokumenty» уже занят: непустая страница получает свободный уникальный адрес
UPDATE pages SET slug = 'attestatsiya-dokumenty-' || id WHERE slug = 'attestatsiya';

-- Краткое описание подраздела (карточка на странице «Аттестация»)
ALTER TABLE pages ADD COLUMN description TEXT NOT NULL DEFAULT '';
ALTER TABLE pages ADD COLUMN description_kk TEXT NOT NULL DEFAULT '';
