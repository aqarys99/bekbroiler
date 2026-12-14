<?php
declare(strict_types=1);

namespace App\Core;

/** Заголовки безопасности для админки и публичного сайта (§9). */
final class SecurityHeaders
{
    /** Заголовки для запроса: админка — строже (нельзя встраивать, ни в какие рамки). */
    public static function build(bool $admin, bool $https, ?string $mapHost = null, bool $pdfViewer = false, bool $yandex = false): array
    {
        $frames = ["'self'", 'https://www.youtube-nocookie.com'];
        if ($mapHost !== null && $mapHost !== '') {
            $frames[] = 'https://' . $mapHost;
        }
        if ($yandex) {
            // живая карта Яндекс: виджет на yandex.kz / yandex.ru (адрес берётся из настройки «Яндекс Карты»)
            array_push($frames, 'https://yandex.kz', 'https://yandex.ru', 'https://yandex.com', 'https://yandex.by', 'https://yandex.uz');
        }
        $csp = [
            "default-src 'self'",
            "script-src 'self'",
            // стили в атрибутах style="" используются в разметке (цвета темы, полосы прогресса)
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https://img.youtube.com https://i.ytimg.com" . ($admin ? ' blob:' : ''),
            "media-src 'self'",
            "font-src 'self'",
            "connect-src 'self'",
            'frame-src ' . implode(' ', $frames),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            $admin ? "frame-ancestors 'none'" : "frame-ancestors 'self'",
        ];
        if ($pdfViewer) {
            // Страница просмотра PDF (PDF.js с нашего домена): воркер, декодеры изображений (wasm). Только здесь.
            $i = array_search("script-src 'self'", $csp, true);
            $csp[$i] = "script-src 'self' 'wasm-unsafe-eval'";
            $csp[] = "worker-src 'self' blob:";
            // docx-preview кладёт картинки и шрифты документа в blob:/data:
            $j = array_search("img-src 'self' data: https://img.youtube.com https://i.ytimg.com", $csp, true);
            if ($j !== false) {
                $csp[$j] .= ' blob:';
            }
            $k = array_search("font-src 'self'", $csp, true);
            $csp[$k] = "font-src 'self' data: blob:";
        }
        $h = [
            'Content-Security-Policy' => implode('; ', $csp),
            'X-Frame-Options' => $admin ? 'DENY' : 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
        ];
        if ($https) {
            $h['Strict-Transport-Security'] = 'max-age=15552000';
        }
        return $h;
    }

    /** /{ru,kk}/dokumenty/{id} (с учётом base_path). */
    public static function isPdfViewerPath(string $path): bool
    {
        $base = preg_quote(rtrim((string)config('base_path', ''), '/'), '~');
        return preg_match('~^' . $base . '(/(?:kk|ru))?/dokumenty/\d+/?$~', $path) === 1;
    }

    public static function isHttps(): bool
    {
        $https = (string)($_SERVER['HTTPS'] ?? '');
        return ($https !== '' && strtolower($https) !== 'off')
            || (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
            || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /** Отправить заголовки (вызывается из front controller до любого вывода). */
    public static function send(bool $withDb = true): void
    {
        if (headers_sent()) {
            return;
        }
        $path = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $adminPrefix = rtrim((string)config('base_path', ''), '/') . '/' . trim((string)config('admin_path', 'admin'), '/');
        $admin = $path === $adminPrefix || str_starts_with($path, $adminPrefix . '/');
        $host = null;
        $yandex = false;
        if ($withDb) {
            try {
                $yandex = !$admin && \App\Core\YandexMap::fromSettings() !== null;
            } catch (\Throwable $e) {
                $yandex = false;
            }
            try {
                $src = (string)\App\Models\Settings::get('map_src', '');
                $h = parse_url($src, PHP_URL_HOST);
                $host = is_string($h) && preg_match('/^[a-z0-9.-]+$/i', $h) ? $h : null;
            } catch (\Throwable $e) {
                $host = null;
            }
        }
        $pdfViewer = !$admin && self::isPdfViewerPath($path);
        foreach (self::build($admin, self::isHttps(), $host, $pdfViewer, $yandex) as $k => $v) {
            header($k . ': ' . $v);
        }
    }
}
