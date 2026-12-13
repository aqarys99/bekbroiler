<?php
declare(strict_types=1);

namespace App\Core;

/** Ссылка на видео в новости: YouTube (встраивается) или Instagram (кнопка-ссылка). */
final class VideoLink
{
    private const INSTAGRAM_HOSTS = ['instagram.com', 'www.instagram.com', 'm.instagram.com', 'instagr.am', 'www.instagr.am'];

    /**
     * @return array{kind:'youtube',id:string,url:string}|array{kind:'instagram',id:string,url:string}|null
     */
    public static function parse(string $input): ?array
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }
        $yt = YouTube::parseId($input);
        if ($yt !== null) {
            return ['kind' => 'youtube', 'id' => $yt, 'url' => YouTube::watchUrl($yt)];
        }
        if (strlen($input) > 500 || preg_match('/[\x00-\x20\x7f]/', $input)) {
            return null;
        }
        $full = preg_match('#^[a-z][a-z0-9+.-]*://#i', $input) ? $input : 'https://' . $input;
        $u = parse_url($full);
        if (!is_array($u) || !in_array(strtolower((string)($u['scheme'] ?? '')), ['http', 'https'], true) || isset($u['user']) || isset($u['pass'])) {
            return null;
        }
        if (!in_array(strtolower((string)($u['host'] ?? '')), self::INSTAGRAM_HOSTS, true)) {
            return null;
        }
        if (preg_match('#^/(?:[A-Za-z0-9._]+/)?(p|reel|reels|tv)/([A-Za-z0-9_-]{5,30})/?$#', (string)($u['path'] ?? ''), $m)) {
            $kind = $m[1] === 'reels' ? 'reel' : $m[1];
            return ['kind' => 'instagram', 'id' => $m[2], 'url' => 'https://www.instagram.com/' . $kind . '/' . $m[2] . '/'];
        }
        return null;
    }
}
