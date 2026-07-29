# Democratia

Democratia is a small, robust web platform for deciding things together. A registered user creates a
poll, options are gathered, votes are cast, and the result is published only when the poll is over.

Two voting methods are supported:

- **Ranked preference** — participants order every option from most to least preferred, scored with a
  Borda count and deterministic tie-breaking.
- **Approval** — participants select the options they approve of, up to a configured limit; each
  selection is worth one point.

Two kinds of access are supported:

- **Public** — the poll lives behind an unguessable link. Anyone holding it can take part without
  creating an account.
- **Private** — only the registered people the owner invites can see or take part in the poll, and
  every request re-checks the invitation.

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

Served by Laravel Herd, the application is available at <http://democratia.test>.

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

Application-specific settings live in `config/democratia.php`: the supported locales, the default
poll time zone (`Europe/Lisbon`), the minimum and maximum option counts, the public-identifier
length, the "voting closes soon" window, and the three cookie names.

In production also set:

```dotenv
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

### Database

SQLite is configured out of the box. To use MySQL or PostgreSQL, set the usual `DB_*` variables — the
migrations use no engine-specific features. Uniqueness for guest participants relies on NULLs being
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

Missing a few minutes of scheduler time is not a problem: the same reconciliation runs when a poll is
accessed, so nobody ever sees a phase the clock has already left.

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

The seeded polls cover every phase: a public ranked poll collecting options (with one public guest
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

## Public guest identity, and its limits

A public poll admits anyone holding its link. To keep such a participant recognisable, Democratia
stores a 43-character random token in an encrypted, HTTP-only, `SameSite=Lax` cookie, and keeps only
its SHA-256 hash in the database. The raw token is never persisted and never logged.

**This identifies a browser, not a person.** It reliably prevents accidental double submission and
lets a guest return to what they submitted. It does **not** prevent deliberate duplicate voting: a
determined person can clear the cookie, open a private window, or use another device and vote again.

If a poll's integrity matters, make it **private**. Private polls are limited to invited registered
accounts, each of which can hold exactly one ballot, enforced by a database constraint.

Democratia does **not** fingerprint browsers and does not use IP addresses as participant identity.

---

## Security decisions

- **CSRF** on every state-changing form; **session regeneration** after login and after logout.
- **Passwords** hashed by Laravel; password changes require the current password.
- **Email verification** gates creating and managing polls, and casting a ballot as a registered
  participant. Public guests are unaffected — they never register.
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
  reset, guest identity creation, option submission, ballot submission and people search.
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
- **Guest data** is a display name and a token hash. There is no email address, no IP address and no
  fingerprint. Clearing the cookie orphans the participant record but does not delete it, because it
  may own a ballot.
- **Results are anonymous by default.** An owner may turn anonymity off, in which case the results page
  lists who took part and whether they voted — never how they voted. Guest token hashes are never
  rendered.
- **Activity logs** record who did what and when, plus identifiers and counts. They never contain guest
  tokens, ballot contents or option totals.
- **Logs** never contain a raw guest token or a vote total before publication.
- Users who own polls or have participated cannot be deleted while those records exist; the database
  refuses it. Account deletion therefore needs an explicit anonymisation policy, which this version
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
│   ├── ballots.php        voting interfaces, receipts, guest identity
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
2. an explicit guest choice in the session;
3. the long-lived `democratia_locale` cookie;
4. `config('app.locale')`.

Changing the language posts to `/locale`. For an authenticated user it updates the account, so the
choice follows them to every device; for a guest it writes both the session and the cookie. Either way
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

**Translation** works per file: add `resources/markdown/documentation/pt-PT/…` and it is served to
Portuguese readers. Any page without a translation falls back to English and says so in a notice, which
is more honest than a half-translated page. The changelog is fully translated; the documentation pages
are currently English only.

Markdown is rendered with `league/commonmark` (already present via the framework) configured to **strip**
raw HTML, so a stray tag in a source file can never become markup. Prose styling is hand-written against
the same semantic tokens as the rest of the interface, so it needs no typography plugin and no dark-mode
duplication.

---

## Architecture

See [`docs/architecture.md`](docs/architecture.md) for the reasoning: why Blade and Alpine, how
authenticated and guest participants share one domain model, how transitions are coordinated, how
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

548 tests, 2123 assertions.

| Area | File | Covers |
| --- | --- | --- |
| Lifecycle logic | `tests/Unit/PollPhaseResolverTest.php` | phase derivation, deadlines, allowed transitions |
| Borda scoring | `tests/Unit/BordaCountScorerTest.php` | points, distributions, tie-breaking, real ties |
| Approval scoring | `tests/Unit/ApprovalScorerTest.php` | totals, shares, ties, no hidden tie-breaker |
| Authentication | `AuthenticationTest`, `RegistrationTest`, `PasswordResetTest`, `EmailVerificationTest` | login, session regeneration, throttling, registration, reset, verification gating |
| Localization | `LocalizationTest`, `TranslationCompletenessTest` | default and switching, persistence, both locales on every page, translated validation and notifications, key parity, plurals, no hardcoded copy |
| Theming | `ThemeTest` | all three modes, persistence, pre-paint application, token layer |
| Poll creation | `PollCreationTest` | drafts, chronology, time zones, approval limits, invitees, public id entropy |
| Visibility | `PollVisibilityTest` | public links, no directory, private access, guessed ids, link regeneration |
| Authorization | `PollPolicyTest` | the full matrix across owner, admin, invitee, stranger, guest, and every phase |
| Roles and admin | `AdminAccessTest` | admin area access, account management, platform poll scope, role not mass assignable, self-demotion and self-deletion guards, the two rules that still apply |
| Admin seeding | `AdminUserSeederTest` | the administrator is always seeded, is idempotent, and never resets an existing password |
| Lifecycle | `PollLifecycleTest` | every transition, guards, idempotency, audit, events, request-time reconciliation |
| Options | `PollOptionTest` | owner and participant submission, validation, duplicates, immutability, guest identity, capacity, XSS |
| Ranked ballots | `RankingBallotTest` | complete rankings, every rejection, guest voting, receipts, end-to-end scoring |
| Approval ballots | `ApprovalBallotTest` | limits, duplicates, foreign options, totals, ties |
| Ballot integrity | `BallotIntegrityTest` | one ballot per participant, double submission, atomic edits, database constraints, revocation |
| Result secrecy | `ResultSecrecyTest` | no access and no markup before publication, owner included, export authorization, anonymity |
| Published results | `PublishedResultsTest` | winners, distribution, tie display, CSV, reproducibility, query counts |
| Scheduling | `AdvancePollsCommandTest` | due and not-due transitions, auto publication, repeat safety, chunking, reminders, schedule registration |
| Notifications | `PollNotificationTest` | invitations, no duplicates, in-app inbox, guests excluded, people search |
| Dashboard | `DashboardTest` | groupings, filters, pagination, bounded query count, profile |
| Demo data | `DemoDataSeederTest` | the seeded set renders for every account and hides what it should |
| Docs and changelog | `MarkdownPagesTest` | every page renders, shared shell, sidebar, contents anchors, prev/next, raw HTML stripped, both locales, fallback notice, both themes |
| Brand icons | `BrandIconsTest`, `OklchColourTest` | the icon set exists, matches the stylesheet accent, carries both palettes, rasterises correctly, and regenerates deterministically |
| Form rendering | `FormRenderingTest`, `FormControlAttributesTest` | every control carries a name, labels point at controls that exist, aria wiring reaches the control, and each form submits using only the fields it declares |
| Architecture | `ArchitectureTest` | strict types, no debug helpers, layer boundaries, pure scoring, single-path invariants |

---

## Known limitations

- **Guest identity is per browser.** Deliberate duplicate voting in a public poll is not prevented.
  Use a private poll where that matters.
- **Results are computed on every request.** Reproducibility was preferred over caching; the query
  loads all ballots for the poll. Fine for hundreds of ballots, not for hundreds of thousands.
- **Account deletion is limited.** An administrator can delete an account only when it owns no polls and
  has taken part in none; anything else is blocked at the database level, by design. Removing an account
  that holds records needs an anonymisation policy that this version does not define.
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
