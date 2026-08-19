# Democratia

Democratia is a small, robust web platform for deciding things together. A registered user creates a
poll, options are gathered, votes are cast, and the result is published only when the poll is over.

Two voting methods are supported:

- **Ranked preference** — participants order every option from most to least preferred, scored with a
  Borda count and deterministic tie-breaking.
- **Approval** — participants select the options they approve of, up to a configured limit; each
  selection is worth one point.

Two kinds of access are supported:

- **Public** — anyone can read the poll. Its owner also chooses whether it is *advertised* in the public
  directory or shared by link alone; the two are separate settings.
- **Private** — only the people the owner invites can see or take part in the poll, and every request
  re-checks the invitation.

**Reading needs no account; taking part does.** Anyone can browse the public directory, read a public
poll and its published results, and read the public rankings. Voting, suggesting an option, creating a
poll and earning points all require an account — see
[Participation requires an account](#participation-requires-an-account).

Participation earns **points**, recorded in an append-only ledger and shown on a public leaderboard that
any account can opt out of.

Accounts come in two roles: **members**, who own the polls they create and take part in the polls they
are invited to, and **administrators**, who manage every account and reach every poll.

Democratia is fully bilingual (English and European Portuguese) and has light, dark and
system-following themes.

---

## Technical stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 |
| Language | PHP 8.4 |
| Rendering | Blade, server-rendered |
| Interactivity | Alpine.js 3 (ranking reordering, countdowns, copy-link, dialogs, invitation search) |
| Styling | Tailwind CSS 4 via Vite, driven by semantic CSS custom properties |
| Database | SQLite for development and tests; the schema is portable to MySQL 8 and PostgreSQL |
| Tests | Pest 5 |
| Formatting | Laravel Pint |

There is no SPA, no starter kit and no build-time JavaScript framework. Authentication is implemented
directly on Laravel's own authentication services.

### Dependencies added to the skeleton

Only one: `alpinejs` (dev dependency, bundled by Vite). No Composer package was added. Livewire was
considered and deliberately not used — every stateful workflow here is either a plain form or a small
Alpine component over a server-authoritative endpoint, and adding a second state paradigm would have
cost more than it saved.

---

## Installation

Requires **PHP 8.4**, **Composer**, and **Node 20 or newer** for the asset build — the running
application needs no Node at all. The database may be **SQLite**, **MySQL 8** or **PostgreSQL**.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # only when using the default SQLite connection
php artisan migrate
npm install
npm run build
```

> **Node version.** Vite 8 requires Node 20 or newer. If `npm run build` fails with
> `SyntaxError: ... does not provide an export named 'styleText'`, an older Node is first on your
> `PATH`. With Laravel Herd installed, prefix the command:
>
> ```bash
> PATH="$HOME/Library/Application Support/Herd/config/nvm/versions/node/v24.18.0/bin:$PATH" npm run build
> ```

Served by Laravel Herd, the application is available at <http://democratia.test>. `php artisan test`
should be green on a fresh checkout; if it is, the installation is sound.

### Everything at once, for development

```bash
composer run dev     # serve + queue worker + log tail + Vite, together
```

---

## Environment configuration

The values that matter beyond the Laravel defaults:

```dotenv
APP_NAME=Democratia
APP_URL=http://democratia.test

APP_LOCALE=en                 # source language; also the fallback
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=UTC              # all timestamps are stored in UTC

QUEUE_CONNECTION=database     # notifications are queued
SESSION_DRIVER=database

MAIL_MAILER=log               # switch to smtp/ses in production
MAIL_FROM_ADDRESS="no-reply@democratia.test"
```

Application-specific settings live in `config/democratia.php`:

| Setting | What it controls |
| --- | --- |
| `locales` | Which languages the switcher offers — see [Adding another locale](#adding-another-locale). |
| `default_timezone` | The zone pre-selected on the poll form; each poll stores its own. It also decides when a daily-reward day rolls over. |
| `polls.minimum_options` | How many options a poll needs before voting can open. Below two, a vote is not a vote. |
| `polls.maximum_options` | A ceiling on submissions, so an open poll cannot be flooded. |
| `polls.public_id_length` | Characters in a participant link. 32 is roughly 190 bits; do not lower it. |
| `polls.closing_soon_window_hours` | How far ahead the "voting closes soon" reminder looks. |
| `released_at` | The deployed release date as `YYYY-MM-DD`, shown in the footer. Left unset, the newest changelog entry's date is used. There is no version number. |
| `theme_cookie`, and the locale and participant cookies | Cookie names and lifetimes. Rename only if one clashes with something else on the domain. |

**Leave `APP_TIMEZONE` as `UTC`.** Every timestamp is stored in UTC and rendered in the poll's own zone,
so changing it would not help and would make stored data harder to reason about. Broadcasting, Redis and
filesystem disks stay at their defaults because nothing here uses them: no uploads, no websockets, no
cache tags.

In production also set:

```dotenv
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

### Database

SQLite is configured out of the box. To use MySQL or PostgreSQL, set the usual `DB_*` variables — the
migrations use no engine-specific features. Uniqueness for legacy participant rows relies on NULLs being
distinct inside a unique index, which is true on SQLite, MySQL and PostgreSQL alike.

```bash
php artisan migrate:fresh --seed
```

### Mail

Notifications are sent on the `mail` and `database` channels. In development `MAIL_MAILER=log` writes
them to `storage/logs/laravel.log`; `php artisan pail` tails it. In production configure a real
mailer — nothing in the request path waits on it, because every notification is queued.

### Queue worker

Invitation, "voting has opened", "voting closes soon" and "results published" notifications are
queued. Run a worker:

```bash
php artisan queue:work            # development
php artisan queue:work --tries=3  # production, under a supervisor
```

Without a worker the application still works; those notifications simply wait in the queue.

### Scheduler

One cron entry drives the whole poll lifecycle:

```cron
* * * * * cd /path/to/democratia && php artisan schedule:run >> /dev/null 2>&1
```

Locally, `php artisan schedule:work` does the same in the foreground. The scheduled command is
`polls:advance`; it runs every minute, `withoutOverlapping`, `onOneServer`, in the background.

`polls:advance` is written on the assumption that it will overlap with itself, run twice, or run late:

- **Transitions are idempotent** — a poll already in the target phase is skipped.
- **Notifications are claimed atomically.** Before sending, the command performs a conditional update on
  the poll's `*_notified_at` column that succeeds for exactly one caller, so two overlapping runs cannot
  both notify.
- **Polls are processed in chunks** (`--chunk=100`), so memory does not grow with the number of polls.
- **A failing poll is logged and skipped**, never allowed to abort the batch. The log entry carries the
  poll id and the exception, and never a participant token or a vote total.

Missing a few minutes of scheduler time is not a problem either: the same reconciliation runs when a poll
is accessed, so nobody ever sees a phase the clock has already left. What you lose without the scheduler
is announcement, not correctness — nobody is told voting opened until somebody visits the poll.

---

## Commands

```bash
# Tests
php artisan test --compact                   # whole suite
php artisan test --compact --filter=ranking   # one group
vendor/bin/pest --parallel                    # in parallel
vendor/bin/pest --parallel --tia              # only what recent changes affect
composer test                                 # clears cached config first, then runs

# Formatting
vendor/bin/pint                               # fix
vendor/bin/pint --dirty                       # fix only changed files

# Assets
npm run dev                                   # watch
npm run build                                 # production build

# Lifecycle
php artisan polls:advance                     # apply due transitions now
php artisan schedule:list                     # show the schedule

# Points
php artisan points:rebuild-balances           # restate every cached balance from the ledger
php artisan points:rebuild-balances --dry-run # report drift, write nothing
php artisan points:backfill --dry-run         # what historical activity would be credited
php artisan points:backfill                   # credit it

# Achievements
php artisan achievements:evaluate --dry-run   # what existing accounts would unlock
php artisan achievements:evaluate             # unlock it, without sending notifications
php artisan achievements:evaluate --user=a@b.c --only=welcome

# Daily rewards
php artisan daily-rewards:rebuild-streaks --dry-run  # report streaks that disagree with the claims
php artisan daily-rewards:rebuild-streaks           # correct them, leaving the points as paid

# Notifications
php artisan notifications:prune --dry-run     # what would be deleted (read, over 180 days)
php artisan notifications:prune               # delete it; unread and achievements are kept

# Branding
php artisan brand:icons                       # regenerate the favicon set from --accent
```

### The brand mark

The mark is a single filled dot in the accent colour, shown before the wordmark in the header. The
favicon is the same mark: `php artisan brand:icons` reads `--accent` out of `resources/css/app.css` and
writes `public/favicon.svg`, `public/favicon.ico` (16 and 32) and `public/apple-touch-icon.png` (180, on
an opaque surface because iOS composites transparency onto black).

The stylesheet stays the single source of truth, so changing `--accent` and re-running the command moves
the tab icon with it. A test asserts the committed SVG still matches the stylesheet, which turns drift
into a failing build rather than a stale icon.

The SVG carries both palettes and switches with the browser chrome via `prefers-color-scheme`. Each rule
states the sRGB hex first and the OKLCH source second, so a renderer that cannot parse `oklch()` keeps
the equivalent colour rather than falling back to black.

---

## Roles

| | Member | Administrator |
| --- | --- | --- |
| Create and manage own polls | yes | yes |
| See and manage **every** poll | no | yes |
| Manage accounts | no | yes |
| See unpublished result totals | no | **no** |
| Vote in a private poll they were not invited to | no | **no** |

Administrators get an area at `/admin`: platform counts, an account list filterable by role and
confirmation status, and per-account actions to change the role, confirm an address on the holder's
behalf, or delete an account that holds no records. The poll list gains an *Everything on this platform*
scope. Every administrative change is written to the application log with the actor.

**Two rules still apply to an administrator**, and both are deliberate:

- **Unpublished totals stay unreachable.** This is a *phase* rule, not a role rule — it already refuses
  the poll's own owner. Admitting admins early would change the promise from "nobody can see totals
  before publication" to "nobody except an admin". To change it, add an admin branch to
  `PollPolicy::viewResults()`; `ResultSecrecyTest` will tell you exactly what you altered.
- **Administering is not participating.** An admin reaches every poll but does not acquire the right to
  add a ballot to a private poll they were not invited to. Invite them and they vote like anybody else.

The role is **not mass assignable** — `role=admin` on the registration or profile form does nothing. The
only paths to it are the administration area and the seeder.

---

## Seeded accounts

### The administrator — seeded in every environment

| Email | Password | Role |
| --- | --- | --- |
| `dev@belodigital.com` | `password` | Administrator |

An installation with nobody to administer it cannot be administered, so this one is not gated behind the
demo-data check. Two safeguards apply:

- **The password is written only when the account is created.** Re-seeding an existing installation
  refreshes the role and the confirmed address but never resets a password somebody has changed.
- **`DEMOCRATIA_ADMIN_PASSWORD` overrides the default**, so a real deployment can provision the account
  without a well-known password. Outside `local` and `testing` the seeder says out loud which it used.

Change it on any installation reachable from outside your machine.

### Demonstration accounts — local and testing only

`php artisan migrate:fresh --seed` also creates five confirmed member accounts. **The password for all of
them is `password`.** `DatabaseSeeder` refuses to seed these outside `local` and `testing`.

| Email | Name | Language | Theme |
| --- | --- | --- | --- |
| `ana@democratia.test` | Ana Ferreira | English | System |
| `rui@democratia.test` | Rui Marques | Português | Dark |
| `ines@democratia.test` | Inês Costa | Português | Light |
| `tomas@democratia.test` | Tomás Silva | English | System |
| `beatriz@democratia.test` | Beatriz Almeida | English | Dark |

The seeded polls cover every phase: a public ranked poll collecting options (with one participant from
before accounts were required, so the historical path is exercised
among the proposers), a public approval poll taking votes, a private ranked poll with four invitations
and two ballots in, a closed approval poll awaiting manual publication, and a ranked poll with
published results.

---

## Poll lifecycle

```
Draft ──publish──▶ CollectingOptions ──▶ Voting ──▶ Closed ──▶ ResultsPublished
  │                       │                 │          │             │
  └───────────────────────┴─────────────────┴──────────┴──▶ Cancelled
                                                       (ResultsPublished ──▶ Closed)
```

A poll is always created as a **draft** so the owner can review it privately. Publishing moves it to
**collecting options**. From there the schedule takes over: voting opens at `voting_open_at`, closes at
`voting_close_at`, and results publish automatically if the owner asked for that.

The owner can also act manually at any point: publish, start or close option collection early, start
or close voting early, publish results, withdraw results, or cancel the poll.

Rules that hold no matter which path is taken:

- Voting can only open once the poll has at least two options. A poll that never gathered two options
  goes straight to **closed** when its voting window elapses.
- Schedule timestamps only ever move **earlier**. Reconciling a late transition never rewrites history.
- Withdrawing results also switches off automatic publication, otherwise reconciliation would publish
  them again a second later.
- A poll whose voting window elapsed entirely while the scheduler was down goes to **closed** without
  passing through **voting** — announcing "voting is open" for a window that shut yesterday would be a
  lie, so no such notification is sent.
- Every transition is authorized, checked against the allowed-transition table, wrapped in a
  transaction, idempotent, audited in `poll_activity_logs`, and covered by tests.
- Cancelling preserves every ballot already cast.

Only a **draft** can be deleted. Anything a participant may have seen is cancelled instead, which
keeps the record and the ballots intact.

---

## Voting methods

### Ranked preference (Borda count)

Every option must be given a position exactly once. With `n` options, first place is worth `n − 1`
points, second `n − 2`, and last place none.

Ties are broken deterministically, never randomly:

1. higher total score;
2. more first places, then more second places, and so on down every position;
3. options still level are **reported as a genuine tie**.

Submission time is deliberately not a tie-breaker: it would hide a real tie behind an accident of
timing. The owner's results page shows which position separated each pair of otherwise level options.

### Approval

Each selected option receives one point. A participant must select at least one option — an empty
approval ballot would be indistinguishable from not voting — and no more than the poll's configured
limit. There is no secondary tie-breaker: equal approvals are reported as a tie, because nothing in an
approval ballot distinguishes them.

Adding a third method means adding one implementation of `App\Scoring\Contracts\BallotScorer`. No
controller or view knows which scorer is in use.

---

## Points

Points recognise useful participation. They are not a currency, they buy nothing, and they confer no
authority inside a poll — an account with ten thousand points has one vote, like every other.

| Rule key | Points | Awarded when | Daily cap |
| --- | --- | --- | --- |
| `profile_completed` | 10 | once, when the account has a name, a confirmed address and a chosen language | one-time |
| `poll_published` | 5 | the poll leaves draft and can reach a vote | 10 |
| `poll_completed` | 10 | voting closes normally with real turnout | none |
| `poll_option_accepted` | 2 | voting opens on **another** owner's poll with the contributor's option on it | 10 |
| `ballot_completed` | 3 | a poll the account voted in closes normally with real turnout | 15 |
| `early_participation_bonus` | 1 | among the first five non-owner voters of a poll that reached five ballots | shares the 15 |
| `winning_option` | 5 | a participant-contributed option wins outright, ≥5 ballots, not the owner's | none |
| `tied_winning_option` | 3 | the same, sharing first place | none |

**Real turnout** means at least two ballots from people other than the owner, *or* three valid ballots in
total. Both thresholds exist because either alone has a hole. The consequence: voting alone in your own
poll qualifies for nothing.

A cap limits the credit, never the action — the fifteenth ballot of the day is recorded and counted like
the first. Caps are all-or-nothing, so an award that would cross the ceiling is skipped rather than paid
in part.

### Nothing is awarded for

Registering, signing in, reading anything, changing language or theme, creating drafts, editing a poll,
inviting people, duplicate or withdrawn options, editing a ballot, cancelled polls, or any activity
involving only the poll's creator. There is no login streak.

### The ledger

`point_transactions` is append-only and authoritative; `users.points_balance` is a cache of its sum,
moved in the same transaction. Every award carries a unique `idempotency_key` of `rule:subject:user`, so
replayed events, retried jobs and repeated scheduler runs credit once — enforced by the index, not by a
preceding read.

Reversals are **negative rows** referencing the award they cancel. Nothing is deleted, so a balance is
always the sum of its history and a total that drops can be explained.

Ballot, completion and winning-option points are awarded when the poll ends rather than when the action
happens. That is what makes them unfarmable: editing a ballot cannot double-credit, and a cancelled poll
never paid out in the first place.

```bash
php artisan points:rebuild-balances --dry-run   # is the cache still equal to the ledger?
php artisan points:backfill --dry-run           # what would historical activity earn?
```

Whether to run the backfill is a **product decision**, which is why it is a command and not a migration.
Run it and long-standing members start with a total reflecting what they did; skip it and the leaderboard
measures only what happens from launch. Either is defensible; crediting half the history is not.

---

## Rankings

`/rankings` is public. It shows a display name, a points total, a rank, and how many votes and polls the
account has to its name. It never shows an email address, and never which polls anybody took part in.

Ranking is **competition style** — equal totals share a rank and the next different total skips the
position consumed (1, 2, 2, 4) — and stays correct across pages, because the first row of each page is
numbered by how many accounts outscore it rather than by its position in the list.

Four periods: all time (the default, reading the cached column), this year, this month, this week.

Any account can leave the board from **Settings → Privacy**. While hidden it cannot be reached by
browsing, searching, changing period or paging; it keeps every point; and its owner still sees their real
position, counted against the full board.

---

## Participation requires an account

Reading and acting are separated deliberately.

| | No account | Signed in |
| --- | --- | --- |
| Home, documentation, rankings | yes | yes |
| Browse the public directory | yes | yes |
| Read a public poll and its published results | yes | yes |
| Vote, suggest an option, create a poll | no | yes |
| Accept a private invitation, earn points | no | yes |

The boundary is enforced in `PollPolicy` by the **nullability of the first parameter**: `view` and
`viewResults` accept `?User`, every other ability requires a real one, and Laravel's Gate refuses a
visitor before entering a method that cannot accept null. Participation routes additionally sit behind
`auth`, which is what returns a visitor to the poll they came from after signing in.

### What it does and does not prevent

Public polls previously admitted anyone holding the link, recognised by a token in a cookie. That
**identified a browser, not a person**: clearing the cookie produced a second vote.

Requiring an account does **not** make ballot stuffing impossible — somebody can register twice — but it
raises the cost from "open a private window" to "confirm another email address", and it gives every
fairness rule (one ballot per participant, one option per contributor, unfarmable points) a stable
identity to rest on.

If a poll's integrity matters, make it **private**. Private polls admit only invited accounts, each
holding exactly one ballot, enforced by a database constraint.

### Participants from before the requirement

Their rows are kept and still count: ballots included in every total and in turnout, options still
listed and attributed, and named results labelling them plainly as predating accounts rather than
presenting them as members. They earn no points, because there is no account to credit, and nothing in
the application can create another one — an architecture test fails if the deleted classes reappear.

Democratia does **not** fingerprint browsers and does not use IP addresses as participant identity.

---

## Security decisions

- **CSRF** on every state-changing form; **session regeneration** after login and after logout.
- **Passwords** hashed by Laravel; password changes require the current password.
- **Email verification** gates creating and managing polls, and casting a ballot as a registered
  Reading a public poll is unaffected: it needs no account at all.
- **Authorization** lives in `PollPolicy` and `PollOptionPolicy` and is applied in controllers, form
  requests and the console. Blade only mirrors those decisions for presentation; no button is a
  control.
- **Private polls report "not found"**, not "forbidden", to anyone who was not invited, so the
  existence of a private poll is never disclosed. The 404 page is deliberately generic.
- **Public identifiers** are 32 characters of `Str::random` (CSPRNG-backed, ~190 bits). Sequential ids
  never appear in a participant URL, and no owner secret is ever placed in a query string — owner
  routes are protected by the session plus a policy check.
- **Regenerating a public link** invalidates the previous URL immediately; it is the owner's way to
  revoke a leaked link.
- **Rate limiting** on login (per email and per IP, with a translated message), registration, password
  reset, option submission, ballot submission and people search.
- **Result secrecy** is enforced at three levels: the policy refuses `viewResults` before publication,
  the results query itself throws `PollResultsNotPublished`, and no view renders hidden result markup.
  The owner is subject to the same rules as everybody else.
- **Ballot integrity** is enforced by the database: one ballot per participant per poll, one preference
  per option, one option per rank, and `RESTRICT` foreign keys that make it impossible to delete an
  option any ballot refers to.
- **Output escaping** everywhere; no user-supplied HTML is ever rendered.
- **Mass assignment** is constrained by an explicit fillable list, and actions receive typed DTOs
  rather than raw request input. `public_id`, `status` and the notification timestamps are not
  fillable at all.
- **Safe redirects**: preference changes return the visitor only to a URL on this application; a
  crafted `Referer` cannot bounce anyone elsewhere.
- **The theme is applied with no inline script**, so no `script-src` allowance is needed for it.

---

## Privacy and data retention

- **Ballots are retained indefinitely** once submitted. This is deliberate: deleting a ballot would
  silently change a published or pending result and destroy the audit trail. Ballots are removed only
  when a **draft** poll is deleted, and a draft cannot have ballots.
- **Revoking an invitation** blocks all future participation but **keeps** any ballot already cast, and
  records in the activity log that it was preserved. The revoked person immediately loses access to the
  poll.
- **Legacy participant data** is a display name and a token hash. There is no email address, no IP address and no
  fingerprint. Clearing the cookie orphans the participant record but does not delete it, because it
  may own a ballot.
- **Results are anonymous by default.** An owner may turn anonymity off, in which case the results page
  lists who took part and whether they voted — never how they voted. Participant token hashes are never
  rendered.
- **The points ledger** is append-only: reversals are negative rows referencing the award they cancel, so
  a balance always adds up and a drop can always be explained. Reversal reasons are never public.
- **Activity logs** record who did what and when, plus identifiers and counts. They never contain participant
  tokens, ballot contents or option totals.
- **Logs** never contain a raw participant token or a vote total before publication.
- Users who own polls or have participated cannot be deleted while those records exist; the database
  refuses it. Account deletion therefore needs an explicit anonymisation policy, which this release
  does not implement.

---

## Localization

English is the source language and the fallback. European Portuguese (`pt-PT`, not `pt` and not
`pt-BR`) is a complete first-class translation shipped from day one, held at exact key parity with
English by a test.

### Structure

Translations are organised by domain, not by screen:

```
lang/
├── en/
│   ├── app.php            chrome: navigation, footer, actions, countdown, landing page
│   ├── auth.php           framework auth messages + every authentication screen
│   ├── ballots.php        voting interfaces, receipts, the sign-in prompt
│   ├── dashboard.php      dashboard groupings, filters, notifications inbox
│   ├── emails.php         verification and password-reset mail
│   ├── enums.php          every enum label and description
│   ├── notifications.php  the four poll notifications, in-app and mail
│   ├── options.php        option collection and management
│   ├── pagination.php     paginator controls
│   ├── passwords.php      framework password-broker messages
│   ├── polls.php          poll creation, settings, lifecycle, invitations
│   ├── results.php        published results and CSV export
│   ├── themes.php         theme names
│   └── validation.php     every rule message, attribute name and custom message
└── pt-PT/                 the same fourteen files, the same keys
```

### Key conventions

- Keys are structured and descriptive (`polls.transitions.publish.confirmation`), never an English
  sentence. A test rejects any key containing a space.
- Keys are grouped by feature, then by screen area, then by role: `fields.*` for form labels,
  `errors.*` for failures, `card.*` for card copy, `sections.*` for form section headings.
- Internal values stay in English: enum backing values, database values, route names, class names.
- Pluralised strings use Laravel's `|` form and are exercised in both languages.
- JavaScript never contains copy. Every string an Alpine component shows arrives through a `data-*`
  attribute rendered by Blade.

### European Portuguese glossary

| English | pt-PT |
| --- | --- |
| poll | votação |
| poll option | opção |
| ballot | boletim de voto |
| ranked preference | ordenação por preferência |
| approval | aprovação |
| participant | participante |
| poll owner | responsável |
| invitation | convite |
| draft | rascunho |
| results | resultados |

### Adding another locale

1. `cp -r lang/en lang/<code>` and translate the values.
2. Add the locale to `config/democratia.php` under `locales`, with its `carbon` and `intl` variants
   (underscored, e.g. `fr_FR`).
3. Run `php artisan test --filter=Translation`. The completeness test will name any key you missed and
   any value left in English.

Nothing else is needed: the switcher, the profile preference and the middleware all read the config.

> **A note on plurals.** Laravel's plural rules are keyed by underscored locales (`pt_PT`), while
> Democratia uses the BCP 47 form (`pt-PT`) for its locale and lang directory.
> `App\Support\RegionAwareMessageSelector` bridges the two. Without it every Portuguese plural would
> silently fall back to the singular.

### How the locale is resolved and persisted

`SetLocale` middleware resolves it in this order, first match winning:

1. the authenticated user's `locale` column;
2. an explicit choice held in the session, for visitors without an account;
3. the long-lived `democratia_locale` cookie;
4. `config('app.locale')`.

Changing the language posts to `/locale`. For an authenticated user it updates the account, so the
choice follows them to every device; for a visitor it writes both the session and the cookie. Either way
the visitor is returned to the page they were on, provided it belongs to this application. Route paths
are not localised, so URLs stay stable and shareable across languages.

Applying a locale also sets Carbon's and `Number`'s locale, so dates and formatted numbers follow the
interface language.

---

## Theme architecture

Every colour in the interface comes from a semantic token — `--surface`, `--surface-raised`,
`--border`, `--text`, `--text-muted`, `--accent`, `--danger`, `--focus-ring` and so on — defined once
in `resources/css/app.css` and exposed to Tailwind through `@theme inline`. A view writes
`bg-raised text-ink border-line`, never `bg-white dark:bg-gray-900`. There is exactly one copy of
every view.

The palette is chosen by a three-step cascade:

1. `:root` holds the light palette.
2. Inside `@media (prefers-color-scheme: dark)`, the dark palette applies **unless** the document
   explicitly asks for light.
3. An explicit `:root[data-theme='dark']` wins regardless of the operating system.

`data-theme` is rendered by the server, from the user's account preference or the `democratia_theme`
cookie. **System mode renders no attribute at all**, leaving the media query in charge.

Two consequences follow, and both were requirements:

- The correct palette is present in the first byte of HTML, so there is no flash of the wrong theme.
- **No bootstrap script runs**, so nothing has to be allowed in a Content Security Policy. The theme
  needs no `script-src` exception, no nonce and no hash.

A `dark:` variant matching the same cascade is defined for the few cases a token cannot express, such
as shadow strength. `color-scheme` is set alongside each palette so native form controls and
scrollbars follow. Theme selection is entirely independent of language selection, and both switchers
work without JavaScript.

The theme is provided to the layout by a **view composer**, not middleware, so error pages — which
render outside the HTTP middleware stack — still choose the right palette.

---

## In-app documentation and changelog

The running application publishes two markdown-backed sections, both open to everyone:

| Page | Route | Source |
| --- | --- | --- |
| Documentation | `/docs` | `resources/markdown/documentation/<locale>/NN-slug.md` |
| Changelog | `/changelog` | `resources/markdown/changelog/<locale>/NN-slug.md` |

Both are rendered by the same loader, the same presenter and the same Blade view, so they are identical
in structure and styling — a filterable sidebar, an "on this page" contents list, and previous/next
links. The only difference is which collection was loaded.

**Adding or editing a page** means adding or editing a markdown file. `NN` orders the page and `slug`
becomes its URL. Three optional front-matter keys are read:

```markdown
---
title: Collecting options
section: Running a poll
summary: One sentence shown under the heading.
---
```

No route, controller or rebuild is involved. In production the parsed output is cached with a key
derived from the newest file timestamp, so editing a page invalidates the cache on its own — there is no
command to remember.

**The documentation is written for the people using Democratia** — creating a poll, gathering options,
voting, reading results, points, privacy — and nothing else. Installation, configuration, the code map,
the scheduler and every command live in this README instead. The split is deliberate: a reader working
out how to close a poll should never land on a page about cron entries, and a developer should not have
to guess which half of a page applies to them.

**Translation** works per file: add `resources/markdown/documentation/pt-PT/…` and it is served to
Portuguese readers. Any page without a translation falls back to English and says so in a notice, which
is more honest than a half-translated page. The changelog is fully translated, and so is all but a
little of the documentation.

Markdown is rendered with `league/commonmark` (already present via the framework) configured to **strip**
raw HTML, so a stray tag in a source file can never become markup. Prose styling is hand-written against
the same semantic tokens as the rest of the interface, so it needs no typography plugin and no dark-mode
duplication.

---

## Architecture

Writes go through `Actions`, reads through `Queries`. Those two words are the whole architecture
vocabulary — no repositories, no CQRS terminology, no service locator.

```
app/
├── Actions/       one business use case each, command-named
├── Console/       the scheduled command
├── Data/          immutable DTOs, including the database-free scoring inputs
├── Enums/         backed enums with translated labels
├── Events/        five domain events
├── Exceptions/    domain refusals, all sharing one base
├── Http/          thin controllers, form requests, two middleware
├── Listeners/     notification dispatch
├── Models/        relationships, casts, scopes, small state questions
├── Notifications/ four poll notifications over one shared base
├── Policies/      the whole authorization model, two files
├── Queries/       read models
├── Rules/         one custom validation rule
├── Scoring/       strategies behind one contract
└── Support/       resolvers, presenters, the markdown loader
```

### Where the important rules live

| Rule | File |
| --- | --- |
| Who can do what | `app/Policies/PollPolicy.php` |
| Account administration | `app/Policies/UserPolicy.php` |
| Phase derivation from the clock | `app/Support/PollPhaseResolver.php` |
| The only writer of a poll's status | `app/Actions/Polls/TransitionPoll.php` |
| The only place totals are computed | `app/Queries/Polls/PollResultsQuery.php` |
| Tie-breaking | `app/Scoring/ScoreboardBuilder.php` |
| Ballot persistence and concurrency | `app/Actions/Ballots/PersistBallot.php` |
| Participant resolution, both kinds | `app/Actions/Participants/ResolveParticipant.php` |

Read those eight files and you will understand the system.

### Adding a voting method

Scoring sits behind one contract. Implement it, register it, done — no controller and no view changes:

```php
final class CondorcetScorer implements BallotScorer
{
    public function score(array $optionIds, array $ballots): Scoreboard
    {
        // $ballots are plain value objects, not Eloquent models.
    }
}
```

Then add a case to `VotingMethod` and map it in `ScorerFactory`. Scorers receive plain identifiers and
never touch the database, which is why the whole scoring layer is unit-tested without one — and an
architecture test keeps it that way.

### Validation happens more than once, on purpose

A form request gives somebody a field-level error. An action re-checks the same invariant, because a form
can be submitted after the world it was rendered against has changed — the first ballot may arrive
between rendering an edit form and submitting it. The database enforces the ones that must never be
wrong. That overlap is intentional rather than redundant: a new rule deserves consideration at all three
layers.

### Frontend conventions

Alpine is used only where the browser knows something the server does not: pointer gestures, elapsed
time, the clipboard. Every component has a working fallback — the ranking interface's authoritative input
is a position `<select>` per row, so dragging is a convenience and the ballot submits correctly with
JavaScript disabled. **Components read their configuration from `data-` attributes**, so no translated
copy lives in JavaScript and one component serves both languages.

### Conventions worth keeping

- `declare(strict_types=1);` everywhere, enforced by a test.
- Explicit return types and typed properties.
- `CarbonImmutable` for every date. Dates are values, not mutable state.
- Actions named as commands: `PublishPoll`, not `PollPublisher`.
- No `dd`, `dump` or `ray` in committed code — a test fails the build.
- Run `vendor/bin/pint` before committing.

Two test files are worth reading before changing anything: `tests/Feature/ResultSecrecyTest.php` and
`tests/Feature/BallotIntegrityTest.php`. They assert the two properties the product lives or dies by.

### Further reading

See [`docs/architecture.md`](docs/architecture.md) for the reasoning: why Blade and Alpine, how
participation came to require an account and how the old rows survive, how transitions are coordinated, how
result secrecy is enforced, how ties are handled, why each database constraint exists, and what
deletion and retention mean.

---

## Deployment checklist

1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build`
3. Set `APP_ENV=production`, `APP_DEBUG=false`, a real `APP_KEY`, and `APP_URL` on HTTPS.
4. Set `SESSION_SECURE_COOKIE=true`.
5. Configure a real mailer and a real queue connection.
6. `php artisan migrate --force`
7. `php artisan optimize` (config, routes, views and event discovery).
8. Start a queue worker under a process supervisor.
9. Add the `schedule:run` cron entry.
10. Set `DEMOCRATIA_ADMIN_PASSWORD`, then run `php artisan db:seed --class=AdminUserSeeder` once to
    provision the administrator. Note that a full `db:seed` skips demo data outside local and testing but
    still seeds the administrator.
11. Verify that `/polls/<some-id>/results` returns 403 for a poll whose results are unpublished.
12. `composer audit`

---

## Test coverage

923 tests, 3648 assertions.

| Area | File | Covers |
| --- | --- | --- |
| Lifecycle logic | `tests/Unit/PollPhaseResolverTest.php` | phase derivation, deadlines, allowed transitions |
| Borda scoring | `tests/Unit/BordaCountScorerTest.php` | points, distributions, tie-breaking, real ties |
| Approval scoring | `tests/Unit/ApprovalScorerTest.php` | totals, shares, ties, no hidden tie-breaker |
| Authentication | `AuthenticationTest`, `RegistrationTest`, `PasswordResetTest`, `EmailVerificationTest` | login, session regeneration, throttling, registration, reset, verification gating |
| Localization | `LocalizationTest`, `TranslationCompletenessTest` | default and switching, persistence, both locales on every page, translated validation and notifications, key parity, plurals, no hardcoded copy |
| Theming | `ThemeTest` | all three modes, persistence, pre-paint application, token layer |
| Poll creation | `PollCreationTest` | drafts, chronology, time zones, approval limits, invitees, public id entropy |
| Visibility | `PollVisibilityTest` | public links, private access, guessed ids, link regeneration |
| Public directory | `PublicPollDirectoryTest` | readable without an account, only discoverable polls listed, private polls absent from search and counts, reader-only filters ignored, both layouts |
| Authorization | `PollPolicyTest` | the full matrix across owner, admin, invitee, stranger, visitor without an account, and every phase |
| Roles and admin | `AdminAccessTest` | admin area access, account management, platform poll scope, role not mass assignable, self-demotion and self-deletion guards, the two rules that still apply |
| Admin seeding | `AdminUserSeederTest` | the administrator is always seeded, is idempotent, and never resets an existing password |
| Lifecycle | `PollLifecycleTest` | every transition, guards, idempotency, audit, events, request-time reconciliation |
| Options | `PollOptionTest` | owner and participant submission, validation, optional descriptions, duplicates, immutability, attribution from the account, capacity, XSS |
| Ranked ballots | `RankingBallotTest` | complete rankings, every rejection, the sign-in redirect, receipts, end-to-end scoring |
| Approval ballots | `ApprovalBallotTest` | limits, duplicates, foreign options, totals, ties |
| Ballot integrity | `BallotIntegrityTest` | one ballot per participant, double submission, atomic edits, database constraints, revocation |
| Result secrecy | `ResultSecrecyTest` | no access and no markup before publication, owner included, export authorization, anonymity |
| Published results | `PublishedResultsTest` | winners, distribution, tie display, CSV, reproducibility, query counts |
| Scheduling | `AdvancePollsCommandTest` | due and not-due transitions, auto publication, repeat safety, chunking, reminders, schedule registration |
| Notifications | `PollNotificationTest` | invitations, no duplicates, in-app inbox, unreachable participants skipped, people search |
| Dashboard | `DashboardTest` | one unified collection, role and participation filters, deterministic pagination, shareable query string, layout persistence, bounded query count, profile |
| Points | `PointsTest` | every rule's value, idempotency, daily caps and the shared allowance, owner-only activity, tie payouts, reversals, cancellation, both commands including dry runs |
| Rankings | `RankingsTest` | public access, no email exposure, opt-out invisible to others but visible to its owner, competition ranking across pages, period filters, search |
| Demo data | `DemoDataSeederTest` | the seeded set renders for every account and hides what it should |
| Docs and changelog | `MarkdownPagesTest` | every page renders, shared shell, sidebar, contents anchors, prev/next, raw HTML stripped, both locales, fallback notice, both themes |
| Brand icons | `BrandIconsTest`, `OklchColourTest` | the icon set exists, matches the stylesheet accent, carries both palettes, rasterises correctly, and regenerates deterministically |
| Form rendering | `FormRenderingTest`, `FormControlAttributesTest` | every control carries a name, labels point at controls that exist, aria wiring reaches the control, and each form submits using only the fields it declares |
| Architecture | `ArchitectureTest` | strict types, no debug helpers, layer boundaries, pure scoring, single-path invariants |

---

## Troubleshooting

**A batch of tests fails with CSRF errors ("Page Expired"), missing validation errors, or assertions
about data you did not create.** The configuration is cached, and a cached configuration overrides
everything `phpunit.xml` sets: the suite then runs as `local` rather than `testing`, which switches CSRF
checking back on and — far worse — points the tests at your development database instead of the in-memory
one. `php artisan optimize` is the usual way into that state and `php artisan config:clear` is the way
out. The suite now refuses to run at all with a cached configuration, so it announces itself rather than
producing mystery failures.

**`Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest`.** The assets have not
been built: `npm run build`, or `npm run dev` while working.

**`npm run build` fails with `styleText`.** An older Node is first on your `PATH`; see
[Installation](#installation) for the one-line fix. The application itself is unaffected — this is only
the asset build.

**A poll seems stuck in the wrong phase.** Run `php artisan polls:advance` and read the output; it
reports how many polls it advanced and how many reminders it sent. If nothing changes, check that the
poll is not a **draft** — drafts never advance on their own, by design. Phases are reconciled whenever a
poll is accessed, so a genuinely stuck poll is rare.

**Voting has not opened although the time has passed.** Almost always: the poll has fewer than two
options, and voting cannot open on one (`polls.minimum_options`). The management page says so.

**No notification email arrived.** In order of likelihood: no queue worker is running
(`php artisan queue:work`); the scheduler is not running (check the cron entry, or run
`php artisan polls:advance`); `MAIL_MAILER=log` is writing mail to `storage/logs/laravel.log`, where
`php artisan pail` will show it; the recipients took part before accounts were required, so there is no
address to reach; or the notification was claimed and sent once already — check the in-app inbox.

---

## Known limitations

- **An account is not a person.** Requiring one raises the cost of duplicate voting in a public poll but
  does not prevent it. Use a private poll where that matters.
- **Results are computed on every request.** Reproducibility was preferred over caching; the query
  loads all ballots for the poll. Fine for hundreds of ballots, not for hundreds of thousands.
- **Account deletion is limited.** An administrator can delete an account only when it owns no polls and
  has taken part in none; anything else is blocked at the database level, by design. Removing an account
  that holds records needs an anonymisation policy that this release does not define.
- **One administrator tier.** There is no finer-grained permission system — an account either
  administers the platform or it does not.
- **Administrative actions are logged to the application log**, not to a queryable audit table.
- **`lockForUpdate` is a no-op on SQLite**, which serialises writes anyway. On MySQL and PostgreSQL the
  row lock in `TransitionPoll` and `PersistBallot` does real work. Correctness on SQLite rests on the
  unique constraints, which hold everywhere.
- **No moderation queue.** Participant-submitted options appear immediately. The schema has room for a
  moderation status; the workflow is not built.
- **One administrator per poll.** The owner is the only manager; `owner` is used throughout rather than
  the more general "manager".
- **Ranked ballots require ranking every option.** Partial rankings and abstention are not supported.
- **Notification preferences are not implemented.** Everyone who can see a poll receives its
  notifications.
- **A poll with automatic result publication cannot be cancelled once voting closes.** The reconciler
  moves it to `results_published`, and the lifecycle only allows returning to `closed` from there. Points
  reversal on cancellation therefore covers polls cancelled while collecting or voting, and closed polls
  with manual publication.
- **The Portuguese documentation is not quite complete.** Nineteen of the twenty-one pages are
  translated; *roles and administration* and *troubleshooting* are English only. Pages without a
  translation fall back to English *per page* and say so, and the collection never shortens, so every
  page stays reachable in both languages.
- **No browser tests.** The Alpine components are covered by their server-side contracts and by
  no-JavaScript fallbacks, not by a real browser.
- **Node 20+ is needed for the asset build** even though the application itself only needs PHP.

---

## Future improvements

- **More voting methods** — Condorcet, instant-runoff and score voting all fit behind the existing
  `BallotScorer` contract without touching a controller.
- **Cached published results** with invalidation keyed on `results_published_at`, once the read cost
  justifies it.
- **Streamed CSV and paginated result queries** for very large polls.
- **Moderation** of participant-submitted options, using the schema room already reserved.
- **Several poll administrators**, at which point `owner` becomes `manager` in the domain language.
- **A queryable admin audit trail**, replacing the structured log entries administrative actions write
  today.
- **Finer-grained roles**, if a middle tier between member and administrator turns out to be needed.
- **Partial rankings and explicit abstention**, both of which need a product decision about scoring.
- **Notification preferences** per user and per poll.
- **Signed one-time links** for private polls, so an invitee can take part without a password.
- **Account deletion with anonymisation**, preserving ballots while removing personal data.
- **Browser tests** for the drag-and-drop ranking interface and the invitation searcher.
- **Poll templates**, since most owners run the same shape of poll repeatedly.
