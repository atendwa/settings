<?php

declare(strict_types=1);

use Atendwa\Settings\Models\Setting;

return [
    'model' => Setting::class,

    'table' => env('SETTINGS_TABLE', 'settings'),

    'cache' => [
        'store' => env('SETTINGS_CACHE_STORE'),
        'seconds' => (int) env('SETTINGS_CACHE_SECONDS', 3600),
    ],

    'page' => [
        'navigation' => true,
        'cluster' => null,
        'group' => null,
        'parent_item' => null,
        'sort' => null,
        'label' => null,
        'icon' => 'heroicon-o-cog-6-tooth',
        'active_icon' => null,
        'slug' => null,
    ],
];
