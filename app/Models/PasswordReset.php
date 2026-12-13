<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Одноразовые ссылки сброса пароля. В базе только sha256 токена; срок жизни — 1 час. */
final class PasswordReset
{
    public const TTL = 3600;
    public const MAX_ACTIVE = 5;

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Выдать новый токен (прежние действующие остаются, не больше MAX_ACTIVE). Возвращает токен для письма. */
    public static function issue(int $userId, ?int $now = null): string
    {
        $now ??= time();
        $token = bin2hex(random_bytes(24));
        // действующие токены не стираем (чужой запрос не должен гасить ссылку из письма); все гасятся после успешного сброса
        Database::query('DELETE FROM password_resets WHERE expires_at < ?', [gmdate('Y-m-d H:i:s', $now - 86400)]);
        Database::query(
            'DELETE FROM password_resets WHERE user_id = ? AND id NOT IN (SELECT id FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT ?)',
            [$userId, $userId, self::MAX_ACTIVE - 1]
        );
        Database::insert('password_resets', [
            'user_id'    => $userId,
            'token_hash' => self::hash($token),
            'expires_at' => gmdate('Y-m-d H:i:s', $now + self::TTL),
            'created_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
        return $token;
    }

    /** Действующая запись (не использована, не истекла, пользователь активен) вместе с id пользователя. */
    public static function findValid(string $token, ?int $now = null): ?array
    {
        if (!preg_match('/^[A-Za-z0-9]{20,100}$/', $token)) {
            return null;
        }
        $now ??= time();
        return Database::fetch(
            'SELECT r.*, u.is_active FROM password_resets r JOIN users u ON u.id = r.user_id
             WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND u.is_active = 1',
            [self::hash($token), gmdate('Y-m-d H:i:s', $now)]
        );
    }

    /** Погасить токен; true — только для первого, кто успел (защита от повторного использования). */
    public static function consume(int $id, ?int $now = null): bool
    {
        $st = Database::query(
            'UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL',
            [gmdate('Y-m-d H:i:s', $now ?? time()), $id]
        );
        return $st->rowCount() === 1;
    }
}
