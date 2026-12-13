-- SEO-поля страниц и новостей: заголовок и описание для поисковиков (РУС / ҚАЗ). Пусто = берётся обычный заголовок/краткое описание.
ALTER TABLE pages ADD COLUMN seo_title TEXT NOT NULL DEFAULT '';
ALTER TABLE pages ADD COLUMN seo_title_kk TEXT NOT NULL DEFAULT '';
ALTER TABLE pages ADD COLUMN seo_description TEXT NOT NULL DEFAULT '';
ALTER TABLE pages ADD COLUMN seo_description_kk TEXT NOT NULL DEFAULT '';
ALTER TABLE news ADD COLUMN seo_title TEXT NOT NULL DEFAULT '';
ALTER TABLE news ADD COLUMN seo_title_kk TEXT NOT NULL DEFAULT '';
ALTER TABLE news ADD COLUMN seo_description TEXT NOT NULL DEFAULT '';
ALTER TABLE news ADD COLUMN seo_description_kk TEXT NOT NULL DEFAULT '';
