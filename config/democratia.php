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

    'polls' => [
        'minimum_options' => 2,
        'maximum_options' => 100,
        'public_id_length' => 32,
        'closing_soon_window_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Guest Participant Cookie
    |--------------------------------------------------------------------------
    |
    | Public polls identify returning guests through this cookie. It carries a
    | high-entropy random token; only its SHA-256 hash is ever persisted. See
    | docs/architecture.md for the documented limitations of this approach.
    |
    */

    'guest_cookie' => [
        'name' => 'democratia_participant',
        'lifetime_minutes' => 60 * 24 * 365,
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

];
