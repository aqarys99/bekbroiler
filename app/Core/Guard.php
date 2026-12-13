<?php
declare(strict_types=1);

namespace App\Core;

use Closure;
use WeakMap;

final class Guard
{
    /** @var WeakMap<Closure,array{0:string,1:?string}>|null */
    private static ?WeakMap $sections = null;
    /** Раздел текущего запроса (для режима «только просмотр» в BaseController::page). */
    private static ?string $currentSection = null;

    /** Раздел прав, с которым обёрнут обработчик (null — не обёрнут). Для теста охраны. */
    public static function sectionOf(mixed $handler): ?string
    {
        return $handler instanceof Closure && self::$sections !== null && isset(self::$sections[$handler])
            ? self::$sections[$handler][0] : null;
    }

    /** Требуемое действие (view|edit) для обработчика; null — по HTTP-методу. */
    public static function actionOf(mixed $handler): ?string
    {
        return $handler instanceof Closure && self::$sections !== null && isset(self::$sections[$handler])
            ? self::$sections[$handler][1] : null;
    }

    public static function forgetSection(): void
    {
        self::$currentSection = null;
    }

    /** Раздел текущего запроса, если у вошедшего нет права на правку в нём. */
    public static function readOnlySection(?array $user): ?string
    {
        $s = self::$currentSection;
        return $s !== null && $s !== '*' && $user !== null && !Permissions::can($user, $s, 'edit') ? $s : null;
    }

    /**
     * @param string  $section раздел из Permissions ('*' — любой вошедший)
     * @param ?string $action  view | edit; null — GET/HEAD это view, остальное edit
     */
    public static function wrap(array|Closure $handler, string $section = '*', ?string $action = null): Closure
    {
        $fn = static function (array $params = []) use ($handler, $section, $action) {
            $user = Auth::user();
            if ($user !== null) {
                Locale::forUser($user);
            }
            $isRead = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
            $json = Json::wanted();
            if ($user === null) {
                if ($json) {
                    return Json::respond(401, ['ok' => false, 'code' => 'session', 'message' => t('media.error.session')]);
                }
                $reason = Auth::endReason();
                if ($reason === 'timeout') {
                    Flash::set('info', 'auth.timeout');
                } elseif ($reason === 'version') {
                    Flash::set('info', 'auth.password_changed_elsewhere');
                }
                $login = admin_url('/login');
                if ($isRead) {
                    $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
                    redirect($login . '?next=' . rawurlencode($uri));
                }
                redirect($login);
            }
            self::$currentSection = $section;
            if (!Permissions::can($user, $section, $action ?? ($isRead ? 'view' : 'edit'))) {
                if ($json) {
                    return Json::respond(403, ['ok' => false, 'code' => 'forbidden', 'message' => t('error.403.title')]);
                }
                throw new HttpException(403);
            }
            if (!$isRead && $json) {
                // тело больше post_max_size: PHP отдаёт пустые $_POST/$_FILES — это 413, а не ложный 400
                $postMax = self::iniBytes((string)ini_get('post_max_size'));
                $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
                if ($postMax > 0 && $len > $postMax) {
                    return Json::respond(413, ['ok' => false, 'code' => 'too_large', 'message' => t('media.error.too_large', ['max' => format_bytes(min($postMax, \App\Models\Media::maxUploadBytes()))])]);
                }
            }
            if (!$isRead && !$json) {
                // тело больше post_max_size: PHP отдал пустые $_POST/$_FILES — понятная ошибка вместо ложного 400
                $postMax = self::iniBytes((string)ini_get('post_max_size'));
                $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
                if ($postMax > 0 && $len > $postMax && $_POST === [] && $_FILES === []) {
                    $uri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
                    $ref = (string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
                    $back = $ref !== '' && str_starts_with($ref, admin_url()) ? $ref : admin_url();
                    Flash::set('error', str_contains($uri, '/attestation') ? 'attestation.error.post_too_large' : 'error.post_too_large', ['max' => format_bytes($postMax)]);
                    redirect($back);
                }
            }
            if (!$isRead) {
                $token = is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null;
                if ($json && ($token === null || $token === '') && is_string($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
                    $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
                }
                if (!csrf_verify($token)) {
                    if ($json) {
                        return Json::respond(400, ['ok' => false, 'code' => 'csrf', 'message' => t('media.error.csrf')]);
                    }
                    throw new HttpException(400);
                }
            }
            if ($isRead && !$json) {
                Backup::maybeAuto(); // автокопия базы раз в сутки (без cron)
            }
            if (!$isRead) {
                // любое сохранение в админке сбрасывает кэш сайта (I-13), даже если обработчик завершится redirect()/exit
                register_shutdown_function([SiteCache::class, 'flush']);
            }
            if ($handler instanceof Closure) {
                return $handler($params);
            }
            [$class, $action] = $handler;
            return (new $class())->$action($params);
        };
        self::$sections ??= new WeakMap();
        self::$sections[$fn] = [$section, $action];
        return $fn;
    }

    /** Значение php.ini ('8M', '2G', '512K', '-1') в байтах; <= 0 — без лимита. */
    public static function iniBytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || !preg_match('/^(-?\d+)\s*([kmg]?)/i', $v, $m)) {
            return 0;
        }
        $n = (int)$m[1];
        return match (strtolower($m[2])) {
            'k' => $n * 1024,
            'm' => $n * 1024 * 1024,
            'g' => $n * 1024 * 1024 * 1024,
            default => $n,
        };
    }

    /** Допустимый адрес возврата после входа (внутри админки), иначе адрес главной админки. */
    public static function safeNext(mixed $next): string
    {
        $default = admin_url();
        if (!is_string($next) || $next === '' || strlen($next) > 500) {
            return $default;
        }
        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $next)) {
            return $default;
        }
        $path = explode('?', $next, 2)[0];
        if (str_contains($path, '//') || str_contains($path, ':') || str_contains($path, '..')) {
            return $default;
        }
        $a = $default;
        if ($path !== $a && !str_starts_with($path, $a . '/')) {
            return $default;
        }
        // не отправлять обратно на сам вход
        if ($path === admin_url('/login')) {
            return $default;
        }
        return $next;
    }
}
