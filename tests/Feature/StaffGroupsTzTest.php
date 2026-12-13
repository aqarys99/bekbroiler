<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\SiteCache;
use App\Media\SectionsUsageProvider;
use App\Models\Album;
use App\Models\Group;
use App\Models\Settings;
use App\Models\Staff;
use App\Site\Ctx;
use App\Site\Theme;
use Tests\TestCase;

/** ТЗ разд. 3–4: поля педагогов и групп, связи педагог-группа и альбом-группа, страницы сайта. */
final class StaffGroupsTzTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::reset();
        Config::set(['base_path' => '']);
        $this->freshDatabase();
        Theme::resetStringCache();
        Settings::set('theme', 'atameken');
        Ctx::init('ru');
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_GET = [];
        Theme::resetStringCache();
        Ctx::init('ru');
        parent::tearDown();
    }

    private function staff(string $name, array $over = []): int
    {
        $p = Staff::prepare($over + ['full_name' => $name, 'position' => 'Воспитатель', 'is_published' => '1']);
        $this->assertSame([], $p['errors']);
        $id = Staff::create($p['data']);
        Staff::saveGroup($id, $p['group_id']);
        return $id;
    }

    private function group(string $name, array $over = []): int
    {
        $p = Group::prepare($over + ['name' => $name, 'is_published' => '1']);
        $this->assertSame([], $p['errors']);
        $id = Group::create($p['data']);
        Group::saveTeachers($id, $p['teachers']);
        Group::saveSchedule($id, $p['schedule']);
        Group::saveAlbums($id, $p['albums']);
        return $id;
    }

    private function page(string $path): string
    {
        $_SERVER['REQUEST_URI'] = $path;
        $path = explode('?', $path)[0];
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        $res = $r->resolve('GET', $path);
        SiteCache::flush();
        return (string)($res['handler'])($res['params'] ?? []);
    }

    public function testStaffFieldsAndValidation(): void
    {
        $bad = Staff::prepare(['full_name' => 'А', 'position' => 'Б', 'category' => 'nope', 'experience_total' => '99', 'group_id' => '777']);
        $this->assertArrayHasKey('category', $bad['errors']);
        $this->assertArrayHasKey('experience_total', $bad['errors']);
        $this->assertArrayHasKey('group_id', $bad['errors']);
        $id = $this->staff('Иванова', ['is_leader' => '1', 'category' => 'master', 'experience_total' => '20', 'experience_years' => '15',
            'courses' => "Курс 1\nКурс 2", 'awards_kk' => 'Марапат']);
        $row = Staff::find($id);
        $this->assertSame(1, (int)$row['is_leader']);
        $this->assertSame(20, (int)$row['experience_total']);
        $this->assertSame(15, (int)$row['experience_years']);
        $this->assertSame(['Курс 1', 'Курс 2'], Staff::lines((string)$row['courses']));
    }

    public function testStaffGroupSharedWithGroupForm(): void
    {
        $g1 = $this->group('Г1');
        $g2 = $this->group('Г2');
        $s = $this->staff('Петрова', ['group_id' => (string)$g1]);
        $this->assertSame([$g1], Staff::groupIds($s));
        $this->assertSame([$s], Group::teacherIds($g1));
        // выбор в форме группы виден в форме педагога
        Group::saveTeachers($g2, [$s]);
        $this->assertSame([$g1, $g2], Staff::groupIds($s));
        Staff::saveGroup($s, $g2);          // выбранная уже среди текущих — ничего не меняем
        $this->assertSame([$g1, $g2], Staff::groupIds($s));
        Staff::saveGroup($s, null);
        $this->assertSame([], Staff::groupIds($s));
    }

    public function testGroupValidationAndSchedule(): void
    {
        $bad = Group::prepare(['name' => 'X', 'age_category' => 'old', 'lang' => 'en', 'assistant_id' => '555',
            'sched_time' => ['08:00'], 'sched_text' => ['']]);
        foreach (['age_category', 'lang', 'assistant_id', 'schedule'] as $k) {
            $this->assertArrayHasKey($k, $bad['errors']);
        }
        $a = $this->staff('Помощник');
        $id = $this->group('Ясли', ['age_category' => 'nursery', 'lang' => 'kk', 'assistant_id' => (string)$a,
            'description' => '<p>ok</p><script>x</script>',
            'sched_time' => ['08:00', '', '09:00'], 'sched_text' => ['Завтрак', '', 'Игры'], 'sched_text_kk' => ['Таңғы ас', '', '']]);
        $row = Group::find($id);
        $this->assertSame('nursery', $row['age_category']);
        $this->assertSame('kk', $row['lang']);
        $this->assertSame($a, (int)$row['assistant_id']);
        $this->assertStringNotContainsString('script', (string)$row['description']);
        $sch = Group::schedule($id);
        $this->assertSame(['Завтрак', 'Игры'], array_column($sch, 'text'));
        Group::saveSchedule($id, [['time_range' => '10:00', 'text' => 'Прогулка', 'text_kk' => '']]);
        $this->assertCount(1, Group::schedule($id));
    }

    public function testAlbumGroupLinkBothWays(): void
    {
        $g = $this->group('Старшая');
        $p = Album::prepare(['title' => 'Альбом', 'group_id' => (string)$g, 'is_published' => '1']);
        $this->assertSame($g, $p['data']['group_id']);
        $aid = Album::create($p['data'], null);
        $this->assertSame([$aid], Group::albumIds($g));
        $this->assertSame([], Album::prepare(['title' => 'Б', 'group_id' => '999'])['errors']);
        $this->assertNull(Album::prepare(['title' => 'Б', 'group_id' => '999'])['data']['group_id']);
        $a2 = Album::create(Album::prepare(['title' => 'Второй'])['data'], null);
        Group::saveAlbums($g, [$a2]);
        $this->assertSame([$a2], Group::albumIds($g));
        Group::delete($g);
        $this->assertNull(Album::find($a2)['group_id']);
    }

    public function testGroupPhotoUsage(): void
    {
        $mid = $this->insertImage();
        $g = $this->group('С фото', ['photo_media_id' => (string)$mid]);
        $u = (new SectionsUsageProvider())->find([$mid]);
        $this->assertSame(admin_url('/groups/' . $g), $u[$mid][0]['url']);
    }

    private function insertImage(): int
    {
        $n = bin2hex(random_bytes(4)) . '.jpg';
        return (int)Database::insert('media', ['type' => 'image', 'original_name' => $n, 'path' => 'x/' . $n, 'mime' => 'image/jpeg',
            'size' => 5, 'source_size' => 5, 'variants' => '{}']);
    }

    public function testStaffSiteLeadersFiltersAndDetail(): void
    {
        $this->group('Звёздочки');
        $g = (int)Database::fetchValue('SELECT id FROM groups LIMIT 1');
        $lead = $this->staff('Заведующая Анна', ['position' => 'Заведующая', 'is_leader' => '1']);
        $t1 = $this->staff('Воспитатель Мария', ['position' => 'Воспитатель', 'category' => 'expert', 'group_id' => (string)$g, 'courses' => 'Курс А']);
        $this->staff('Музыкант Олег', ['position' => 'Музыкальный руководитель', 'category' => 'teacher']);
        $html = $this->page('/ru/pedagogi');
        $this->assertStringContainsString('data-testid="staff-leaders"', $html);
        $this->assertLessThan(strpos($html, 'Воспитатель Мария'), strpos($html, 'Заведующая Анна'));
        $_GET = ['category' => 'expert'];
        $html = $this->page('/ru/pedagogi?category=expert');
        $this->assertStringContainsString('Воспитатель Мария', $html);
        $this->assertStringNotContainsString('Музыкант Олег', $html);
        $this->assertStringNotContainsString('data-testid="staff-leaders"', $html);
        $_GET = ['position' => 'Музыкальный руководитель'];
        $html = $this->page('/ru/pedagogi?position=x');
        $this->assertStringContainsString('Музыкант Олег', $html);
        $this->assertStringNotContainsString('Воспитатель Мария', $html);
        $_GET = ['position' => 'не существует'];
        $this->assertStringContainsString('Воспитатель Мария', $this->page('/ru/pedagogi?position=y'));
        $_GET = [];
        $d = $this->page('/ru/pedagogi/' . $t1);
        $this->assertStringContainsString('Курс А', $d);
        $this->assertStringContainsString('/ru/gruppy/' . $g, $d);
        Staff::setPublished($lead, false);
        $this->expectException(HttpException::class);
        $this->page('/ru/pedagogi/' . $lead);
    }

    public function testGroupSitePage(): void
    {
        $t = $this->staff('Тәрбиеші Айжан');
        $a = $this->staff('Помощница Света');
        $g = $this->group('Бөбектер', ['age_category' => 'junior', 'lang' => 'kk', 'assistant_id' => (string)$a, 'teacher_ids' => [(string)$t],
            'sched_time' => ['09:00'], 'sched_text' => ['Занятие']]);
        $aid = Album::create(Album::prepare(['title' => 'Утренник группы', 'group_id' => (string)$g, 'is_published' => '1'])['data'], null);
        $html = $this->page('/ru/gruppy/' . $g);
        $this->assertStringContainsString('Тәрбиеші Айжан', $html);
        $this->assertStringContainsString('/ru/pedagogi/' . $a, $html);
        $this->assertStringContainsString('Занятие', $html);
        $this->assertStringContainsString('Утренник группы', $html);
        $this->assertStringContainsString('/ru/gruppy/' . $g, $this->page('/ru/gruppy'));
        Album::setPublished($aid, false);
        $this->assertStringNotContainsString('Утренник группы', $this->page('/ru/gruppy/' . $g));
        Group::setPublished($g, false);
        $this->expectException(HttpException::class);
        $this->page('/ru/gruppy/' . $g);
    }

    public function testMigrationMapsFreeCategories(): void
    {
        $sql = (string)file_get_contents(ROOT . '/migrations/017_staff_groups_tz.sql');
        $this->assertStringContainsString("'moderator'", $sql);
        $map = static fn(string $v): string => (string)Database::fetchValue(
            "SELECT CASE WHEN ? IN ('teacher','moderator','expert','researcher','master') THEN ? WHEN ? LIKE '%одератор%' THEN 'moderator'
              WHEN ? LIKE '%ксперт%' OR ? LIKE '%арапшы%' THEN 'expert' WHEN ? LIKE '%сследоват%' OR ? LIKE '%зерттеуші%' THEN 'researcher'
              WHEN ? LIKE '%астер%' OR ? LIKE '%шебер%' THEN 'master' WHEN ? LIKE '%едагог%' THEN 'teacher' ELSE '' END",
            array_fill(0, 10, $v)
        );
        $this->assertSame('moderator', $map('Педагог-модератор'));
        $this->assertSame('expert', $map('Педагог-сарапшы'));
        $this->assertSame('researcher', $map('Педагог-зерттеуші'));
        $this->assertSame('', $map('Республикалық форум жүлдегері'));
    }
}
