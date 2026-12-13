<?php
declare(strict_types=1);

// Реестр потребителей медиа (I-25). Каждая фича (04, 05, 06, 09, 10) добавляет сюда свой класс,
// реализующий App\Media\UsageProvider.
$providers = [
    \App\Media\NewsUsageProvider::class,
    \App\Media\DocumentUsageProvider::class,
    \App\Media\AlbumUsageProvider::class,
    \App\Media\VideoUsageProvider::class,
    \App\Media\SectionsUsageProvider::class,
    \App\Media\SettingsUsageProvider::class,
    \App\Media\HomeUsageProvider::class,
    \App\Media\PagesUsageProvider::class,
];

if (getenv('APP_ENV') === 'testing') {
    $providers[] = \App\Media\TestUsageProvider::class;
}

return $providers;
