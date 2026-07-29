---
title: For developers
section: Reference
summary: How the code is laid out, where the important rules live, and how to extend it.
---

Democratia is a conventional Laravel application. Nothing here requires learning a framework within the
framework.

## Layout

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

Writes go through `Actions`, reads through `Queries`. Those two words are the whole architecture
vocabulary — no repositories, no CQRS terminology, no service locator.

## Where the important rules live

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

If you read those seven files you will understand the system.

## Adding a voting method

Scoring sits behind one contract. Implement it, register it, done — no controller or view changes.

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

## Validation happens more than once, on purpose

A form request gives someone a field-level error. An action re-checks the same invariant, because a form
can be submitted after the world it was rendered against has changed — the first ballot may arrive
between rendering the edit form and submitting it. The database enforces the ones that must never be
wrong.

That overlap is intentional, not redundancy. If you add a rule, consider all three layers.

## Testing

```bash
php artisan test --compact          # 548 tests
vendor/bin/pest --parallel          # faster
vendor/bin/pest --parallel --tia    # only what your changes affect
```

Unit tests cover the pure logic — phase derivation and both scorers — with no database at all. Feature
tests drive real HTTP requests. Architecture tests enforce the layer boundaries, so a violation fails the
build rather than being noticed in review.

Two test files are worth reading before you change anything:

- `tests/Feature/ResultSecrecyTest.php`
- `tests/Feature/BallotIntegrityTest.php`

Those assert the two properties the product lives or dies by.

## Frontend

Server-rendered Blade with Alpine.js for the few places the browser knows something the server does not:
pointer gestures, elapsed time, the clipboard.

Every Alpine component has a working fallback. The ranking interface is the clearest example — the real
input is a position dropdown per row, so dragging is a convenience and the ballot submits correctly
without JavaScript.

**Alpine components read their configuration from `data-` attributes.** No translated copy lives in
JavaScript, which is what lets one component work in both languages.

## Styling

Tailwind 4, with every colour coming from a semantic token defined once in `resources/css/app.css`. Write
`bg-raised text-ink border-line`, not `bg-white dark:bg-gray-900`. There is one copy of every view and it
works in both themes.

The brand mark is a single dot in `--accent`, and the favicon is the same mark. If you change the accent,
run:

```bash
php artisan brand:icons
```

That regenerates `favicon.svg`, `favicon.ico` and `apple-touch-icon.png` from the stylesheet, so the tab
icon cannot drift from the header. A test fails if the committed files are stale.

## Editing these pages

The documentation and changelog are markdown files:

```
resources/markdown/
├── documentation/en/NN-slug.md
└── changelog/en/NN-slug.md
```

`NN` orders the page and `slug` becomes its URL. Three optional front-matter keys are read:

```markdown
---
title: Collecting options
section: Running a poll
summary: One sentence shown under the heading.
---
```

Add a file and it appears in the sidebar. No route, no controller, no rebuild — and in production the
cache invalidates itself from the file timestamps.

Raw HTML in a page is stripped rather than rendered, so a stray tag cannot become markup.

## Conventions worth keeping

- `declare(strict_types=1);` everywhere, enforced by a test.
- Explicit return types and typed properties.
- `CarbonImmutable` for every date. Dates are values, not mutable state.
- Actions named as commands: `PublishPoll`, not `PollPublisher`.
- No `dd`, `dump` or `ray` in committed code — a test fails the build.
- Run `vendor/bin/pint` before committing.

## Further reading

`docs/architecture.md` in the repository records the reasoning behind each decision: why Blade rather
than a SPA, how the two participant kinds share one model, how transitions are coordinated, how secrecy
is enforced, why each database constraint exists, and what deletion means.
