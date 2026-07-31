---
title: Configuration
section: Getting started
summary: The environment variables and settings that matter, and the ones you can ignore.
---

Democratia adds few settings of its own. Most of what you need is the standard Laravel set.

## Environment

```dotenv
APP_NAME=Democratia
APP_URL=http://democratia.test

APP_LOCALE=en                 # source language, and the fallback
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=UTC              # timestamps are always stored in UTC

QUEUE_CONNECTION=database     # notifications are queued
SESSION_DRIVER=database

MAIL_MAILER=log               # smtp or ses in production
MAIL_FROM_ADDRESS="no-reply@democratia.test"
```

`APP_NAME` is read wherever the product name appears — the page title, the navigation, emails,
metadata. It is never hardcoded, so renaming the installation is a one-line change.

**Leave `APP_TIMEZONE` as `UTC`.** Every timestamp is stored in UTC and converted for display using the
poll's own time zone. Changing the application timezone would not help and would make stored data
harder to reason about.

## Application settings

Democratia's own settings live in `config/democratia.php`.

```php
'locales' => [
    'en' => ['label' => 'English', 'carbon' => 'en', 'intl' => 'en_GB'],
    'pt-PT' => ['label' => 'Português', 'carbon' => 'pt_PT', 'intl' => 'pt_PT'],
],

'default_timezone' => 'Europe/Lisbon',

'released_at' => env('APP_RELEASED_AT'),

'polls' => [
    'minimum_options' => 2,
    'maximum_options' => 100,
    'public_id_length' => 32,
    'closing_soon_window_hours' => 24,
],
```

| Setting | What it controls |
| --- | --- |
| `locales` | Which languages the switcher offers. Adding one is described in [Language and theme](/docs/language-and-theme). |
| `default_timezone` | The time zone pre-selected on the poll form. Each poll stores its own. It also decides when a [daily reward](/docs/daily-rewards) day rolls over. |
| `released_at` | The date of the deployed release, as `YYYY-MM-DD`, shown in the footer. Leave it unset and the newest changelog entry's date is used. Democratia has no version number — see [staying up to date](/docs/staying-up-to-date). |
| `minimum_options` | How many options a poll needs before voting can open. Below two, a vote is not a vote. |
| `maximum_options` | A ceiling on submissions, so an open poll cannot be flooded. |
| `public_id_length` | Characters in a participant link. 32 is roughly 190 bits; do not lower it. |
| `closing_soon_window_hours` | How far ahead the "voting closes soon" reminder looks. |

The three cookie names are also configured here. Rename them only if they clash with something else on
the same domain.

## Choosing a database

SQLite is configured out of the box and is genuinely fine for a small installation. The migrations use
no engine-specific features, so switching is only a matter of the usual `DB_*` variables:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=democratia
DB_USERNAME=democratia
DB_PASSWORD=
```

One thing worth knowing: the participants table relies on NULLs being distinct inside a unique index,
which is what lets participant records from before accounts were required coexist with current ones.
That holds on SQLite, MySQL and PostgreSQL alike, so no partial or filtered index is needed and the
schema stays portable.

## Mail

Notifications go out on two channels: a database record for the in-app inbox, and an email. In
development `MAIL_MAILER=log` writes them to `storage/logs/laravel.log`, and `php artisan pail` shows
them as they happen.

In production, configure a real mailer. You do not need to worry about it being slow: every
notification is queued, so no web request waits on your mail provider.

## Production settings

```dotenv
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

`SESSION_SECURE_COOKIE=true` matters. The session cookie carries identity; over plain HTTP it is
readable in transit.

Then cache the framework's bootstrap:

```bash
php artisan optimize
```

This caches configuration, routes, views and event discovery. All four are safe here — no route uses a
closure, so route caching works.

## What you can ignore

Broadcasting, Redis and filesystem disks are all left at their defaults because Democratia does not use
them. There are no file uploads, no websockets and no cache tags.
