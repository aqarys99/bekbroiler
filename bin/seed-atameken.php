<?php
declare(strict_types=1);

/**
 * Демо-наполнение ЛОКАЛЬНОЙ базы данными садика «Атамекен» (для показа темы themes/atameken).
 * Только для разработки: установщик его не вызывает, на рабочем сайте запускать нельзя.
 *
 *   php bin/seed-atameken.php --yes
 *
 * Идемпотентен: повторный запуск ничего не дублирует (записи ищутся по названию / имени файла).
 * Источники: docs/clients/atameken/README.md, 04-dannye-sadika/Atameken-svedeniya.txt, фото из 03-foto/dlya-sajta.
 * Имена педагогов (кроме Жұмабекқызы Әдемі) и текст «О садике» на русском — демонстрационные.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}
if (!in_array('--yes', $argv, true)) {
    fwrite(STDERR, "Скрипт наполняет локальную базу демо-данными «Атамекен». Только для разработки.\nЗапуск: php bin/seed-atameken.php --yes\n");
    exit(1);
}
// --live: наполнение настоящего сайта только фактами из сведений (без демо-людей, документов, выдуманных текстов).
// Логин и пароль владельца: переменные окружения SEED_LOGIN и SEED_PASSWORD (пароль нигде не печатается).
$live = in_array('--live', $argv, true);
$liveLogin = (string)getenv('SEED_LOGIN');
$livePassword = (string)getenv('SEED_PASSWORD');
if ($live && ($liveLogin === '' || $livePassword === '')) {
    fwrite(STDERR, "Для --live задайте переменные окружения SEED_LOGIN и SEED_PASSWORD.\n");
    exit(1);
}

define('ROOT', dirname(__DIR__));
require ROOT . '/app/autoload.php';
require ROOT . '/app/helpers.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\DocumentUploader;
use App\Core\Installer;
use App\Core\Migrator;
use App\Core\SiteCache;
use App\Core\Slug;
use App\Core\Uploader;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Group;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Settings;
use App\Models\StarterContent;
use App\Models\Staff;
use App\Models\User;

date_default_timezone_set('UTC');
Config::load();

$say = static function (string $s): void { echo $s . PHP_EOL; };
$photoDir = ROOT . '/docs/clients/atameken/03-foto/dlya-sajta';

try {
    // 1. база и (если нужно) установка с учётной записью для входа в админку
    $login = $live ? $liveLogin : 'admin';
    $password = $live ? $livePassword : 'atameken-demo-2026';
    if (!Installer::isInstalled()) {
        Installer::install([
            'site_name' => '«Атамекен»', 'owner_name' => 'Администратор', 'login' => $login,
            'password' => $password, 'password_confirm' => $password,
        ]);
        $say($live ? "Установлено. Логин владельца: $login" : "Установлено. Вход в админку: $login / $password");
    } else {
        (new Migrator())->migrate();
    }
    Config::load();
    $ownerId = (int)Database::fetchValue("SELECT id FROM users WHERE role = 'superadmin' ORDER BY id LIMIT 1");

    // демо-пользователи трёх ролей (admin — superadmin; пароли только в консоль)
    foreach ($live ? [] : [
        ['zavedushaya', 'Заведующая', 'atameken-admin-2026', 'admin', 'zavedushaya@example.kz'],
        ['metodist', 'Методист', 'atameken-editor-2026', 'editor', 'metodist@example.kz'],
    ] as [$demoLogin, $demoName, $demoPass, $demoRole, $demoEmail]) {
        if (User::findByLogin($demoLogin) === null) {
            User::create($demoName, $demoLogin, $demoPass, $demoRole, $demoEmail);
            $say("Пользователь $demoLogin ($demoRole), пароль: $demoPass");
        }
    }

    // 2. фото (одно и то же фото грузится один раз)
    $mediaByFile = [];
    $photo = static function (string $file, string $alt) use (&$mediaByFile, $photoDir, $ownerId): int {
        if (isset($mediaByFile[$file])) {
            return $mediaByFile[$file];
        }
        $existing = Database::fetchValue("SELECT id FROM media WHERE original_name = ? AND type = 'image' ORDER BY id LIMIT 1", [$file]);
        if ($existing !== null) {
            return $mediaByFile[$file] = (int)$existing;
        }
        $src = $photoDir . '/' . $file;
        $tmp = sys_get_temp_dir() . '/atm-seed-' . bin2hex(random_bytes(6)) . '.jpg';
        copy($src, $tmp);
        $row = (new Uploader(null, null, static fn(string $p): bool => true))->handle(
            ['name' => $file, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($src)], $ownerId
        );
        @unlink($tmp);
        Media::updateAlt((int)$row['id'], $alt);
        return $mediaByFile[$file] = (int)$row['id'];
    };

    // 3. настройки
    $heroId = $photo('hero.jpg', '«Атамекен» балабақшасындағы сабақ');
    Settings::setMany([
        'site_name' => '«Атамекен»',
        'full_name' => 'Детский сад · Шымкент',
        'full_name_kk' => 'Бөбекжай бақшасы · Шымкент',
        'theme' => 'atameken',
        'color' => '#C9441A',
        'kk_enabled' => true,
        'default_lang' => 'kk',
        'a11y_enabled' => true,
        'founded_year' => '2018',
        'address' => 'г. Шымкент, Каратауский район, жилой массив Нурсат, здание 1158/1',
        'address_kk' => 'Шымкент қ., Қаратау ауданы, Нұрсат тұрғын алабы, 1158/1 ғимарат',
        'phones' => ['8 705 373 55 52', '8 (7252) 77-08-54'],
        'email' => 'atameken.2018@mail.ru',
        'instagram' => 'https://www.instagram.com/atameken_baqshasy',
        'facebook' => 'https://www.facebook.com/share/19v1juTk5q/',
        'youtube' => 'https://www.youtube.com/@Atameken.baqshasy',
        'map_src' => 'https://yandex.kz/map-widget/v1/?ll=69.656243%2C42.353242&mode=search&oid=30032490973&ol=biz&z=16',
        'yandex_url' => 'https://yandex.kz/maps/org/atameken/30032490973/',
        'yandex_oid' => '30032490973',
        'yandex_ll' => '69.656243,42.353242',
        'feedback_email' => 'atameken.2018@mail.ru',
        'site_url' => $live ? 'https://atameken-sad.edu.kz' : '',
        'hero_media_id' => $heroId,
        'color2' => '#0E8079',
        'theme_font' => 'nunito',
        'favicon_media_id' => $heroId,
        'seo_title' => 'Детский сад «Атамекен» — Шымкент',
        'seo_title_kk' => '«Атамекен» балабақшасы — Шымкент',
        'seo_description' => $live ? 'Детский сад «Атамекен», Шымкент: 18 групп, 437 воспитанников, работает с сентября 2018 года.'
            : 'Частный детский сад «Атамекен» в Шымкенте: группы от 2 до 6 лет, опытные педагоги, подготовка к школе, обучение на казахском и русском языках.',
        'seo_description_kk' => $live ? '«Атамекен» бөбекжай бақшасы, Шымкент: 18 топ, 437 тәрбиеленуші, 2018 жылғы қыркүйектен бастап жұмыс істейді.'
            : 'Шымкенттегі «Атамекен» жеке балабақшасы: 2-6 жас аралығындағы топтар, тәжірибелі педагогтер, мектепке дайындық, қазақ және орыс тілдерінде оқыту.',
        'footer_text' => $live ? '' : 'Мы растим детей с любовью и заботой с 2018 года.',
        'footer_text_kk' => $live ? '' : 'Біз 2018 жылдан бері балаларды махаббатпен және қамқорлықпен тәрбиелеп келеміз.',
        // лишние для этого садика разделы выключены (данные не удаляются)
        'sections_off' => ['videos', 'achievements', 'reviews'],
    ]);
    \App\Site\Favicon::purge((int)$heroId);
    \App\Site\Favicon::generate((int)$heroId);
    $say('Настройки: готово');

    // 3а. демо-обращения (идемпотентно: по имени и телефону)
    foreach ($live ? [] : [
        ['Айгерим Сейтказиева', '+7 701 234 56 78', 'Здравствуйте! Подскажите, есть ли свободные места в средней группе с сентября?', 'ru', 'new'],
        ['Данияр Ержанов', '8 707 111 22 33', 'Сәлеметсіз бе! Балабақшаның жұмыс уақытын және төлем мөлшерін білгім келеді.', 'kk', 'done'],
    ] as [$fn, $fp, $fm, $fl, $fs]) {
        if (Database::fetchValue('SELECT COUNT(*) FROM feedback WHERE name = ? AND phone = ?', [$fn, $fp]) == 0) {
            $fid = \App\Models\Feedback::create($fn, $fp, $fm, $fl, '127.0.0.1');
            if ($fs === 'done') {
                \App\Models\Feedback::setDone($fid, true, null);
            }
        }
    }

    // 4. педагоги (демо; группы привязываются ниже). Идемпотентно: найденная запись дополняется новыми полями.
    $staff = [
        // [ФИО, должность ru, kk, категория, руководство, общий стаж, пед. стаж, образование ru, kk, курсы ru, kk, награды ru, kk]
        ['Нұрғалиева Сәуле', 'Заведующая', 'Меңгеруші', 'expert', 1, 24, 19, 'Высшее, Южно-Казахстанский государственный университет', 'Жоғары, Оңтүстік Қазақстан мемлекеттік университеті',
            "Менеджмент в дошкольном образовании, 2024\nЦифровая грамотность руководителя, 2025", "Мектепке дейінгі білім берудегі менеджмент, 2024\nБасшының сандық сауаттылығы, 2025",
            "Нагрудный знак «Ыбырай Алтынсарин», 2021", "«Ыбырай Алтынсарин» төсбелгісі, 2021"],
        ['Айгүл Серікқызы', 'Методист', 'Әдіскер', 'researcher', 1, 18, 15, 'Высшее педагогическое', 'Жоғары педагогикалық',
            "Обновлённое содержание дошкольного образования, 2023", "Мектепке дейінгі білім берудің жаңартылған мазмұны, 2023", '', ''],
        ['Жұмабекқызы Әдемі', 'Воспитатель', 'Тәрбиеші', 'master', 0, 12, 12, 'Высшее, педагогика и методика дошкольного воспитания', 'Жоғары, мектепке дейінгі тәрбие педагогикасы мен әдістемесі',
            "Развитие речи дошкольников, 2024\nИнклюзивное образование, 2023", "Мектеп жасына дейінгі балалардың сөйлеуін дамыту, 2024\nИнклюзивті білім беру, 2023",
            "Победитель республиканского форума педагогов, 2024", "Республикалық педагогтер форумының жүлдегері, 2024"],
        ['Гүлжан Бауыржанқызы', 'Музыкальный руководитель', 'Музыка жетекшісі', 'expert', 0, 9, 9, 'Среднее специальное, музыкальное', 'Арнаулы орта, музыкалық', '', '', '', ''],
        ['Динара Қайратқызы', 'Психолог', 'Психолог', 'moderator', 0, 7, 6, 'Высшее, психология', 'Жоғары, психология',
            "Детская психология, 2024", "Балалар психологиясы, 2024", '', ''],
        ['Мөлдір Асқарқызы', 'Воспитатель', 'Тәрбиеші', 'moderator', 0, 6, 6, 'Высшее педагогическое', 'Жоғары педагогикалық', '', '', '', ''],
        ['Салтанат Ермекқызы', 'Помощник воспитателя', 'Тәрбиеші көмекшісі', '', 0, 4, null, 'Среднее специальное', 'Арнаулы орта', '', '', '', ''],
    ];
    $staffIds = [];
    if ($live) {
        $staff = []; // педагоги в live не создаются: ФИО и регалии в сведениях не приведены
    }
    foreach ($staff as [$name, $posRu, $posKk, $cat, $leader, $expTotal, $expTeach, $eduRu, $eduKk, $crRu, $crKk, $awRu, $awKk]) {
        $data = ['full_name' => $name, 'full_name_kk' => $name, 'position' => $posRu, 'position_kk' => $posKk,
            'category' => $cat, 'is_leader' => $leader, 'experience_total' => $expTotal, 'experience_years' => $expTeach,
            'education' => $eduRu, 'education_kk' => $eduKk, 'courses' => $crRu, 'courses_kk' => $crKk,
            'awards' => $awRu, 'awards_kk' => $awKk, 'is_published' => 1];
        $id = Database::fetchValue('SELECT id FROM staff WHERE full_name = ?', [$name]);
        if ($id === null) {
            $staffIds[$name] = Staff::create($data + ['photo_media_id' => null]);
        } else {
            Staff::update((int)$id, $data);
            $staffIds[$name] = (int)$id;
        }
    }
    $say($live ? 'Педагоги: не создаются (live)' : 'Педагоги: ' . count($staff) . ' (руководство: 2)');

    // 5. группы: возрастная категория, язык, фото, описание, режим дня, воспитатели, помощник
    $sched = [
        ['08:00–08:30', 'Приём детей, утренняя гимнастика', 'Балаларды қабылдау, таңертеңгі жаттығу'],
        ['08:30–09:00', 'Завтрак', 'Таңғы ас'],
        ['09:00–10:30', 'Организованная деятельность', 'Ұйымдастырылған оқу қызметі'],
        ['10:30–12:00', 'Прогулка', 'Серуен'],
        ['12:15–12:45', 'Обед', 'Түскі ас'],
        ['13:00–15:00', 'Дневной сон', 'Күндізгі ұйқы'],
        ['15:30–16:00', 'Полдник', 'Бесін ас'],
        ['16:00–18:00', 'Игры, кружки, уход домой', 'Ойындар, үйірмелер, үйге қайту'],
    ];
    $groups = [
        // [ru, kk, возраст ru, kk, категория, язык, детей, фото, воспитатели, помощник]
        ['Младшие группы', 'Кіші топтар', '2–3 года', '2–3 жас', 'junior', 'kk', 37, 'group1.jpg', ['Жұмабекқызы Әдемі'], 'Салтанат Ермекқызы', 2],
        ['Средние группы', 'Ортаңғы топтар', '3–4 года', '3–4 жас', 'middle', 'ru', 150, 'group2.jpg', ['Мөлдір Асқарқызы'], 'Салтанат Ермекқызы', 6],
        ['Старшие группы', 'Ересек топтар', '4–5 лет', '4–5 жас', 'senior', 'kk', 125, 'group3.jpg', ['Жұмабекқызы Әдемі', 'Мөлдір Асқарқызы'], null, 5],
        ['Подготовка к школе', 'Мектепке даярлық топтары', '5–6 лет', '5–6 жас', 'preschool', 'ru', 125, 'group4.jpg', ['Мөлдір Асқарқызы'], null, 5],
    ];
    $groupIds = [];
    foreach ($groups as [$ru, $kk, $ageRu, $ageKk, $ageCat, $lang, $kids, $img, $teachers, $assistant, $groupsCnt]) {
        if ($live) { // только факты сведений: категория, число групп и детей; без возраста в годах, языка, педагогов, режима дня
            $ageRu = ''; $ageKk = ''; $lang = ''; $teachers = []; $assistant = null;
        }
        $data = ['name' => $ru, 'name_kk' => $kk, 'age_range' => $ageRu, 'age_range_kk' => $ageKk, 'age_category' => $ageCat,
            'lang' => $lang, 'children_count' => $kids, 'groups_count' => $live ? $groupsCnt : null,
            'assistant_id' => $assistant !== null ? ($staffIds[$assistant] ?? null) : null,
            'photo_media_id' => $photo($img, $kk),
            'description' => $live ? '<p>' . $groupsCnt . ' ' . [2 => 'группы', 6 => 'групп', 5 => 'групп'][$groupsCnt] . ', ' . $kids . ' детей.</p>' : '<p>Группа «' . $ru . '» (' . $ageRu . '). Дети занимаются по обновлённой программе дошкольного образования: развитие речи, математика, творчество, музыка и физкультура.</p><p>Родители могут в любое время обратиться к воспитателям группы.</p>',
            'description_kk' => $live ? '<p>' . $groupsCnt . ' топ, ' . $kids . ' бала.</p>' : '<p>«' . $kk . '» тобы (' . $ageKk . '). Балалар мектепке дейінгі білім берудің жаңартылған бағдарламасымен оқиды: сөйлеуді дамыту, математика, шығармашылық, музыка және дене шынықтыру.</p>',
            'is_published' => 1];
        $id = Database::fetchValue('SELECT id FROM groups WHERE name = ?', [$ru]);
        if ($id === null) {
            $id = Group::create($data);
        } else {
            Group::update((int)$id, $data);
        }
        $id = (int)$id;
        $groupIds[$ru] = $id;
        Group::saveTeachers($id, array_values(array_filter(array_map(static fn(string $n): ?int => $staffIds[$n] ?? null, $teachers))));
        Group::saveSchedule($id, $live ? [] : array_map(static fn(array $r): array => ['time_range' => $r[0], 'text' => $r[1], 'text_kk' => $r[2]], $sched));
    }
    $say('Группы: ' . count($groups));

    // 6. достижения
    $achv = [
        [2025, 'Номинация «Зияткер балабақша» в 2022–2025 годах', '«Зияткер балабақша» 2022–2023, 2023–2024, 2024–2025'],
        [2026, 'Городской конкурс «Өнеріміз саған – Қазақстан»: 3 место', '«Өнеріміз саған – Қазақстан» қалалық байқауы, 3-орын'],
        [2026, 'Киокушинкай-кан каратэ: 1, 2, 3 места', 'Киокушинкай-кан-каратеден 1, 2, 3 орын'],
        [2026, 'Республиканский форум педагогов: подкаст «Мамандығым – мақтанышым» — лучший', 'Педагогтердің республикалық форумы: «Мамандығым – мақтанышым» подкастында үздік'],
    ];
    foreach ($achv as [$year, $ru, $kk]) {
        if (Database::fetchValue('SELECT 1 FROM achievements WHERE title = ?', [$ru]) === null) {
            Achievement::create(['year' => $year, 'title' => $ru, 'title_kk' => $kk, 'description' => '', 'description_kk' => '',
                'media_id' => null, 'is_published' => 1]);
        }
    }

    // 7. страница «О садике» (текст из сведений)
    $aboutKk = '<p>«Атамекен» бөбекжай бақшасы Шымкент қаласының «Нұрсәт» шағынауданында орналасқан. Бөбекжай бақша 2018 жылғы қыркүйектен бастап жұмыс істейді.</p>'
        . '<p>Бүгінде балабақшадағы 18 топта 437 бала тәрбиеленуде. Оның ішінде, 2 кіші топта – 37 бала, 6 ортаңғы топта – 150 бала, 5 ересек топта – 125 бала, 5 мектепке даярлық топта – 125 бала бар.</p>'
        . '<p>Балабақшадағы қызметкерлер саны – 62, оның ішінде 30-ы педагогтар: 1-уі зерттеуші, 8 сарапшы, 14 модератор, 7-уі педагог санаттарының иегері.</p>'
        . '<p>Балабақша ғимаратында заманауи құрал-жабдықтармен қамтылған спорт, музыка залдары мен логопед, психолог, робототехника және Монтессори кабинеттері бар. Дене шынықтыру, музыка, психолог, логопед, дефектолог мамандарымен толық қамтамасыз етілген.</p>'
        . '<p>Тәрбиеленушілердің өмірі мен денсаулығының қауіпсіздігін қамтамасыз ету үшін бейне бақылау, автоматты өртке қарсы дабыл түймесі, дауыстық хабарлау жүйелері жұмыс жасап тұр.</p>'
        . '<p>Балабақша бүлдіршіндері түрлі қалалық, республикалық, халықаралық байқаулардың жеңімпаздары атанып жүр.</p>';
    if ($live) {
        $aboutKk .= '<p>Оқу жылы барысында Шымкент қаласы білім басқармасы Әдістемелік орталығымен бекітілген «Ұрпақ тәрбиесіндегі ұлттық құндылықтар», «Bir kitap», «Ерте кәсіптік бағдар беру» жобалары аясында жұмыстар жүргізіледі.</p>';
    }
    $aboutRu = '<p>Детский сад «Атамекен» расположен в микрорайоне «Нурсат» города Шымкент и работает с сентября 2018 года.</p>'
        . '<p>Сегодня в 18 группах воспитывается 437 детей: 2 младшие группы — 37 детей, 6 средних — 150, 5 старших — 125, 5 групп подготовки к школе — 125.</p>'
        . '<p>В детском саду работает 62 сотрудника, из них 30 педагогов: 1 исследователь, 8 экспертов, 14 модераторов, 7 педагогов.</p>'
        . '<p>В здании есть спортивный и музыкальный залы, кабинеты логопеда, психолога, робототехники и Монтессори. Занятия ведут специалисты по физкультуре, музыке, психолог, логопед и дефектолог.</p>'
        . '<p>Для безопасности воспитанников работают видеонаблюдение, автоматическая пожарная сигнализация и система голосового оповещения.</p>'
        . '<p>Воспитанники детского сада становятся победителями городских, республиканских и международных конкурсов.</p>';
    if ($live) {
        $aboutRu .= '<p>В течение учебного года ведётся работа по проектам «Ұрпақ тәрбиесіндегі ұлттық құндылықтар», «Bir kitap», «Ерте кәсіптік бағдар беру», утверждённым Методическим центром управления образования города Шымкент.</p>';
    }
    Database::query('UPDATE pages SET title = ?, title_kk = ?, body = ?, body_kk = ?, is_published = 1 WHERE slug = ?',
        ['О детском саде', 'Балабақша туралы', $aboutRu, $aboutKk, 'o-nas']);
    Database::query('UPDATE pages SET seo_title = ?, seo_title_kk = ?, seo_description = ?, seo_description_kk = ? WHERE slug = ?', [
        'О детском саде «Атамекен» — Шымкент, мкр. Нурсат', '«Атамекен» балабақшасы туралы — Шымкент, Нұрсәт ш.а.',
        'История, 18 групп, 437 воспитанников, спортивный и музыкальный залы, безопасность. Детский сад «Атамекен» в Шымкенте.',
        'Тарихы, 18 топ, 437 тәрбиеленуші, спорт және музыка залдары, қауіпсіздік. Шымкенттегі «Атамекен» бөбекжай бақшасы.', 'o-nas']);


    // 7а. стартовые страницы «О садике»: История, Миссия и цели, Документы учреждения, Государственные символы (тексты на основе сведений)
    $aboutExtra = [
        'istoriya' => [
            '<p>Детский сад «Атамекен» расположен в микрорайоне «Нурсат» города Шымкент и работает с сентября 2018 года.</p><p>Сегодня в 18 группах воспитывается 437 детей. Воспитанники детского сада становятся победителями городских, республиканских и международных конкурсов.</p>',
            '<p>«Атамекен» бөбекжай бақшасы Шымкент қаласының «Нұрсәт» шағынауданында орналасқан және 2018 жылғы қыркүйектен бастап жұмыс істейді.</p><p>Бүгінде 18 топта 437 бала тәрбиеленуде. Балабақша бүлдіршіндері түрлі қалалық, республикалық, халықаралық байқаулардың жеңімпаздары атанып жүр.</p>'],
        'missiya-i-celi' => [
            '<p>Наша миссия — создать для каждого ребёнка безопасную и доброжелательную среду, где он растёт, учится и раскрывает свои способности.</p><p>Цели: забота о здоровье детей, развитие речи и мышления, творчество, воспитание уважения к семье, родному языку и традициям, подготовка к школе.</p>',
            null],
    ];
    if ($live) {
        // «История» — текст из сведений; шаблонные «Миссия и цели» и «Документы учреждения» (без фактов и файлов) удаляются
        Database::query('UPDATE pages SET body = ?, body_kk = ?, is_published = 1 WHERE slug = ?', [$aboutExtra['istoriya'][0], $aboutExtra['istoriya'][1], 'istoriya']);
        foreach (['missiya-i-celi', 'dokumenty-uchrezhdeniya'] as $dropSlug) {
            $dropId = Database::fetchValue('SELECT id FROM pages WHERE slug = ?', [$dropSlug]);
            if ($dropId !== null) {
                Page::delete((int)$dropId);
            }
        }
    }
    $aboutList = array_values(array_filter(StarterContent::aboutPages(), static fn(array $sp): bool => !$live || !in_array($sp['slug'], ['missiya-i-celi', 'dokumenty-uchrezhdeniya'], true)));
    foreach ($aboutList as $sp) {
        $exists = Database::fetchValue('SELECT id FROM pages WHERE slug = ?', [$sp['slug']]);
        if ($exists === null) {
            $sp += ['is_published' => 1, 'kind' => 'regular'];
            if (isset($aboutExtra[$sp['slug']])) {
                $sp['body'] = $aboutExtra[$sp['slug']][0];
                $sp['body_kk'] = $aboutExtra[$sp['slug']][1] ?? $sp['body_kk'];
            }
            Page::create($sp);
        }
    }

    // 8. страницы аттестации (вместо стартовых) и демо-документы
    $attWanted = [
        ['Самооценка', 'Өзін-өзі бағалау'],
        ['Нормативные документы', 'Нормативтік құжаттар'],
        ['Учебные планы', 'Оқу жоспарлары'],
        ['Материально-техническая база', 'Материалдық-техникалық база'],
        ['Кадровое обеспечение', 'Кадрмен қамтамасыз ету'],
        ['Отчёты', 'Есептер'],
    ];
    foreach (['attestatsiya', 'normativnye-dokumenty', 'otchety', 'dlya-roditeley', 'monitoring', 'perspektivnyy-plan', 'godovoy-plan'] as $slug) {
        $p = Database::fetch("SELECT id FROM pages WHERE slug = ? AND kind = 'attestation'", [$slug]);
        if ($p !== null && (int)Database::fetchValue('SELECT COUNT(*) FROM documents WHERE page_id = ?', [$p['id']]) === 0) {
            Page::delete((int)$p['id']);
        }
    }
    $attIds = [];
    foreach ($attWanted as [$ru, $kk]) {
        $id = Database::fetchValue("SELECT id FROM pages WHERE title = ? AND kind = 'attestation'", [$ru]);
        if ($id === null) {
            $slug = Page::uniqueSlug(Slug::make($ru));
            $id = Attestation::create(['slug' => $slug, 'title' => $ru, 'title_kk' => $kk, 'is_published' => 1], true);
        }
        $attIds[$ru] = (int)$id;
    }

    $pdf = static function (string $title, int $pages): string {
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = [];
        $n = 3;
        $font = 3 + $pages * 2;
        for ($i = 1; $i <= $pages; $i++) {
            $kids[] = ($n) . ' 0 R';
            $stream = "BT /F1 30 Tf 70 760 Td ($title) Tj ET\nBT /F1 18 Tf 70 710 Td (Demo page $i of $pages) Tj ET\n0.78 0.27 0.10 rg 70 600 200 70 re f\n";
            $objs[$n] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 $font 0 R >> >> /Contents " . ($n + 1) . ' 0 R >>';
            $objs[$n + 1] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
            $n += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $pages >>";
        $objs[$font] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        ksort($objs);
        $out = "%PDF-1.4\n";
        $off = [];
        foreach ($objs as $num => $body) {
            $off[$num] = strlen($out);
            $out .= "$num 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $out .= 'xref' . "\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        return $out . 'trailer << /Size ' . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    };
    $docs = [
        ['Самооценка', 'Өзін-өзі бағалау есебі', 'Otchet samootsenki', 'book', 6],
        ['Нормативные документы', 'Білім беру бағдарламасы', 'Obrazovatelnaya programma', 'reader', 3],
        ['Отчёты', 'Жылдық есеп', 'Godovoy otchet', 'reader', 3],
    ];
    foreach ($live ? [] : $docs as [$pageRu, $titleKk, $titleRu, $mode, $pages]) {
        if (Database::fetchValue('SELECT 1 FROM documents WHERE page_id = ? AND title_kk = ?', [$attIds[$pageRu], $titleKk]) !== null) {
            continue;
        }
        $tmp = sys_get_temp_dir() . '/atm-seed-' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($tmp, $pdf($titleRu, $pages));
        $row = (new DocumentUploader(null, static fn(string $p): bool => true, static fn(string $a, string $b): bool => copy($a, $b)))
            ->handle(['name' => $titleRu . '.pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)], $ownerId, ['pdf']);
        @unlink($tmp);
        Document::create([
            'view_mode' => $mode, 'title' => $titleRu === 'Otchet samootsenki' ? 'Отчёт по самооценке' : ($titleRu === 'Godovoy otchet' ? 'Годовой отчёт' : 'Образовательная программа'),
            'title_kk' => $titleKk, 'page_id' => $attIds[$pageRu], 'checklist_key' => null,
            'doc_date' => '2026-09-01', 'valid_until' => null,
        ], (int)$row['id'], $ownerId);
    }
    // описания подразделов (карточки на странице «Аттестация») и примеры блоков файла
    foreach (StarterContent::attestationSections() as [$ru, $kk, $dr, $dk]) {
        Database::query("UPDATE pages SET description = ?, description_kk = ? WHERE title = ? AND kind = 'attestation' AND description = ''", [$dr, $dk, $ru]);
    }
    Database::query("UPDATE documents SET description = ?, description_kk = ? WHERE title = 'Годовой отчёт' AND description = ''",
        ['Итоги работы детского сада за учебный год', 'Оқу жылындағы балабақша жұмысының қорытындысы']);
    Database::query("UPDATE documents SET allow_download = 0 WHERE title = 'Образовательная программа'"); // пример: только просмотр, без кнопки «Скачать»
    $say('Аттестация: страниц ' . count($attIds) . ', документов ' . ($live ? 0 : count($docs)));

    // 9. новости
    $news = [
        ['news1.jpg', '2026-11-06 06:00:00',
            'Тәрбиешіміз Жұмабекқызы Әдемі республикалық форумда «Мамандығым – мақтанышым» подкастында үздік танылды',
            'Наш воспитатель Жұмабекқызы Әдемі признана лучшей в подкасте «Мамандығым – мақтанышым» на республиканском форуме',
            '2026 жылғы 6 қарашада өткен мектепке дейінгі ұйым педагогтерінің республикалық форумында тәрбиешіміз «Мамандығым – мақтанышым» подкастында үздік танылып, республикалық деңгейде марапатқа ие болды.',
            '6 ноября 2026 года на республиканском форуме педагогов дошкольных организаций воспитатель нашего детского сада стала лучшей в подкасте «Мамандығым – мақтанышым» и получила награду республиканского уровня.'],
        ['news2.jpg', '2026-11-03 06:00:00',
            '«Өнеріміз саған – Қазақстан» қалалық байқауында 3-орын',
            'Третье место в городском конкурсе «Өнеріміз саған – Қазақстан»',
            'Қазақстан Республикасы Тәуелсіздігінің 35 жылдығына арналған «Өнеріміз саған – Қазақстан» қалалық байқауында балабақша бүлдіршіндері 3-орынды иеленді.',
            'В городском конкурсе «Өнеріміз саған – Қазақстан», посвящённом 35-летию Независимости Республики Казахстан, воспитанники детского сада заняли 3-е место.'],
        ['news3.jpg', '2026-10-20 06:00:00',
            'Спортшыларымыз Киокушинкай-кан-каратеден 1, 2, 3 орындарды жеңіп алды',
            'Наши спортсмены завоевали 1, 2 и 3 места по киокушинкай-кан каратэ',
            '2026 жылы балабақша спортшылары Киокушинкай-кан-каратеден 1, 2, 3 орынды жеңіп алды.',
            'В 2026 году спортсмены детского сада завоевали 1, 2 и 3 места по киокушинкай-кан каратэ.'],
    ];
    $newsIdx = 0;
    foreach ($news as [$file, $at, $titleKk, $titleRu, $textKk, $textRu]) {
        if (Database::fetchValue('SELECT 1 FROM news WHERE title = ?', [$titleRu]) !== null) {
            continue;
        }
        $cover = $photo($file, $titleKk);
        $prep = News::prepare([
            'title_ru' => $titleRu, 'title_kk' => $titleKk, 'excerpt_ru' => $textRu, 'excerpt_kk' => $textKk,
            'body_ru' => '<p>' . $textRu . '</p>', 'body_kk' => '<p>' . $textKk . '</p>',
            'cover_media_id' => $cover, 'photos' => [$cover], 'intent' => 'submit', 'publish_mode' => 'now',
        ], null);
        if ($prep['errors']) {
            throw new RuntimeException('Новость: ' . implode('; ', $prep['errors']));
        }
        // live: настоящих дат в сведениях нет (кроме форума) — публикация «сегодня», порядок сохраняется смещением в минутах
        $prep['data']['published_at'] = $live ? gmdate('Y-m-d H:i:s', time() - 60 * (3 - $newsIdx++)) : $at;
        News::save(null, $prep['data'], $ownerId, null);
    }
    // рубрики демо-новостей (рубрики-справочник создаёт миграция 019)
    $rubricId = static fn(string $name): ?int => ($v = Database::fetchValue('SELECT id FROM news_rubrics WHERE name = ?', [$name])) !== null ? (int)$v : null;
    Database::query('UPDATE news SET rubric_id = ? WHERE title LIKE ? AND rubric_id IS NULL', [$rubricId('Достижения'), 'Наш воспитатель%']);
    Database::query('UPDATE news SET rubric_id = ? WHERE title LIKE ? AND rubric_id IS NULL', [$rubricId('Мероприятия'), 'Третье место%']);
    Database::query('UPDATE news SET rubric_id = ? WHERE title LIKE ? AND rubric_id IS NULL', [$rubricId('Достижения'), 'Наши спортсмены%']);
    // видео: ссылка на конкретный ролик канала https://www.youtube.com/@Atameken.baqshasy не передана — поле оставлено пустым
    $say('Новости: ' . count($news));

    // 10. альбомы
    $albums = [
        ['Зимняя прогулка', 'Қысқы серуен', '2026-01-20', ['alb-winter.jpg', 'group1.jpg', 'group2.jpg']],
        ['Конкурсы и победы', 'Байқаулар мен жеңістер', '2026-11-03', ['alb-contest.jpg', 'news1.jpg', 'news2.jpg', 'news3.jpg']],
        ['Наши занятия', 'Сабақтарымыз', '2026-09-15', ['alb-lessons.jpg', 'group3.jpg', 'group4.jpg', 'hero.jpg']],
        ['Праздники и игры', 'Мерекелер мен ойындар', '2026-05-01', ['alb-holiday.jpg', 'news1.jpg', 'group1.jpg']],
    ];
    $albumsCreated = false;
    if ($live) { // нейтральные названия, без выдуманных событий и дат (дата — сегодня)
        $albums = [
            ['Наши группы', 'Біздің топтар', '', ['alb-winter.jpg', 'group1.jpg', 'group2.jpg']],
            ['Конкурсы и победы', 'Байқаулар мен жеңістер', '', ['alb-contest.jpg', 'news1.jpg', 'news2.jpg', 'news3.jpg']],
            ['Наши занятия', 'Сабақтарымыз', '', ['alb-lessons.jpg', 'group3.jpg', 'group4.jpg', 'hero.jpg']],
            ['Мероприятия', 'Іс-шаралар', '', ['alb-holiday.jpg', 'news1.jpg', 'group1.jpg']],
        ];
    }
    foreach ($albums as [$ru, $kk, $date, $files]) {
        if ($live) {
            $date = gmdate('Y-m-d');
        }
        if (Database::fetchValue('SELECT 1 FROM albums WHERE title = ?', [$ru]) !== null) {
            continue;
        }
        $albumsCreated = true;
        $id = Album::create(['title' => $ru, 'title_kk' => $kk, 'description' => '', 'description_kk' => '',
            'event_date' => $date, 'is_published' => 1], $ownerId);
        Album::addMedia($id, array_map(static fn(string $f): int => $photo($f, $kk), $files));
    }
    // альбомы групп: показываются на странице группы
    Database::query('UPDATE albums SET group_id = ? WHERE title = ?', [$groupIds['Младшие группы'], $live ? 'Наши группы' : 'Зимняя прогулка']);
    Database::query('UPDATE albums SET group_id = ? WHERE title = ?', [$groupIds['Старшие группы'], 'Наши занятия']);
    // порядок альбомов: свежие по дате сверху (дальше правится перетаскиванием в админке)
    if ($albumsCreated) {
        Album::reorderAlbums(array_map('intval', array_column(Database::fetchAll('SELECT id FROM albums ORDER BY event_date DESC, id DESC'), 'id')));
    }
    // альбом привязан к новости: показывается на странице новости
    Database::query('UPDATE albums SET news_id = (SELECT id FROM news WHERE title LIKE ? LIMIT 1) WHERE title = ? AND news_id IS NULL', ['Третье место%', 'Конкурсы и победы']);
    $say('Альбомы: ' . count($albums));

    // 10а. главная из блоков: слайды, приветствие, цифры (повторный запуск ничего не дублирует)
    if ((int)Database::fetchValue('SELECT COUNT(*) FROM home_slides') === 0) {
        $slides = [
            ['hero.jpg', 'Занятие в детском саду', 'Детский сад «Атамекен»', '«Атамекен» бөбекжай бақшасы',
                'Шымкент, мкр. Нурсат · работаем с сентября 2018 года', 'Шымкент, Нұрсәт ш.а. · 2018 жылғы қыркүйектен бастап жұмыс істейміз', 'О детском саде', 'Балабақша туралы', '/o-nas'],
            ['alb-holiday.jpg', 'Мероприятия в детском саду', 'Фотогалерея', 'Фотогалерея',
                'Фотографии воспитанников и мероприятий', 'Тәрбиеленушілер мен іс-шаралардан фотолар', 'Фотогалерея', 'Фотогалерея', '/fotogalereya'],
            ['alb-lessons.jpg', 'Занятия с детьми', '18 групп, 437 воспитанников', '18 топ, 437 тәрбиеленуші',
                'Младшие, средние, старшие группы и подготовка к школе', 'Кіші, ортаңғы, ересек топтар және мектепке даярлық', 'Наши группы', 'Біздің топтар', '/gruppy'],
        ];
        if (!$live) {
            $slides[0] = ['hero.jpg', 'Занятие в детском саду', 'Счастливое детство каждого ребёнка', 'Әр баланың бақытты балалық шағы',
                'Любовь, забота и качественная подготовка к школе', 'Сүйіспеншілік, қамқорлық және мектепке сапалы дайындық', 'Документы аттестации', 'Аттестаттау құжаттары', '/attestatsiya'];
            $slides[1] = ['alb-holiday.jpg', 'Праздник в детском саду', 'Яркие праздники и события', 'Жарқын мерекелер мен іс-шаралар',
                'Фотографии с утренников и конкурсов', 'Таңертеңгі мерекелер мен байқаулардан фотолар', 'Фотогалерея', 'Фотогалерея', '/fotogalereya'];
            $slides[2] = ['alb-lessons.jpg', 'Занятия с детьми', 'Развивающие занятия каждый день', 'Күн сайынғы дамыту сабақтары',
                'Опытные педагоги и внимание к каждому ребёнку', 'Тәжірибелі педагогтар және әр балаға көңіл бөлу', 'Наши педагоги', 'Біздің педагогтар', '/pedagogi'];
        }
        foreach ($slides as [$file, $alt, $t, $tk, $st, $stk, $b, $bk, $u]) {
            \App\Models\HomeSlide::create([
                'photo_media_id' => $photo($file, $alt), 'title' => $t, 'title_kk' => $tk, 'subtitle' => $st, 'subtitle_kk' => $stk,
                'btn_text' => $b, 'btn_text_kk' => $bk, 'btn_url' => $u, 'is_published' => 1,
            ]);
        }
    }
    $g = \App\Models\HomePage::greeting();
    if (!$live && trim((string)$g['body']) === '') {
        \App\Models\HomePage::saveGreeting([
            'photo_media_id' => null, 'name' => '', 'name_kk' => '', 'role' => 'Заведующая', 'role_kk' => 'Меңгеруші',
            'body' => '<p>Добро пожаловать на сайт нашего детского сада! Мы стремимся, чтобы каждый ребёнок чувствовал себя здесь в безопасности, любим и интересен. Наши педагоги помогают малышам расти, учиться и открывать мир.</p><p>Мы всегда открыты для родителей: приходите, задавайте вопросы и участвуйте в жизни садика.</p>',
            'body_kk' => '<p>Біздің балабақшаның сайтына қош келдіңіздер! Әр бала мұнда өзін қауіпсіз, сүйікті және қызықты сезінуі үшін тырысамыз. Педагогтарымыз балаларға өсуге, оқуға және әлемді ашуға көмектеседі.</p><p>Біз ата-аналарға әрдайым ашықпыз: келіңіздер, сұрақ қойыңыздар және балабақша өміріне қатысыңыздар.</p>',
            'more_url' => '',
        ]);
    }
    if (\App\Models\HomePage::numbers() === []) {
        \App\Models\HomePage::saveAbout($live ? 'Детский сад «Атамекен» находится в микрорайоне «Нурсат» города Шымкент и работает с сентября 2018 года.'
                : 'Мы воспитываем детей с любовью и готовим их к школе. Все документы для аттестации открыты на этом сайте.',
            $live ? '«Атамекен» бөбекжай бақшасы Шымкент қаласының «Нұрсәт» шағынауданында орналасқан және 2018 жылғы қыркүйектен бастап жұмыс істейді.'
                : 'Біз балаларды сүйіспеншілікпен тәрбиелейміз және мектепке дайындаймыз. Аттестаттауға қажетті барлық құжаттар осы сайтта ашық.', [
            ['value' => '18', 'label' => 'групп', 'label_kk' => 'топ'],
            ['value' => '437', 'label' => 'детей', 'label_kk' => 'бала'],
            ['value' => '62', 'label' => 'сотрудника', 'label_kk' => 'қызметкер'],
            ['value' => '30', 'label' => 'педагогов', 'label_kk' => 'педагог'],
        ]);
    }
    if ($live) { // приветствия заведующей в сведениях нет — блок выключен, чтобы тема не подставляла чужой текст
        \App\Models\HomePage::setEnabled('greeting', false);
    }
    $say('Главная: слайды, приветствие, цифры, быстрые ссылки');

    // 11. меню: 8 пунктов макета, «Аттестаттау» с подпунктами
    $about = (int)Database::fetchValue("SELECT id FROM pages WHERE slug = 'o-nas'");
    $attChildren = array_map(static fn(string $ru): array => ['type' => 'page', 'page_id' => $attIds[$ru]], array_column($attWanted, 0));
    $main = MenuItem::normalize([
        ['type' => 'section', 'section_key' => 'home', 'title_ru' => 'Главная', 'title_kk' => 'Басты бет'],
        ['type' => 'group', 'title_ru' => 'О детском саде', 'title_kk' => 'Балабақша туралы', 'children' => array_merge(
            [['type' => 'page', 'page_id' => $about, 'title_ru' => 'Общие сведения', 'title_kk' => 'Жалпы мәлімет']],
            array_map(static fn(array $sp): array => ['type' => 'page', 'page_id' => (int)Database::fetchValue('SELECT id FROM pages WHERE slug = ?', [$sp['slug']])], $aboutList)
        )],
        ['type' => 'group', 'title_ru' => MenuItem::ATTESTATION_GROUP, 'title_kk' => 'Аттестаттау', 'children' => $attChildren],
        ['type' => 'section', 'section_key' => 'staff', 'title_ru' => 'Руководство и педагоги', 'title_kk' => 'Басшылық және педагогтар'],
        ['type' => 'section', 'section_key' => 'groups', 'title_ru' => 'Группы', 'title_kk' => 'Топтар'],
        ['type' => 'section', 'section_key' => 'news', 'title_ru' => 'Новости', 'title_kk' => 'Жаңалықтар'],
        ['type' => 'section', 'section_key' => 'gallery', 'title_ru' => 'Галерея', 'title_kk' => 'Галерея'],
        ['type' => 'section', 'section_key' => 'contacts', 'title_ru' => 'Контакты', 'title_kk' => 'Байланыс'],
    ]);
    $foot = MenuItem::normalize([
        ['type' => 'page', 'page_id' => $about, 'title_ru' => 'О детском саде', 'title_kk' => 'Балабақша туралы'],
        ['type' => 'section', 'section_key' => 'attestation', 'title_ru' => 'Аттестация', 'title_kk' => 'Аттестаттау'],
        ['type' => 'section', 'section_key' => 'staff', 'title_ru' => 'Руководство и педагоги', 'title_kk' => 'Басшылық және педагогтар'],
        ['type' => 'section', 'section_key' => 'groups', 'title_ru' => 'Группы', 'title_kk' => 'Топтар'],
        ['type' => 'section', 'section_key' => 'news', 'title_ru' => 'Новости', 'title_kk' => 'Жаңалықтар'],
        ['type' => 'section', 'section_key' => 'gallery', 'title_ru' => 'Галерея', 'title_kk' => 'Галерея'],
        ['type' => 'section', 'section_key' => 'contacts', 'title_ru' => 'Контакты', 'title_kk' => 'Байланыс'],
    ]);
    if ($main['errors'] || $foot['errors']) {
        throw new RuntimeException('Меню: ' . implode('; ', array_merge($main['errors'], $foot['errors'])));
    }
    MenuItem::replace('main', $main['items']);
    MenuItem::replace('footer', $foot['items']);
    $say('Меню: готово');

    SiteCache::flush();
    $say('Готово. Тема «atameken», язык по умолчанию — казахский. Сайт: php -S 127.0.0.1:8080 -t public public/index.php → /kk/');
} catch (Throwable $e) {
    fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . PHP_EOL . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}
