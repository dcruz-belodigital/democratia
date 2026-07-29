---
title: Installation
section: Getting started
summary: Getting Democratia running locally, and what each background process is for.
---

Democratia is a standard Laravel 13 application. If you have run one before, nothing here will
surprise you.

## Requirements

- **PHP 8.4** or newer
- **Composer**
- **Node 20 or newer** — for building assets only; the running application needs no Node
- **SQLite**, **MySQL 8** or **PostgreSQL**

## First run

```bash
composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite     # only for the default SQLite connection
php artisan migrate

npm install
npm run build
```

That is a working installation. Visit it and you will get the landing page.

## Demonstration data

```bash
php artisan migrate:fresh --seed
```

This creates five confirmed accounts and five polls, one in each phase, including a private poll with
invitations and a poll with published results. **Every account's password is `password`.**

| Email | Name | Role | Language | Theme |
| --- | --- | --- | --- | --- |
| `dev@belodigital.com` | Belo Digital | **Administrator** | English | System |
| `ana@democratia.test` | Ana Ferreira | Member | English | System |
| `rui@democratia.test` | Rui Marques | Member | Português | Dark |
| `ines@democratia.test` | Inês Costa | Member | Português | Light |
| `tomas@democratia.test` | Tomás Silva | Member | English | System |
| `beatriz@democratia.test` | Beatriz Almeida | Member | English | Dark |

The five demonstration accounts are only seeded in the `local` and `testing` environments, so they
cannot appear in production by accident.

**The administrator is seeded in every environment**, because an installation with nobody to administer
it cannot be administered. Its password is written only when the account is created, so re-seeding never
resets a password somebody has changed, and `DEMOCRATIA_ADMIN_PASSWORD` overrides the default. See
[Roles and administration](/docs/roles-and-administration).

## Running everything at once

```bash
composer run dev
```

This starts the web server, a queue worker, a log tail and Vite together. If you would rather run them
separately:

```bash
php artisan serve
php artisan queue:listen
php artisan pail
npm run dev
```

## What each background process does

**The queue worker** sends notification emails. Without it the application works normally and those
emails simply wait in the queue. Nothing in a web request ever blocks on mail.

**The scheduler** moves polls between phases. Without it, phases still change — the application
reconciles a poll whenever somebody opens it — but nobody receives a "voting has opened" email until
the scheduler runs. See [Automation and the scheduler](/docs/automation).

## If the asset build fails

```
SyntaxError: The requested module 'node:util' does not provide an export named 'styleText'
```

That means an older Node is first on your `PATH`. Vite 8 needs Node 20 or newer. With Laravel Herd
installed, you already have a suitable one:

```bash
PATH="$HOME/Library/Application Support/Herd/config/nvm/versions/node/v24.18.0/bin:$PATH" npm run build
```

The application itself is unaffected — this is only the asset build.

## Verifying the installation

```bash
php artisan test          # 548 tests
vendor/bin/pint --test    # formatting
php artisan route:list    # 62 routes
```

If the suite is green, the installation is sound.
