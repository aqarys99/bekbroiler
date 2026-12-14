<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Logger;

/**
 * Стартовый набор страниц для нового садика (ТЗ §3): четыре страницы «О садике» и шесть подразделов аттестации.
 * Создаётся только установщиком (Installer), на существующие базы миграциями не накатывается.
 */
final class StarterContent
{
    /** @return array<int,array{slug:string,title:string,title_kk:string,body:string,body_kk:string}> */
    public static function aboutPages(): array
    {
        return [
            ['slug' => 'istoriya', 'title' => 'История', 'title_kk' => 'Тарихы',
                'body' => '<p>Здесь коротко расскажите об истории детского сада: когда он открылся, как развивался и какими достижениями гордится сегодня.</p>',
                'body_kk' => '<p>Мұнда балабақшаның тарихын қысқаша баяндаңыз: қашан ашылды, қалай дамыды және бүгін немен мақтанады.</p>'],
            ['slug' => 'missiya-i-celi', 'title' => 'Миссия и цели', 'title_kk' => 'Миссия және мақсаттар',
                'body' => '<p>Наша миссия — создать для каждого ребёнка безопасную, доброжелательную среду, где он растёт, учится и раскрывает свои способности.</p><p>Цели: забота о здоровье детей, развитие речи и мышления, творчество, воспитание уважения к семье, родному языку и традициям, подготовка к школе.</p>',
                'body_kk' => '<p>Біздің миссиямыз — әр балаға қауіпсіз, ізгі ортада өсіп, білім алып, қабілетін ашуға мүмкіндік беру.</p><p>Мақсаттар: балалардың денсаулығына қамқорлық, сөйлеу мен ойлауды дамыту, шығармашылық, отбасына, ана тілі мен дәстүрге құрмет тәрбиелеу, мектепке даярлау.</p>'],
            ['slug' => 'dokumenty-uchrezhdeniya', 'title' => 'Документы учреждения', 'title_kk' => 'Мекеме құжаттары',
                'body' => '<p>Уставные и нормативные документы детского сада. Файлы можно открыть на сайте или скачать.</p>',
                'body_kk' => '<p>Балабақшаның жарғылық және нормативтік құжаттары. Файлдарды сайтта ашуға немесе жүктеп алуға болады.</p>'],
            ['slug' => 'gossimvolika', 'title' => 'Государственные символы', 'title_kk' => 'Мемлекеттік рәміздер',
                'body' => '<p><b>Государственный флаг</b> Республики Казахстан — прямоугольное полотнище небесно-голубого цвета с изображением солнца с лучами в центре и парящего под ним степного орла; у древка — национальный орнамент.</p>'
                    . '<p><b>Государственный герб</b> — изображение шанырака на голубом фоне, от которого во все стороны расходятся уыки в виде лучей солнца; по сторонам — мифические крылатые кони (тулпары), вверху — пятиконечная звезда, внизу — надпись «ҚАЗАҚСТАН».</p>'
                    . '<p><b>Государственный гимн</b> — «Менің Қазақстаным» (музыка Шамши Калдаякова, слова Жумекена Нажимеденова и Нурсултана Назарбаева).</p>',
                'body_kk' => '<p><b>Мемлекеттік ту</b> — ортасында шұғыла шашқан күн мен оның астында қалықтаған қыран бейнеленген, көгілдір түсті тік бұрышты мата; тік жағында ұлттық ою-өрнек бар.</p>'
                    . '<p><b>Мемлекеттік елтаңба</b> — көгілдір түстегі шаңырақ бейнесі, одан төңірекке күн сәулесіндей уықтар тарайды; екі жағында қанатты пырақтар (тұлпарлар), жоғарыда бес бұрышты жұлдыз, төменде «ҚАЗАҚСТАН» жазуы.</p>'
                    . '<p><b>Мемлекеттік әнұран</b> — «Менің Қазақстаным» (музыкасын жазған Шәмші Қалдаяқов, сөзін жазғандар Жұмекен Нәжімеденов пен Нұрсұлтан Назарбаев).</p>'],
        ];
    }

    /** @return array<int,array{0:string,1:string,2:string,3:string}> название РУС, ҚАЗ, описание РУС, ҚАЗ */
    public static function attestationSections(): array
    {
        return [
            ['Самооценка', 'Өзін-өзі бағалау', 'Материалы самооценки детского сада', 'Балабақшаның өзін-өзі бағалау материалдары'],
            ['Нормативные документы', 'Нормативтік құжаттар', 'Законы, приказы и положения', 'Заңдар, бұйрықтар мен ережелер'],
            ['Учебные планы', 'Оқу жоспарлары', 'Учебные планы и программы', 'Оқу жоспарлары мен бағдарламалар'],
            ['Материально-техническая база', 'Материалдық-техникалық база', 'Помещения, оборудование и оснащение', 'Үй-жайлар, жабдықтар және жарақтандыру'],
            ['Кадровое обеспечение', 'Кадрмен қамтамасыз ету', 'Сведения о педагогах и сотрудниках', 'Педагогтер мен қызметкерлер туралы мәлімет'],
            ['Отчёты', 'Есептер', 'Отчёты о работе детского сада', 'Балабақшаның жұмыс есептері'],
        ];
    }

    /**
     * Создать стартовые страницы и меню. Пустые страницы-заготовки старой схемы заменяются шестью подразделами.
     * Ошибка не прерывает установку: сайт останется с тем, что создали миграции.
     */
    public static function apply(): void
    {
        try {
            self::attestation();
            self::about();
            self::mainMenuOrder();
        } catch (\Throwable $e) {
            Logger::warning('Стартовые страницы не созданы', ['error' => $e->getMessage()]);
        }
    }

    private static function attestation(): void
    {
        foreach (Database::fetchAll("SELECT id FROM pages WHERE kind = 'attestation'") as $p) {
            if ((int)Database::fetchValue('SELECT COUNT(*) FROM documents WHERE page_id = ?', [$p['id']]) === 0) {
                Page::delete((int)$p['id']);
            }
        }
        foreach (self::attestationSections() as [$ru, $kk, $dr, $dk]) {
            Attestation::create([
                'slug' => Page::uniqueSlug(Page::slugFromTitle($ru)), 'title' => $ru, 'title_kk' => $kk,
                'description' => $dr, 'description_kk' => $dk, 'is_published' => 1,
            ], true);
        }
    }

    private static function about(): void
    {
        $ids = [];
        foreach (self::aboutPages() as $p) {
            $row = Database::fetch('SELECT id FROM pages WHERE slug = ?', [$p['slug']]);
            $ids[] = $row !== null ? (int)$row['id'] : Page::create($p + ['is_published' => 1, 'kind' => 'regular']);
        }
        $main = Database::fetch("SELECT m.id FROM menu_items m JOIN pages p ON p.id = m.page_id WHERE m.menu = 'main' AND m.parent_id IS NULL AND p.slug = 'o-nas'");
        $about = Database::fetch("SELECT id FROM pages WHERE slug = 'o-nas'");
        if ($main === null) {
            return;
        }
        Database::query("UPDATE menu_items SET type = 'group', page_id = NULL, title_ru = ?, title_kk = ? WHERE id = ?", ['О садике', 'Балабақша туралы', $main['id']]);
        $children = [];
        if ($about !== null) {
            $children[] = [(int)$about['id'], 'Общие сведения', 'Жалпы мәлімет'];
        }
        foreach ($ids as $pid) {
            $children[] = [$pid, '', ''];
        }
        foreach ($children as $i => [$pid, $ru, $kk]) {
            Database::insert('menu_items', ['menu' => 'main', 'parent_id' => (int)$main['id'], 'sort' => $i + 1, 'type' => 'page', 'page_id' => $pid,
                'title_ru' => $ru, 'title_kk' => $kk, 'target_blank' => 0]);
        }
    }

    /** Главное меню по ТЗ: Главная, О садике, Аттестация, Педагоги, Группы, Новости, Галерея, Контакты. */
    private static function mainMenuOrder(): void
    {
        $top = Database::fetchAll("SELECT id, type, section_key, title_ru FROM menu_items WHERE menu = 'main' AND parent_id IS NULL");
        $has = static function (string $key) use ($top): bool {
            foreach ($top as $t) {
                if ($t['section_key'] === $key) {
                    return true;
                }
            }
            return false;
        };
        if (!$has('groups')) {
            Database::insert('menu_items', ['menu' => 'main', 'parent_id' => null, 'sort' => 99, 'type' => 'section', 'section_key' => 'groups',
                'title_ru' => '', 'title_kk' => '', 'target_blank' => 0]);
        }
        $order = ['home' => 1, 'staff' => 4, 'groups' => 5, 'news' => 6, 'gallery' => 7, 'contacts' => 8];
        foreach ($order as $key => $sort) {
            Database::query("UPDATE menu_items SET sort = ? WHERE menu = 'main' AND parent_id IS NULL AND section_key = ?", [$sort, $key]);
        }
        Database::query("UPDATE menu_items SET sort = 2 WHERE menu = 'main' AND parent_id IS NULL AND type = 'group' AND title_ru = 'О садике'");
        Database::query("UPDATE menu_items SET sort = 3 WHERE menu = 'main' AND parent_id IS NULL AND type = 'group' AND title_ru = 'Аттестация'");
        Database::query("UPDATE menu_items SET title_ru = 'Руководство и педагоги', title_kk = 'Басшылық және педагогтар' WHERE menu = 'main' AND parent_id IS NULL AND section_key = 'staff'");
    }
}
