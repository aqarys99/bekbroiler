<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Яндекс Карты без запросов в сеть: виджет и ссылки строятся из ссылки на организацию,
 * oid организации и координат. Короткие ссылки (/maps/-/XXXX) без oid/координат дают только кнопку «Открыть».
 */
final class YandexMap
{
    public static function isYandexUrl(string $u): bool
    {
        if (strlen($u) > 300 || preg_match('/[\s<>"\'\\\\\x00-\x1f]/', $u)) {
            return false;
        }
        $p = parse_url($u);
        if (!$p || strtolower((string)($p['scheme'] ?? '')) !== 'https' || isset($p['user'])) {
            return false;
        }
        return (bool)preg_match('/^(?:[a-z0-9-]+\.)*(?:yandex\.(?:kz|ru|com|by|uz)|ya\.ru)$/', strtolower((string)($p['host'] ?? '')));
    }

    public static function oidFromUrl(string $u): ?string
    {
        return preg_match('~/org/(?:[^/?#]+/)?(\d{5,20})(?:[/?#]|$)~', $u, $m) ? $m[1] : null;
    }

    /** "lon,lat" (пробелы допускаются) -> [lon, lat] строками, иначе null. */
    public static function parseLl(string $ll): ?array
    {
        if (!preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $ll, $m)) {
            return null;
        }
        return abs((float)$m[1]) <= 180 && abs((float)$m[2]) <= 90 ? [$m[1], $m[2]] : null;
    }

    /**
     * @return array{widget:string,open:string,route:string}|null  null — Яндекс не настроен
     */
    public static function build(string $url, string $oid = '', string $ll = ''): ?array
    {
        if (!self::isYandexUrl($url)) {
            return null;
        }
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $host = preg_match('/yandex\.(kz|ru|com|by|uz)$/', $host, $m) ? 'yandex.' . $m[1] : 'yandex.kz';
        $oid = preg_match('/^\d{5,20}$/', $oid) ? $oid : (self::oidFromUrl($url) ?? '');
        $pt = self::parseLl($ll);
        $widget = '';
        if ($oid !== '') {
            $q = ($pt ? ['ll' => $pt[0] . ',' . $pt[1]] : []) + ['mode' => 'search', 'oid' => $oid, 'ol' => 'biz', 'z' => '16'];
            $widget = 'https://' . $host . '/map-widget/v1/?' . http_build_query($q);
        } elseif ($pt) {
            $widget = 'https://' . $host . '/map-widget/v1/?' . http_build_query(['ll' => $pt[0] . ',' . $pt[1], 'z' => '16', 'pt' => $pt[0] . ',' . $pt[1] . ',pm2rdm']);
        }
        if ($pt) {
            $route = 'https://' . $host . '/maps/?' . http_build_query(['rtext' => '~' . $pt[1] . ',' . $pt[0], 'rtt' => 'auto']);
        } elseif ($oid !== '') {
            $route = 'https://' . $host . '/maps/org/' . $oid . '/?' . http_build_query(['mode' => 'routes', 'rtt' => 'auto']);
        } else {
            $route = $url;
        }
        return ['widget' => $widget, 'open' => $url, 'route' => $route];
    }

    /** Из настроек сайта. */
    public static function fromSettings(): ?array
    {
        $url = (string)setting('yandex_url', '');
        return $url === '' ? null : self::build($url, (string)setting('yandex_oid', ''), (string)setting('yandex_ll', ''));
    }

    /** Старый вариант: ссылки «Открыть» и «Маршрут» из iframe-адреса с параметром ll. */
    public static function fromEmbed(string $src): array
    {
        $out = ['open' => '', 'route' => ''];
        if (!preg_match('~^https://([a-z0-9.-]+\.)?yandex\.(kz|ru)/~i', $src)) {
            return $out;
        }
        parse_str((string)parse_url($src, PHP_URL_QUERY), $q);
        $host = (string)parse_url($src, PHP_URL_HOST);
        $pt = self::parseLl((string)($q['ll'] ?? ''));
        if ($pt) {
            $out['open'] = 'https://' . $host . '/maps/?' . http_build_query(['ll' => $pt[0] . ',' . $pt[1], 'z' => $q['z'] ?? '16', 'pt' => $pt[0] . ',' . $pt[1]]);
            $out['route'] = 'https://' . $host . '/maps/?' . http_build_query(['rtext' => '~' . $pt[1] . ',' . $pt[0], 'rtt' => 'auto']);
        }
        return $out;
    }
}
