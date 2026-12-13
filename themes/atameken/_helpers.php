<?php
/** Вспомогательные функции темы «Атамекен» (иконки, дата). Подключать: require_once Theme::find('_helpers'). */

if (!function_exists('atm_icon')) {
    /** Линейная иконка 24x24. Имя из списка; неизвестное — пусто. */
    function atm_icon(string $name, int $size = 22): string
    {
        static $p = [
            'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
            'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
            'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'chevron' => '<path d="m6 9 6 6 6-6"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
            'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
            'smile' => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>',
            'news' => '<path d="M4 4h13a2 2 0 0 1 2 2v14H6a2 2 0 0 1-2-2z"/><path d="M19 8h2v10a2 2 0 0 1-2 2M8 8h7M8 12h7M8 16h4"/>',
            'camera' => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
            'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
            'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13.9 17 23l-5-3-5 3 1.5-9.1"/>',
            'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
            'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
            'reader' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
            'route' => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
            'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
            'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'back' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
            'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
            'youtube' => '<path d="M22.5 6.4a2.8 2.8 0 0 0-2-2C18.8 4 12 4 12 4s-6.8 0-8.5.4a2.8 2.8 0 0 0-2 2C1 8.1 1 12 1 12s0 3.9.5 5.6a2.8 2.8 0 0 0 2 2C5.2 20 12 20 12 20s6.8 0 8.5-.4a2.8 2.8 0 0 0 2-2c.5-1.7.5-5.6.5-5.6s0-3.9-.5-5.6z"/><path d="m10 15 5-3-5-3z"/>',
            'telegram' => '<path d="M22 3 2 11l6 2.5L10 20l3-4 5 4z"/><path d="m8 13.5 10-8"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20z"/>',
        ];
        if (!isset($p[$name])) {
            return '';
        }
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[$name] . '</svg>';
    }
}

if (!function_exists('atm_date')) {
    /** Дата «6 қараша 2026» / «6 ноября 2026» из строки YYYY-MM-DD[ HH:MM:SS] (местное время). */
    function atm_date(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($datetime === '' || $ts === false) {
            return '';
        }
        return (int)date('j', $ts) . ' ' . tt('month.' . (int)date('n', $ts)) . ' ' . date('Y', $ts);
    }
}

if (!function_exists('atm_local_date')) {
    /** То же для UTC-даты из БД: переводится в часовой пояс сайта. */
    function atm_local_date(string $utc): string
    {
        return $utc === '' ? '' : atm_date(\App\Core\Clock::toLocal($utc)->format('Y-m-d H:i:s'));
    }
}

if (!function_exists('atm_tint')) {
    /** Цвет карточки по номеру (по кругу): [фон подложки, цвет значка, цвет бейджа, цвет текста бейджа]. */
    function atm_tint(int $i): array
    {
        static $t = [
            ['#FFE8DC', '#C9441A', '#C9441A', '#FFFFFF'],
            ['#DDF3F1', '#0E8079', '#0E8079', '#FFFFFF'],
            ['#FFF1C9', '#8A6100', '#FFC531', '#22284A'],
            ['#ECE6FF', '#6A4FD0', '#6A4FD0', '#FFFFFF'],
        ];
        return $t[$i % 4];
    }
}

if (!function_exists('atm_socials')) {
    /** Соцсети из настроек (только http/https): [[key, url], ...]. YouTube читается напрямую из настройки «youtube». */
    function atm_socials(): array
    {
        $out = [];
        foreach (['instagram', 'facebook', 'youtube', 'telegram', 'twogis'] as $k) {
            $u = (string)setting($k, '');
            if (preg_match('~^https?://~i', $u)) {
                $out[] = [$k, $u];
            }
        }
        return $out;
    }
}

if (!function_exists('atm_tel')) {
    function atm_tel(string $phone): string
    {
        $d = preg_replace('/[^0-9+]/', '', $phone) ?? '';
        if (str_starts_with($d, '8') && strlen($d) === 11) {
            $d = '+7' . substr($d, 1);
        }
        return $d;
    }
}

if (!function_exists('atm_logo_mark')) {
    /** Знак по умолчанию (если логотип не загружен): юрта на жёлтом круге. */
    function atm_logo_mark(int $size = 46): string
    {
        return '<svg class="at-mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
            . '<circle cx="24" cy="24" r="24" fill="#FFC531"/><path d="M10 33h28v-5H10z" fill="#22284A"/>'
            . '<path d="M12 28a12 12 0 0 1 24 0z" fill="#C9441A"/><path d="M24 12v4M20 14l2 3M28 14l-2 3" stroke="#22284A" stroke-width="2" stroke-linecap="round"/>'
            . '<rect x="21" y="22" width="6" height="6" rx="3" fill="#FFF8EE"/></svg>';
    }
}
