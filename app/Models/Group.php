<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HtmlSanitizer;

final class Group extends SectionModel
{
    protected const TABLE = 'groups';
    public const AGE_CATEGORIES = ['nursery', 'junior', 'middle', 'senior', 'preschool'];
    public const LANGS = ['kk', 'ru'];
    public const SCHEDULE_MAX = 30;
    public const DESC_MAX = 20000;

    public static function prepare(array $in): array
    {
        $err = [];
        $teachers = [];
        $known = Staff::options();
        foreach (Media::parseIds($in['teacher_ids'] ?? []) as $id) {
            if (isset($known[$id])) {
                $teachers[] = $id;
            }
        }
        $age = self::str($in, 'age_category');
        if ($age !== '' && !in_array($age, self::AGE_CATEGORIES, true)) {
            $err['age_category'] = t('groups.error.age_category');
            $age = '';
        }
        $lang = self::str($in, 'lang');
        if ($lang !== '' && !in_array($lang, self::LANGS, true)) {
            $err['lang'] = t('groups.error.lang');
            $lang = '';
        }
        $assistant = Media::parseIds($in['assistant_id'] ?? null)[0] ?? null;
        if ($assistant !== null && !isset($known[$assistant])) {
            $err['assistant_id'] = t('groups.error.assistant');
            $assistant = null;
        }
        $albums = [];
        $knownAlbums = self::albumOptions();
        foreach (Media::parseIds($in['album_ids'] ?? []) as $id) {
            if (isset($knownAlbums[$id])) {
                $albums[] = $id;
            }
        }
        $d = [
            'name'           => self::text($in, 'name', 100, $err, t('groups.field.name'), true),
            'name_kk'        => self::text($in, 'name_kk', 100, $err, t('groups.field.name_kk')),
            'age_category'   => $age,
            'age_range'      => self::text($in, 'age_range', 50, $err, t('groups.field.age')),
            'age_range_kk'   => self::text($in, 'age_range_kk', 50, $err, t('groups.field.age_kk')),
            'lang'           => $lang,
            'children_count' => self::intOrNull($in, 'children_count', 0, 1000, $err, t('groups.field.children')),
            'assistant_id'   => $assistant,
            'photo_media_id' => self::photoId($in, 'photo_media_id', $err),
            'is_published'   => !empty($in['is_published']) ? 1 : 0,
        ];
        foreach (['description', 'description_kk'] as $k) {
            $raw = self::str($in, $k);
            if (strlen($raw) > self::DESC_MAX * 3) {
                $err[$k] = t('groups.error.desc_long');
                $d[$k] = '';
                continue;
            }
            $d[$k] = HtmlSanitizer::clean($raw);
            if (strlen($d[$k]) > self::DESC_MAX) {
                $err[$k] = t('groups.error.desc_long');
            }
        }
        [$schedule, $rowErr] = self::parseSchedule($in);
        if ($rowErr) {
            $err['schedule'] = t('groups.error.schedule');
            foreach ($rowErr as $n => $msg) {
                $err['schedule_row_' . $n] = $msg;
            }
        }
        if (count($schedule) > self::SCHEDULE_MAX) {
            $err['schedule'] = t('pages.error.schedule_many', ['max' => self::SCHEDULE_MAX]);
        }
        return ['data' => $d, 'errors' => $err, 'teachers' => $teachers, 'schedule' => $schedule, 'albums' => $albums];
    }

    /** @return array{0:array<int,array{time_range:string,text:string,text_kk:string}>,1:array<int,string>} */
    private static function parseSchedule(array $in): array
    {
        $rows = [];
        $rowErr = [];
        $texts = (array)($in['sched_text'] ?? []);
        $kks = (array)($in['sched_text_kk'] ?? []);
        foreach ((array)($in['sched_time'] ?? []) as $i => $time) {
            $t1 = trim(is_string($time) ? $time : '');
            $t2 = trim(is_string($texts[$i] ?? null) ? $texts[$i] : '');
            $t3 = trim(is_string($kks[$i] ?? null) ? $kks[$i] : '');
            if ($t1 === '' && $t2 === '' && $t3 === '') {
                continue;
            }
            $n = count($rows);
            if ($t1 === '' || $t2 === '') {
                $rowErr[$n] = t('pages.error.schedule_row');
            } elseif (mb_strlen($t1) > 30 || mb_strlen($t2) > 200 || mb_strlen($t3) > 200) {
                $rowErr[$n] = t('pages.error.schedule_long');
            }
            $rows[] = ['time_range' => $t1, 'text' => $t2, 'text_kk' => $t3];
        }
        return [$rows, $rowErr];
    }

    /** @return array<int,string> id => название (все альбомы, для выбора в форме группы) */
    public static function albumOptions(): array
    {
        $out = [];
        foreach (Database::fetchAll('SELECT id, title FROM albums ORDER BY title, id') as $r) {
            $out[(int)$r['id']] = (string)$r['title'];
        }
        return $out;
    }

    /** @return array<int,string> id => название группы (для выбора группы в формах педагога и альбома) */
    public static function options(): array
    {
        $out = [];
        foreach (self::all() as $r) {
            $out[(int)$r['id']] = (string)$r['name'];
        }
        return $out;
    }

    /** @return int[] id альбомов, привязанных к группе */
    public static function albumIds(int $groupId): array
    {
        return array_map('intval', array_column(
            Database::fetchAll('SELECT id FROM albums WHERE group_id = ? ORDER BY id', [$groupId]), 'id'
        ));
    }

    /** Привязка альбомов: выбранные получают group_id, снятые — null (чужие группы выбранных альбомов перезаписываются). */
    public static function saveAlbums(int $groupId, array $ids): void
    {
        Database::immediate(static function () use ($groupId, $ids): void {
            Database::query('UPDATE albums SET group_id = NULL WHERE group_id = ?', [$groupId]);
            foreach (array_unique(array_map('intval', $ids)) as $aid) {
                Database::query('UPDATE albums SET group_id = ? WHERE id = ?', [$groupId, $aid]);
            }
        });
    }

    /** @return array<int,array{time_range:string,text:string,text_kk:string}> */
    public static function schedule(int $groupId): array
    {
        return Database::fetchAll('SELECT time_range, text, text_kk FROM group_schedule WHERE group_id = ? ORDER BY sort, id', [$groupId]);
    }

    public static function saveSchedule(int $groupId, array $rows): void
    {
        Database::immediate(static function () use ($groupId, $rows): void {
            Database::query('DELETE FROM group_schedule WHERE group_id = ?', [$groupId]);
            foreach (array_values($rows) as $pos => $r) {
                Database::insert('group_schedule', $r + ['group_id' => $groupId, 'sort' => $pos + 1]);
            }
        });
    }

    public static function delete(int $id): ?array
    {
        Database::query('UPDATE albums SET group_id = NULL WHERE group_id = ?', [$id]);
        return parent::delete($id);
    }

    /** Опубликованная группа для страницы сайта: photo, teachers, assistant, schedule, albums. */
    public static function publishedById(int $id): ?array
    {
        $r = Database::fetch('SELECT * FROM groups WHERE id = ? AND is_published = 1', [$id]);
        if ($r === null) {
            return null;
        }
        [$r] = self::withPhotos(self::withTeachers([$r], true));
        $r['assistant'] = $r['assistant_id'] !== null ? Database::fetch(
            'SELECT id, full_name, full_name_kk, position, position_kk FROM staff WHERE id = ? AND is_published = 1', [(int)$r['assistant_id']]
        ) : null;
        $r['schedule'] = self::schedule($id);
        $r['albums'] = Album::publishedForGroup($id);
        return $r;
    }

    /** @return int[] */
    public static function teacherIds(int $groupId): array
    {
        return array_map('intval', array_column(
            Database::fetchAll('SELECT staff_id FROM group_teachers WHERE group_id = ? ORDER BY staff_id', [$groupId]), 'staff_id'
        ));
    }

    public static function saveTeachers(int $groupId, array $ids): void
    {
        Database::immediate(static function () use ($groupId, $ids): void {
            Database::query('DELETE FROM group_teachers WHERE group_id = ?', [$groupId]);
            foreach (array_unique($ids) as $sid) {
                Database::insert('group_teachers', ['group_id' => $groupId, 'staff_id' => (int)$sid]);
            }
        });
    }

    /** Для списка админки: к каждой группе добавлены teachers (ФИО). */
    public static function allWithTeachers(): array
    {
        return self::withTeachers(self::all());
    }

    /** Для сайта (фича 11): показанные группы по порядку, teachers = показанные педагоги (full_name, position). */
    public static function published(): array
    {
        return self::withPhotos(self::withTeachers(self::publishedRows(), true));
    }

    private static function withPhotos(array $rows): array
    {
        $media = Media::findMany(array_values(array_filter(array_map(
            static fn(array $r): ?int => $r['photo_media_id'] !== null ? (int)$r['photo_media_id'] : null, $rows
        ))));
        foreach ($rows as &$r) {
            $r['photo'] = $r['photo_media_id'] !== null ? ($media[(int)$r['photo_media_id']] ?? null) : null;
        }
        unset($r);
        return $rows;
    }

    private static function withTeachers(array $rows, bool $onlyPublished = false): array
    {
        foreach ($rows as &$r) {
            $r['teachers'] = Database::fetchAll(
                'SELECT s.id, s.full_name, s.full_name_kk, s.position, s.position_kk FROM group_teachers gt JOIN staff s ON s.id = gt.staff_id
                 WHERE gt.group_id = ?' . ($onlyPublished ? ' AND s.is_published = 1' : '') . ' ORDER BY s.sort, s.id',
                [(int)$r['id']]
            );
        }
        unset($r);
        return $rows;
    }
}
