<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Справочник рубрик новостей (ТЗ разд. 6): название РУС/ҚАЗ. */
final class NewsRubric
{
    public const NAME_MAX = 60;

    /** @return array<int,array{id:int,name:string,name_kk:string,sort:int,news_count:int}> */
    public static function all(): array
    {
        $rows = Database::fetchAll(
            'SELECT r.*, (SELECT COUNT(*) FROM news n WHERE n.rubric_id = r.id) AS news_count FROM news_rubrics r ORDER BY r.sort, r.id'
        );
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['news_count'] = (int)$r['news_count'];
        }
        unset($r);
        return $rows;
    }

    /** [id => название на русском] для выпадающего списка. @return array<int,string> */
    public static function options(): array
    {
        $o = [];
        foreach (self::all() as $r) {
            $o[$r['id']] = $r['name'];
        }
        return $o;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM news_rubrics WHERE id = ?', [$id]);
    }

    /** Название на языке сайта (казахское, если заполнено). */
    public static function label(array $row, bool $kk): string
    {
        $kkName = trim((string)($row['name_kk'] ?? ''));
        return $kk && $kkName !== '' ? $kkName : (string)$row['name'];
    }

    /** @return array{data:array{name:string,name_kk:string},errors:array<string,string>} */
    public static function prepare(array $in, ?int $exceptId = null): array
    {
        $line = static fn(string $k): string => trim((string)preg_replace('/\s+/u', ' ', is_string($in[$k] ?? null) ? $in[$k] : ''));
        $d = ['name' => $line('name'), 'name_kk' => $line('name_kk')];
        $err = [];
        if ($d['name'] === '') {
            $err['name'] = t('rubric.error.name_required');
        } elseif (mb_strlen($d['name']) > self::NAME_MAX) {
            $err['name'] = t('rubric.error.name_long', ['max' => self::NAME_MAX]);
        } elseif (self::dupe($d['name'], $exceptId)) {
            $err['name'] = t('rubric.error.duplicate');
        }
        if (mb_strlen($d['name_kk']) > self::NAME_MAX) {
            $err['name_kk'] = t('rubric.error.name_long', ['max' => self::NAME_MAX]);
        }
        return ['data' => $d, 'errors' => $err];
    }

    /** Дубль без учёта регистра (SQLite lower() не знает кириллицы — сравниваем в PHP). */
    private static function dupe(string $name, ?int $exceptId): bool
    {
        foreach (self::all() as $r) {
            if ($r['id'] !== $exceptId && mb_strtolower($r['name']) === mb_strtolower($name)) {
                return true;
            }
        }
        return false;
    }

    public static function create(array $data): int
    {
        return Database::insert('news_rubrics', $data + ['sort' => (int)Database::fetchValue('SELECT COALESCE(MAX(sort), 0) + 1 FROM news_rubrics')]);
    }

    public static function update(int $id, array $data): void
    {
        Database::query('UPDATE news_rubrics SET name = ?, name_kk = ? WHERE id = ?', [$data['name'], $data['name_kk'], $id]);
    }

    public static function usageCount(int $id): int
    {
        return (int)Database::fetchValue('SELECT COUNT(*) FROM news WHERE rubric_id = ?', [$id]);
    }

    /** Удалить можно только неиспользуемую рубрику. @return bool false — рубрика используется */
    public static function delete(int $id): bool
    {
        return Database::immediate(function () use ($id): bool {
            if (self::usageCount($id) > 0) {
                return false;
            }
            Database::query('DELETE FROM news_rubrics WHERE id = ?', [$id]);
            return true;
        });
    }
}
