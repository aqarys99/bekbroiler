<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Единственное место правды о правах: роль × раздел × действие.
 * Роли: superadmin (разработчик), admin (администратор садика), editor (редактор).
 * Действия: view — открыть/просмотреть; edit — создать, изменить, удалить, любой POST.
 */
final class Permissions
{
    public const SUPERADMIN = 'superadmin';
    public const ADMIN = 'admin';
    public const EDITOR = 'editor';
    public const ROLES = [self::SUPERADMIN, self::ADMIN, self::EDITOR];

    private const ALL = [self::SUPERADMIN, self::ADMIN, self::EDITOR];
    private const STAFF = [self::SUPERADMIN, self::ADMIN];
    private const DEV = [self::SUPERADMIN];

    /** Раздел => [view => роли, edit => роли]. Раздел '*' — любой вошедший. */
    private const MATRIX = [
        '*'            => ['view' => self::ALL,   'edit' => self::ALL],
        // редактор правит новости, фотогалерею и медиатеку
        'news'         => ['view' => self::ALL,   'edit' => self::ALL],
        'gallery'      => ['view' => self::ALL,   'edit' => self::ALL],
        'media'        => ['view' => self::ALL,   'edit' => self::ALL],
        // остальной контент: редактор только смотрит
        'videos'       => ['view' => self::ALL,   'edit' => self::STAFF],
        'documents'    => ['view' => self::ALL,   'edit' => self::STAFF],
        'attestation'  => ['view' => self::ALL,   'edit' => self::STAFF],
        'pages'        => ['view' => self::ALL,   'edit' => self::STAFF],
        'staff'        => ['view' => self::ALL,   'edit' => self::STAFF],
        'groups'       => ['view' => self::ALL,   'edit' => self::STAFF],
        'achievements' => ['view' => self::ALL,   'edit' => self::STAFF],
        'reviews'      => ['view' => self::ALL,   'edit' => self::STAFF],
        'home'         => ['view' => self::ALL,   'edit' => self::STAFF],
        'menus'        => ['view' => self::ALL,   'edit' => self::STAFF],
        'translations' => ['view' => self::ALL,   'edit' => self::STAFF],
        // обращения содержат телефоны родителей — редактору не показываем
        'feedback'     => ['view' => self::STAFF, 'edit' => self::STAFF],
        'settings'     => ['view' => self::STAFF, 'edit' => self::STAFF],
        'users'        => ['view' => self::STAFF, 'edit' => self::STAFF],
        // технические настройки (тема, квота диска), резервные копии, журнал, обновления
        'settings_tech' => ['view' => self::DEV,  'edit' => self::DEV],
        'backups'      => ['view' => self::DEV,   'edit' => self::DEV],
        'audit'        => ['view' => self::DEV,   'edit' => self::DEV],
    ];

    /** Ключи настроек сайта, которые меняет только superadmin. */
    public const TECH_SETTINGS = ['theme', 'disk_quota_mb', 'site_url'];

    public static function roleOf(array|string|null $who): string
    {
        $role = is_array($who) ? (string)($who['role'] ?? '') : (string)$who;
        return in_array($role, self::ROLES, true) ? $role : '';
    }

    public static function sections(): array
    {
        return array_keys(self::MATRIX);
    }

    /** @param array|string|null $who пользователь или роль */
    public static function can(array|string|null $who, string $section, string $action = 'view'): bool
    {
        $role = self::roleOf($who);
        $rule = self::MATRIX[$section][$action] ?? null;
        return $role !== '' && $rule !== null && in_array($role, $rule, true);
    }

    /** Роли, которые $actor вправе назначать (создавая или меняя пользователей). */
    public static function assignableRoles(array|string|null $actor): array
    {
        return match (self::roleOf($actor)) {
            self::SUPERADMIN => self::ROLES,
            self::ADMIN => [self::EDITOR],
            default => [],
        };
    }

    /** Может ли $actor менять/блокировать/сбрасывать пароль пользователя с ролью $targetRole. */
    public static function canManage(array|string|null $actor, string $targetRole): bool
    {
        return match (self::roleOf($actor)) {
            self::SUPERADMIN => true,
            self::ADMIN => $targetRole === self::EDITOR,
            default => false,
        };
    }

    /** Отрезает у страницы «только для просмотра» формы изменения и кнопки добавления/правки. */
    public static function stripEditControls(string $html): string
    {
        $html = preg_replace('~<form\b[^>]*\bmethod="post"[^>]*>.*?</form>~is', '', $html) ?? $html;
        $html = preg_replace('~<a\b[^>]*\bdata-testid="[^"]*-(?:add|new|create|edit|choose)(?:-[a-z]+)?"[^>]*>.*?</a>~is', '', $html) ?? $html;
        $html = preg_replace('~<button\b[^>]*\bdata-testid="[^"]*-(?:add|new|create|edit|choose)(?:-[a-z]+)?"[^>]*>.*?</button>~is', '', $html) ?? $html;
        return $html;
    }
}
