<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\LoginThrottle;
use App\Core\Mailer;

/** Обращения с формы обратной связи сайта (ТЗ разд. 8). */
final class Feedback
{
    /** Минимальная роль для раздела «Обращения» (позже — 'admin'; правится здесь и в app/admin_menu.php). */
    public const ROLE = 'owner';
    public const SCOPE = 'feedback';
    public const MAX_ATTEMPTS_PER_HOUR = 8;
    public const NAME_MAX = 100;
    public const PHONE_MAX = 30;
    public const MESSAGE_MAX = 2000;

    /** @return array{values:array<string,string>,errors:array<string,string>} ключи ошибок — строки темы (tt) */
    public static function validate(array $in): array
    {
        $clean = static fn(string $k, bool $multi): string => is_string($in[$k] ?? null)
            ? trim(preg_replace($multi ? '/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/u' : '/[\x00-\x1f\x7f]/u', '', str_replace("\r\n", "\n", $in[$k])) ?? '')
            : '';
        $v = ['name' => $clean('name', false), 'phone' => $clean('phone', false), 'message' => $clean('message', true)];
        $err = [];
        if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > self::NAME_MAX) {
            $err['name'] = 'form.error.name';
        }
        if (!preg_match('/^\+?[0-9][0-9 ()\-]{5,24}$/', $v['phone']) || strlen($v['phone']) > self::PHONE_MAX) {
            $err['phone'] = 'form.error.phone';
        }
        if (mb_strlen($v['message']) < 5 || mb_strlen($v['message']) > self::MESSAGE_MAX) {
            $err['message'] = 'form.error.message';
        }
        return ['values' => $v, 'errors' => $err];
    }

    public static function create(string $name, string $phone, string $message, string $lang, string $ip): int
    {
        return Database::insert('feedback', [
            'name' => $name, 'phone' => $phone, 'message' => $message,
            'lang' => $lang === 'kk' ? 'kk' : 'ru', 'status' => 'new', 'ip' => substr($ip, 0, 45),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** Письмо владельцу; ошибка не мешает сохранению (пишется в лог внутри Mailer). */
    public static function notify(int $id, string $name, string $phone, string $message, string $lang): bool
    {
        $to = (string)setting('feedback_email', '') ?: (string)setting('email', '');
        if ($to === '') {
            return false;
        }
        $site = (string)setting('site_name', '');
        $body = "Новое обращение с сайта" . ($site !== '' ? " «{$site}»" : '') . "\n\nИмя: {$name}\nТелефон: {$phone}\nЯзык сайта: {$lang}\n\n{$message}\n";
        $ok = Mailer::send($to, 'Новое обращение с сайта' . ($site !== '' ? ': ' . $site : ''), $body, $site);
        if ($ok) {
            Database::query('UPDATE feedback SET mail_sent = 1 WHERE id = ?', [$id]);
        }
        return $ok;
    }

    // ---- ограничение частоты по IP (общая таблица login_attempts, scope = feedback)
    public static function throttled(string $ip): bool
    {
        return (int)Database::fetchValue(
            'SELECT COUNT(*) FROM login_attempts WHERE scope = ? AND ip = ? AND created_at >= ?',
            [self::SCOPE, $ip, gmdate('Y-m-d H:i:s', time() - 3600)]
        ) >= self::MAX_ATTEMPTS_PER_HOUR;
    }

    public static function recordAttempt(string $ip): void
    {
        LoginThrottle::fail($ip, '', self::SCOPE);
    }

    // ---- админка
    /** @return array<int,array<string,mixed>> */
    public static function all(string $status = ''): array
    {
        if (in_array($status, ['new', 'done'], true)) {
            return Database::fetchAll('SELECT * FROM feedback WHERE status = ? ORDER BY created_at DESC, id DESC', [$status]);
        }
        return Database::fetchAll('SELECT * FROM feedback ORDER BY created_at DESC, id DESC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM feedback WHERE id = ?', [$id]);
    }

    public static function countNew(): int
    {
        try {
            return (int)Database::fetchValue("SELECT COUNT(*) FROM feedback WHERE status = 'new'");
        } catch (\Throwable) {
            return 0;
        }
    }

    /** Сменить статус; null — нет такого обращения. */
    public static function setDone(int $id, bool $done, ?int $userId): ?array
    {
        $row = self::find($id);
        if ($row === null) {
            return null;
        }
        Database::query(
            'UPDATE feedback SET status = ?, handled_at = ?, handled_by = ? WHERE id = ?',
            $done ? ['done', gmdate('Y-m-d H:i:s'), $userId, $id] : ['new', null, null, $id]
        );
        return $row;
    }

    public static function delete(int $id): ?array
    {
        $row = self::find($id);
        if ($row !== null) {
            Database::query('DELETE FROM feedback WHERE id = ?', [$id]);
        }
        return $row;
    }
}
