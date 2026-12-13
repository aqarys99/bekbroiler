<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Staff extends SectionModel
{
    protected const TABLE = 'staff';
    public const CATEGORIES = ['teacher', 'moderator', 'expert', 'researcher', 'master'];

    public static function prepare(array $in): array
    {
        $err = [];
        $cat = self::str($in, 'category');
        if ($cat !== '' && !in_array($cat, self::CATEGORIES, true)) {
            $err['category'] = t('staff.error.category');
            $cat = '';
        }
        $d = [
            'full_name'        => self::text($in, 'full_name', 150, $err, t('staff.field.full_name'), true),
            'full_name_kk'     => self::text($in, 'full_name_kk', 150, $err, t('staff.field.full_name_kk')),
            'position'         => self::text($in, 'position', 150, $err, t('staff.field.position'), true),
            'position_kk'      => self::text($in, 'position_kk', 150, $err, t('staff.field.position_kk')),
            'category'         => $cat,
            'education'        => self::text($in, 'education', 300, $err, t('staff.field.education')),
            'education_kk'     => self::text($in, 'education_kk', 300, $err, t('staff.field.education_kk')),
            'experience_total' => self::intOrNull($in, 'experience_total', 0, 70, $err, t('staff.field.experience_total')),
            'experience_years' => self::intOrNull($in, 'experience_years', 0, 70, $err, t('staff.field.experience')),
            'courses'          => self::text($in, 'courses', 2000, $err, t('staff.field.courses')),
            'courses_kk'       => self::text($in, 'courses_kk', 2000, $err, t('staff.field.courses_kk')),
            'awards'           => self::text($in, 'awards', 2000, $err, t('staff.field.awards')),
            'awards_kk'        => self::text($in, 'awards_kk', 2000, $err, t('staff.field.awards_kk')),
            'is_leader'        => !empty($in['is_leader']) ? 1 : 0,
            'photo_media_id'   => self::photoId($in, 'photo_media_id', $err),
            'is_published'     => !empty($in['is_published']) ? 1 : 0,
        ];
        $groupId = Media::parseIds($in['group_id'] ?? null)[0] ?? null;
        if ($groupId !== null && !isset(Group::options()[$groupId])) {
            $err['group_id'] = t('staff.error.group');
            $groupId = null;
        }
        return ['data' => $d, 'errors' => $err, 'group_id' => $groupId];
    }

    /** Группы сотрудника (воспитатель) — id по порядку. @return int[] */
    public static function groupIds(int $staffId): array
    {
        return array_map('intval', array_column(Database::fetchAll(
            'SELECT group_id FROM group_teachers WHERE staff_id = ? ORDER BY group_id', [$staffId]
        ), 'group_id'));
    }

    /**
     * Форма педагога выбирает одну группу; связь общая с формой группы (group_teachers).
     * Если выбранная группа уже среди текущих — остальные связи не трогаем; пусто — убираем из всех.
     */
    public static function saveGroup(int $staffId, ?int $groupId): void
    {
        Database::immediate(static function () use ($staffId, $groupId): void {
            $cur = self::groupIds($staffId);
            if ($groupId !== null && in_array($groupId, $cur, true)) {
                return;
            }
            Database::query('DELETE FROM group_teachers WHERE staff_id = ?', [$staffId]);
            if ($groupId !== null) {
                Database::insert('group_teachers', ['group_id' => $groupId, 'staff_id' => $staffId]);
            }
        });
    }

    /** Опубликованный сотрудник для страницы на сайте: photo и groups (опубликованные группы). */
    public static function publishedById(int $id): ?array
    {
        $r = Database::fetch('SELECT * FROM staff WHERE id = ? AND is_published = 1', [$id]);
        if ($r === null) {
            return null;
        }
        $r['photo'] = $r['photo_media_id'] !== null ? (Media::findMany([(int)$r['photo_media_id']])[(int)$r['photo_media_id']] ?? null) : null;
        $r['groups'] = Database::fetchAll(
            'SELECT g.id, g.name, g.name_kk FROM group_teachers gt JOIN groups g ON g.id = gt.group_id
             WHERE gt.staff_id = ? AND g.is_published = 1 ORDER BY g.sort, g.id', [$id]
        );
        return $r;
    }

    /** Многострочный текст -> строки без пустых. @return string[] */
    public static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), static fn(string $l): bool => $l !== ''));
    }

    /** Для сайта (фича 11): показанные педагоги по порядку, с photo (строка media|null). */
    public static function published(): array
    {
        $rows = self::publishedRows();
        $media = Media::findMany(array_values(array_filter(array_map(
            static fn(array $r): ?int => $r['photo_media_id'] !== null ? (int)$r['photo_media_id'] : null, $rows
        ))));
        foreach ($rows as &$r) {
            $r['photo'] = $r['photo_media_id'] !== null ? ($media[(int)$r['photo_media_id']] ?? null) : null;
        }
        unset($r);
        return $rows;
    }

    /** @return array<int,string> id => ФИО (для выбора воспитателей в группе) */
    public static function options(): array
    {
        $out = [];
        foreach (self::all() as $r) {
            $out[(int)$r['id']] = (string)$r['full_name'];
        }
        return $out;
    }
}
