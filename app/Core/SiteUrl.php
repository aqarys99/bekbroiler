<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Базовый адрес сайта для ссылок в письмах. Заголовку Host не доверяем:
 * адрес берётся из настройки site_url (superadmin), затем из config site_url (его пишет установщик),
 * иначе Host принимается только из белого списка config allowed_hosts.
 */
final class SiteUrl
{
    /** Нормализованный origin (https://host[:port]) или null, если не удалось. */
    public static function normalize(string $u): ?string
    {
        $u = trim($u);
        if ($u === '' || strlen($u) > 200 || preg_match('/[\s<>"\'\\\\\x00-\x1f]/', $u)) {
            return null;
        }
        $p = parse_url($u);
        if (!$p || !isset($p['scheme'], $p['host']) || isset($p['user']) || isset($p['query']) || isset($p['fragment'])
            || (isset($p['path']) && trim($p['path'], '/') !== '')) {
            return null;
        }
        $scheme = strtolower($p['scheme']);
        $host = strtolower($p['host']);
        if (!in_array($scheme, ['http', 'https'], true) || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host)) {
            return null;
        }
        return $scheme . '://' . $host . (isset($p['port']) ? ':' . (int)$p['port'] : '');
    }

    /** Origin сайта или null (тогда письмо со ссылкой отправлять нельзя). */
    public static function base(): ?string
    {
        foreach ([(string)setting('site_url', ''), (string)config('site_url', '')] as $cand) {
            if ($cand !== '' && ($n = self::normalize($cand)) !== null) {
                return $n;
            }
        }
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $allowed = array_map('strtolower', array_map('strval', (array)config('allowed_hosts', [])));
        if ($host !== '' && in_array($host, $allowed, true) && preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', $host)) {
            return (SecurityHeaders::isHttps() ? 'https' : 'http') . '://' . $host;
        }
        return null;
    }

    /** Origin по текущему запросу — только для записи в конфиг установщиком. */
    public static function fromRequest(): string
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '' || !preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', $host)) {
            return '';
        }
        return (SecurityHeaders::isHttps() ? 'https' : 'http') . '://' . $host;
    }
}
