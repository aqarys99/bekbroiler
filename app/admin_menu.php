<?php
declare(strict_types=1);

// Меню админки. Каждая фича добавляет свой пункт сюда (I-23).
// url — путь относительно админки ('' — главная); section — раздел прав (App\Core\Permissions), пункт виден, если раздел доступен на просмотр.
return [
    [
        'label' => 'menu.group.content',
        'items' => [
            ['key' => 'dashboard', 'label' => 'menu.dashboard', 'url' => '', 'icon' => 'home', 'section' => '*', 'testid' => 'nav-dashboard'],
            ['key' => 'home', 'label' => 'menu.home', 'url' => '/home', 'icon' => 'home', 'section' => 'home', 'testid' => 'nav-home'],
            ['key' => 'attestation', 'label' => 'menu.attestation', 'url' => '/attestation', 'icon' => 'attest', 'section' => 'attestation', 'testid' => 'nav-attestation'],
            ['key' => 'news', 'label' => 'menu.news', 'url' => '/news', 'icon' => 'news', 'section' => 'news', 'testid' => 'nav-news'],
            ['key' => 'documents', 'label' => 'menu.documents', 'url' => '/documents', 'icon' => 'doc', 'section' => 'documents', 'testid' => 'nav-documents'],
            ['key' => 'gallery', 'label' => 'menu.gallery', 'url' => '/gallery', 'icon' => 'image', 'section' => 'gallery', 'testid' => 'nav-gallery'],
            ['key' => 'videos', 'label' => 'menu.videos', 'url' => '/videos', 'icon' => 'video', 'section' => 'videos', 'testid' => 'nav-videos'],
            ['key' => 'media', 'label' => 'menu.media', 'url' => '/media', 'icon' => 'image', 'section' => 'media', 'testid' => 'nav-media'],
        ],
    ],
    [
        'label' => 'menu.group.sections',
        'items' => [
            ['key' => 'pages', 'label' => 'menu.pages', 'url' => '/pages', 'icon' => 'page', 'section' => 'pages', 'testid' => 'nav-pages'],
            ['key' => 'staff', 'label' => 'menu.staff', 'url' => '/staff', 'icon' => 'people', 'section' => 'staff', 'testid' => 'nav-staff'],
            ['key' => 'groups', 'label' => 'menu.groups', 'url' => '/groups', 'icon' => 'people', 'section' => 'groups', 'testid' => 'nav-groups'],
            ['key' => 'achievements', 'label' => 'menu.achievements', 'url' => '/achievements', 'icon' => 'star', 'section' => 'achievements', 'testid' => 'nav-achievements'],
            ['key' => 'feedback', 'label' => 'menu.feedback', 'url' => '/feedback', 'icon' => 'chat', 'section' => 'feedback', 'testid' => 'nav-feedback', 'badge' => 'feedback_new'],
            ['key' => 'reviews', 'label' => 'menu.reviews', 'url' => '/reviews', 'icon' => 'chat', 'section' => 'reviews', 'testid' => 'nav-reviews'],
        ],
    ],
    [
        'label' => 'menu.group.appearance',
        'items' => [
            ['key' => 'menus', 'label' => 'menu.menus', 'url' => '/menus', 'icon' => 'menu', 'section' => 'menus', 'testid' => 'nav-menus'],
            ['key' => 'translations', 'label' => 'menu.translations', 'url' => '/translations', 'icon' => 'chat', 'section' => 'translations', 'testid' => 'nav-translations'],
        ],
    ],
    [
        'label' => 'menu.group.system',
        'items' => [
            ['key' => 'settings', 'label' => 'menu.settings', 'url' => '/settings', 'icon' => 'gear', 'section' => 'settings', 'testid' => 'nav-settings'],
            ['key' => 'users', 'label' => 'menu.users', 'url' => '/users', 'icon' => 'key', 'section' => 'users', 'testid' => 'nav-users'],
            ['key' => 'backups', 'label' => 'menu.backups', 'url' => '/backups', 'icon' => 'save', 'section' => 'backups', 'testid' => 'nav-backups'],
            ['key' => 'audit', 'label' => 'menu.audit', 'url' => '/audit', 'icon' => 'log', 'section' => 'audit', 'testid' => 'nav-audit'],
        ],
    ],
];
