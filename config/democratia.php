<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    |
    | Every locale the interface may be switched to. The array key is the
    | Laravel locale (and the `lang/` directory name). "carbon" and "intl"
    | provide the underscored variants those libraries expect for date and
    | number formatting. English is the source language and the fallback.
    |
    */

    'locales' => [
        'en' => [
            'label' => 'English',
            'carbon' => 'en',
            'intl' => 'en_GB',
        ],
        'pt-PT' => [
            'label' => 'Português',
            'carbon' => 'pt_PT',
            'intl' => 'pt_PT',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Poll Defaults
    |--------------------------------------------------------------------------
    |
    | Timestamps are always stored in UTC. Each poll carries its own timezone
    | which is used to render and parse dates for its participants.
    |
    */

    'default_timezone' => env('DEMOCRATIA_DEFAULT_TIMEZONE', 'Europe/Lisbon'),

    /*
    |--------------------------------------------------------------------------
    | Release Date
    |--------------------------------------------------------------------------
    |
    | Democratia has no product version. Releases are identified by the date they
    | shipped, which is the only thing a reader needs in order to judge how recent
    | what they are looking at is.
    |
    | Set this from the deployment pipeline to state the date exactly. Left empty,
    | App\Support\ReleaseInformation falls back to the newest changelog entry, so a
    | local checkout still shows something truthful.
    |
    */

    'released_at' => env('APP_RELEASED_AT'),

    'polls' => [
        'minimum_options' => 2,
        'maximum_options' => 100,
        'public_id_length' => 32,
        'closing_soon_window_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme Cookie
    |--------------------------------------------------------------------------
    |
    | Guests persist their light / dark / system choice here. Authenticated
    | users store the same value on their account instead.
    |
    */

    'theme_cookie' => [
        'name' => 'democratia_theme',
        'lifetime_minutes' => 60 * 24 * 365,
    ],

    'locale_cookie' => [
        'name' => 'democratia_locale',
        'lifetime_minutes' => 60 * 24 * 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Collection View Cookie
    |--------------------------------------------------------------------------
    |
    | Whether collections are drawn as cards or as a list. Authenticated users
    | store the same value on their account (`users.poll_view_mode`) instead.
    |
    */

    'view_cookie' => [
        'name' => 'democratia_view',
        'lifetime_minutes' => 60 * 24 * 365,
    ],

];
