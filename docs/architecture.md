# Democratia — architecture notes

This document records the decisions behind the code and, more importantly, why they were made. It is
meant for the next Laravel developer to work here.

---

## 1. Why Blade and Alpine, and not a SPA or Livewire

Democratia's hard requirements are about **trust**: a result must be reproducible, a total must be
unreachable before publication, a ballot must be impossible to duplicate. Every one of those is a
server concern. A client-heavy architecture would not have helped with any of them and would have
added a second place where state could disagree with the database.

So the server renders everything, and JavaScript is used only where the browser genuinely has
information the server does not — pointer gestures, the passage of time, the clipboard:

| Alpine component | Why it exists | What happens without JavaScript |
| --- | --- | --- |
| `rankingBallot` | drag-and-drop and one-click reordering | the per-row `<select>` is the real input; the ballot submits correctly |
| `approvalBallot` | live "2 of 3 selected" feedback | the server enforces the limit, which it does anyway |
| `countdown` | a ticking deadline | the absolute date is always rendered as text |
| `copyToClipboard` | one-click copy | the link is in a readonly input, selectable |
| `confirmable` | a native `<dialog>` confirmation | the button submits directly, still authorized |
| `toggle` | menus and progressive disclosure | menus are `x-cloak`ed; the footer carries the same controls |
| `userSearch` | invitation search without a page reload | already-invited people stay selected via `<noscript>` inputs |
| `pollForm` | reveals fields that only apply to some configurations | the fields are simply visible; validation is unchanged |

**Livewire was considered and rejected.** The searchable invitation selector is the one place it would
have obviously helped, and a 60-line Alpine component over a rate-limited JSON endpoint does the same
job without a second state paradigm, a second testing surface, or a Composer dependency. Every other
candidate workflow — poll creation, option management, dashboard filtering — is a plain form, and a
plain form is easier to reason about, easier to test, and works when JavaScript does not.

The rule the codebase follows: **the server is authoritative, and no interactive control is a security
boundary.** A disabled checkbox, a hidden button and an absent link are all courtesies. Each is backed
by a policy check and, where it matters, a database constraint.

### Design tokens instead of `dark:` everywhere

Two facts drove the theme design: the theme must be correct in the first byte of HTML, and there must
be exactly one copy of each view.

Both are satisfied by putting the palette in CSS custom properties and letting the cascade choose:
`:root` is light, a `prefers-color-scheme: dark` block is dark unless the document says otherwise, and
`:root[data-theme='dark']` overrides both. The server renders `data-theme` from the stored preference,
and **system mode renders no attribute at all**, which leaves the media query in charge.

The consequence worth calling out: because the decision is made by CSS and a server-rendered
attribute, **no bootstrap script runs**. The usual `<script>` that reads `localStorage` before first
paint — the thing that forces a CSP `script-src` exception, a nonce or a hash — does not exist here.

`@theme inline` exposes the tokens to Tailwind so `bg-raised` compiles straight to `var(--surface-raised)`
and follows the cascade at runtime.

The theme is supplied by a **view composer**, not middleware, because error pages render outside the
HTTP middleware stack. A 404 must still pick the right palette.

---

## 2. Participation requires an account, and how the old shape survives

Reading a poll needs no account. Acting on one does. That line runs through the whole codebase, and the
place it is most visible is `PollPolicy`: `view` and `viewResults` accept `?User`, and **every other
check takes a plain `User`**. That is not a stylistic choice — Laravel's Gate refuses a guest before
entering a policy method whose first parameter is not nullable, so the access model is enforced by the
type system rather than by a null check somebody could forget.

`Participant` remains the single entity every voting rule is written against:

```
Poll ──┬──▶ Participant ──▶ Ballot ──┬──▶ BallotPreference  (ranked)
       │      │                       └──▶ BallotSelection   (approval)
       │      │
       │      ├── user_id            ← the account taking part, always set today
       │      └── guest_token_hash   ← legacy: a browser, before accounts were required
       │
       └──▶ PollInvitation ──▶ User  (private polls only)
```

Nothing downstream of `Participant` knows or cares which shape a row has:
`SubmitRankingBallot`, `SubmitApprovalBallot`, `PollResultsQuery` and every ballot constraint operate on
a participant id.

`ResolveParticipant` is the single place a participant is found or created, and **both of its methods
take a non-nullable `User`**. That is what makes anonymous participation unrepresentable rather than
merely unrouted: there is no call you can write that creates one.

`ParticipantContext` memoises the lookup per account and poll. It caches only a *found* participant —
"not found" is deliberately not cached, because it is the one answer that changes within a request (the
next thing the request does may be to create the record). Caching it once produced a page that
redirected away from a ballot it had just accepted. `resolve()` is the find-or-create entry point, so
controllers no longer juggle cache invalidation by hand.

### Why the requirement was introduced

Public polls used to admit anyone holding the link, recognised by a token in a cookie. It worked, and it
was documented honestly, but it **identified a browser, not a person**: clearing the cookie or opening a
private window produced a second participant with a second vote.

Every fairness rule Democratia now makes — one ballot per participant, one option per contributor, points
that cannot be farmed — depends on a stable identity. None of them mean anything against a browser.

Requiring an account does **not** make ballot stuffing impossible; somebody determined can register
twice. It raises the cost from "open a private window" to "confirm another email address", and it gives
an organiser something to inspect. The honest answer to "how do I stop ballot stuffing?" is still:
**make the poll private**. Private polls admit only invited accounts, and `unique(poll_id,
participant_id)` on `ballots` makes a second ballot impossible.

### What happened to the old rows

They were kept, and they still count. `GuestTokenStore`, `ParticipantController` and `JoinPollRequest`
are gone, along with the `guest-identity` rate limiter and the `guest_cookie` config block — but the
`participants.guest_token_hash` column stays, because the rows holding it are the only record of who
suggested those options and cast those ballots.

Three methods read that history and nothing writes it:

| Method | Answers |
| --- | --- |
| `Participant::isLegacyGuest()` | is this row from before accounts were required |
| `Participant::displayName()` | the account's name, falling back to the stored snapshot |
| `PollOption::submitterName()` | the same, for an option's contributor |

Consequences, all tested: those ballots count towards results and towards turnout; their options remain
listed and attributed; named results label them plainly rather than presenting a historical browser as a
platform member; and they earn nobody points, because there is no account to credit.

An architecture test names the three deleted classes and fails if any is reintroduced, so reopening
anonymous voting cannot happen by accident.

`PollOption.submitted_by_name` survives on the same reasoning and for the same reason it is **absent from
the fillable list**: new submissions leave it null and read attribution through `submitted_by_user_id`,
so renaming a profile updates every option that account ever contributed.

Democratia deliberately does not fingerprint browsers, and does not use IP address as identity. An IP
is shared by whole offices and changes on every train journey; using it would produce both false
positives and false negatives while creating a privacy liability.

---

## 3. How poll transitions are coordinated

A poll's phase is a function of two things — its stored status and the clock — and those can disagree.
The scheduler can be paused, the queue can back up, a deploy can take a minute. The design assumption
is therefore: **the scheduler will sometimes be late, and the interface must never show a phase the
clock has already left.**

Three pieces, each with one job:

```
PollPhaseResolver          pure: (status, schedule, hasEnoughOptions, autoPublish, now) → status
        │
        ├── ReconcilePollStatus     walks the poll to the resolved status, one step at a time
        │        │
        │        ├── EnsurePollStatusIsCurrent   middleware, on every poll-facing route
        │        └── polls:advance               scheduled command, every minute
        │
        └── TransitionPoll          the only place `status` is ever written
```

`PollPhaseResolver` is pure and has no dependencies, so the whole phase table is unit-tested without a
database. Both the request path and the scheduler consult it, which is what guarantees they agree.

`TransitionPoll` is the single writer, and it gives five guarantees:

1. **Validated** against `PollStatus::allowedTransitions()`, so an impossible move throws
   `InvalidPollTransition` rather than corrupting state.
2. **Idempotent.** A status transition whose target is already reached is a no-op; a schedule shortcut
   whose boundary has passed is a no-op. Repeating a request changes nothing and logs nothing.
3. **Locked and transactional.** The row is `lockForUpdate`ed for the duration, so two concurrent
   requests cannot both pass the guard. (On SQLite this compiles away, but SQLite serialises writes;
   on MySQL and PostgreSQL the lock does real work.)
4. **Audited.** Every transition appends to `poll_activity_logs` with the actor and the resulting
   status.
5. **Announced.** The matching domain event fires *after* the transaction commits, so a listener can
   never notify about a change that has not been persisted.

### Schedule timestamps only move earlier

"Start voting now" sets `voting_open_at = min(existing, now)`. This one rule makes the manual and
automatic paths interchangeable: reconciling a transition that was due yesterday leaves yesterday's
timestamp alone rather than rewriting history to now.

### Two decisions worth defending

**A poll cannot start voting with fewer than two options.** If the voting window opens and the poll has
only one option, it stays in collecting-options. If the window then elapses entirely, the poll goes
straight to closed. The alternative — opening a vote on a single option — is not a vote.

**A poll whose voting window elapsed while the scheduler was down goes straight to closed, skipping
voting.** The audit log records `voting_closed`, not `voting_started`. This is a deliberate choice about
honesty: emailing "voting is open" about a window that shut yesterday would be a lie, and an audit
entry claiming a phase nobody could act in is worse than no entry. A test pins this behaviour.

**Withdrawing results also switches off automatic publication.** Without that, the next reconciliation
would republish them a second later. The withdrawal would appear to work and then silently undo itself
— exactly the class of bug that erodes trust in a voting tool.

---

## 4. How result secrecy is enforced

The requirement is absolute: nobody, **including the poll owner**, may reach option totals before
publication. Secrecy is treated as a backend concern with three independent layers, so no single
mistake can leak a result.

**Layer 1 — authorization.** `PollPolicy::viewResults()` is a *state* check, not a role check:

```php
return $poll->hasPublishedResults() ? Response::allow() : Response::deny(...);
```

Ownership grants management, never early sight. `PollPolicyTest` asserts the owner is refused in every
pre-publication phase.

**Layer 2 — the query refuses to compute.** `PollResultsQuery::for()` throws
`PollResultsNotPublished` unless the poll has published. This is the layer that matters most, because
it holds even if a controller forgets its `Gate::authorize`. Nothing can compute a total early —
including a mistaken internal call, a console command, or a future feature.

Two architecture tests keep the blast radius small:

- `App\Scoring\ScorerFactory` may only be used by `PollResultsQuery`.
- `PollResultsQuery` may only be used by the three result controllers.

**Layer 3 — nothing is rendered.** No view contains hidden result markup to be revealed later. Before
publication the results link is not rendered, the results button is absent, and `ResultSecrecyTest`
asserts the absence of both the link and the result labels from the owner's page, the participant page
and the receipt.

**What the owner may see during voting** is participation only: how many people were invited, how many
identified themselves, how many submitted. `PollParticipationSummary` computes exactly that and
deliberately never touches `ballot_preferences` or `ballot_selections` — the class comment says so, so
the next person does not add "just one total" to it.

The receipt confirms a ballot was recorded and shows the participant their own ballot back. It contains
no aggregate of any kind.

---

## 5. How ranking ties are handled

Two options can genuinely be tied. The design position is that **a real tie is a result, not a
problem**, and hiding it behind an arbitrary tie-breaker would be a lie about what the participants
said.

`ScoreboardBuilder` — shared by every scorer, so ordering behaves identically across methods — applies:

1. **Total score.** Borda points, or approval count.
2. **Position counts, in order.** More first places wins; if level, more second places; and so on down
   every rank.
3. **A tie.** Options that cannot be separated share a position and are flagged `tied`.

Two things it deliberately does not do:

- **Submission time is not a tie-breaker.** It would silently resolve real ties by an accident of
  timing.
- **Randomness is never used.** Results must be reproducible from stored ballots.

Options that cannot be separated are ordered by identifier so the *output* is stable and diffable,
while `tied` and `winnerOptionIds` tell the truth about the standing. `separatedAtPosition` records
which rank broke each near-tie, and the owner's results page shows that breakdown.

For approval voting there is no secondary key at all: equal approvals are a tie, because nothing in an
approval ballot distinguishes them.

Zero ballots means no winner, not a winner by default.

### The scoring boundary

`BallotScorer` is one of the few interfaces in the codebase, and it earns its place: it is a genuine
replaceable boundary, not ceremony. Scorers receive plain arrays of identifiers, never Eloquent models,
which is what lets the whole scoring layer be unit-tested without a database and is enforced by an
architecture test.

Adding Condorcet or instant-runoff means adding one class. No controller, view or route changes.

---

## 6. Why each database constraint was chosen

The principle: **the database protects what must never be wrong, even if application code is wrong.**
Constraints exist where a violation would be silent and unrecoverable, not everywhere.

| Constraint | What it makes impossible |
| --- | --- |
| `polls.public_id` unique | two polls answering to the same participant link |
| `participants` unique `(poll_id, user_id)` | one account holding two identities in a poll |
| `participants` unique `(poll_id, guest_token_hash)` | legacy rows: one browser holding two identities in a poll |
| `point_transactions` unique `idempotency_key` | **crediting the same thing twice**, however the requests race |
| `ballots` unique `(poll_id, participant_id)` | **a second ballot**, however the requests race |
| `ballots` unique `participant_id` | the same, from the other direction |
| `ballot_preferences` unique `(ballot_id, poll_option_id)` | ranking one option twice |
| `ballot_preferences` unique `(ballot_id, rank)` | two options sharing a position |
| `ballot_selections` unique `(ballot_id, poll_option_id)` | approving one option twice |
| `poll_invitations` unique `(poll_id, user_id)` | duplicate invitations |
| `ballot_*.poll_option_id` **RESTRICT** | deleting an option a ballot refers to |
| `polls.owner_id` **RESTRICT** | deleting a user who owns polls |
| `participants.user_id` **RESTRICT** | deleting a user who has voted |

Three of these deserve their reasoning spelled out.

**`RESTRICT` on `poll_option_id` is the real immutability guarantee.** The application refuses to edit
or remove an option after voting starts, and `PollOptionPolicy` refuses too — but a foreign key is what
makes it *impossible*. If those checks are ever bypassed, the database still refuses, and a ballot can
never point at nothing.

**NULL-distinct uniqueness on `participants`** is how one table serves both identity shapes portably.
SQLite, MySQL and PostgreSQL all treat NULLs as distinct inside a unique index, so the legacy rows
(each with `user_id = NULL`) coexist in a poll while any single account maps to one participant. No
partial or filtered index is needed, which is what keeps the schema portable.

**`point_transactions.idempotency_key` is the whole points-integrity story.** Every rule composes its key
from the rule and the subject being rewarded, so a replayed event, a retried job or a repeated scheduler
run collides with the row it already wrote. `AwardPoints` does check for an existing key first, but that
check only avoids a pointless insert — correctness under concurrency comes from catching the constraint
violation, because two simultaneous awards can both pass a `SELECT` and only one can win an index.

**`poll_id` is duplicated onto `ballots`**, which is denormalisation and therefore needs a reason. It
has two: it backs the `(poll_id, participant_id)` unique constraint that makes a second ballot
impossible, and it lets results aggregate without a join. The consistency strategy is that both columns
are written once at creation and never updated, so they cannot drift.

The XOR invariant on `participants` — exactly one of `user_id` and `guest_token_hash` — is enforced in
`ResolveParticipant` rather than by a `CHECK`, because Laravel's schema builder has no portable
`check()`. That is a conscious gap, and the reason the single-creation-path design matters. Since
participation began requiring an account the invariant is stronger than the schema shows: that method
takes a non-nullable `User`, so `user_id` is always set on anything it writes.

Indexes exist where the application actually queries: `(status, voting_open_at)`,
`(status, voting_close_at)`, `(status, options_close_at)` for the scheduler's due-poll scan;
`(poll_id, position)` for option display; `(poll_id, created_at)` for the activity log.

---

## 7. Roles, and the two rules a role does not lift

An account is a `member` or an `admin`. The distinction is a single enum-cast column with a database
default of `member`, deliberately **outside the fillable list** — registration and the profile form both
pass validated arrays straight to the model, so a `role` field smuggled into either must achieve
nothing. `ChangeUserRole` is the only path, and it authorizes first and logs after.

`Gate::before()` was the obvious way to implement "an admin can do everything" and was **rejected**. A
blanket allow would have silently granted the two abilities below along with everything else, and it
would have made the policy unreadable — you could no longer tell what an admin could do by reading
`PollPolicy`. Instead each ability admits admins explicitly, through one helper, and the two exceptions
are visible in the file rather than implied by its absence.

### What the role lifts

Ownership and invitation barriers, everywhere: `view`, `update`, `manageOptions`, `manageInvitations`,
`transition`, `regeneratePublicId`, `viewParticipation`, `exportResults` and `PollOptionPolicy::modify`
all treat an admin as they treat the owner. `viewAll` is admin-only and is what gates the
"everything on this platform" poll scope — checked inside `PollIndexQuery`, not merely hidden in the
filter, because a scope name arrives in a query string.

### What it does not lift, and why

**`viewResults` before publication.** This is a *phase* check that already refuses the poll's own owner.
Result secrecy is enforced three times over — policy, query, and the absence of hidden markup — and the
product's central claim is that *nobody* sees totals early. Admitting admins would rewrite that claim
rather than merely widen access, so it is left as a one-line change with a comment naming the
consequence and a test that fails loudly if someone makes it.

**`participate` on a private poll.** Administering a decision is not being entitled to it. An admin who
could add a ballot to any private poll would compromise every result on the platform, and the fix if an
admin should vote is to invite them, at which point they are a participant like any other.

Both are pinned by tests in `PollPolicyTest` and `AdminAccessTest`, so the guarantee is asserted from
outside rather than trusted to a comment.

### Deletion, again

`UserPolicy::delete` refuses an account that owns a poll or has taken part in one. The RESTRICT foreign
keys would refuse it anyway — that is exactly what they are for — so the policy exists to turn a database
error into an explanation. It also refuses an admin acting on themselves, as does `updateRole`: either
would let one person lock the platform out of its own administration by accident.

Administrative actions are recorded with `Log::info` and structured context rather than in a table. A
`poll_activity_logs` row is poll-scoped and does not fit, and inventing a general audit table was more
than this change needed. It is listed as a future improvement rather than pretended to be done.

## 8. Deletion and retention semantics

The governing decision: **a submitted ballot is never silently destroyed.** Deleting one would change a
result — possibly one already published — and destroy the audit trail. So deletion is narrow and
explicit.

**Poll deletion is limited to drafts.** A draft has never been visible to a participant and therefore
cannot have ballots, which makes deleting one safe by construction. `PollPolicy::delete()` enforces it,
and `RESTRICT` on the ballot foreign keys is the backstop if it is ever bypassed.

**Everything else is cancelled, not deleted.** `Cancelled` is terminal: the poll closes permanently,
every ballot is kept, and the record stays legible. The owner gets the outcome they wanted — the poll
is over — without losing the history.

**Revoking an invitation keeps the ballot.** The revoked person loses access immediately and cannot
change or resubmit anything, but a ballot they already cast stays and still counts. `RevokePollInvitation`
records `ballot_preserved` in the activity log so the decision is visible after the fact. The
alternative — deleting the ballot — would let an owner change a result by removing voters, which is
exactly what a voting tool must not permit.

**Ballots are retained indefinitely.** There is no expiry. Results must remain reproducible from stored
ballots for as long as the poll exists.

**Legacy participant data is minimal by design**: a display name and a token hash. No email address, no
IP address, no fingerprint. Those rows are never deleted, because each may own a ballot.

**The points ledger is append-only.** `point_transactions` is never updated and never deleted from. An
award that stops being valid is undone by writing a second row with the negated amount and
`reversal_of_id` pointing at the original, so a balance is always the sum of its history and a total that
drops can always be explained. `users.points_balance` is a cache of that sum, restatable at any time with
`php artisan points:rebuild-balances`.

**Activity logs** hold who did what, when, and which identifiers were involved. They never contain
participant tokens, ballot contents or option totals — `LogPollActivity` says so in its docblock, and
every call site passes only ids and counts. Reversal reasons are stored in ledger metadata for audit and
are never rendered publicly.

**Account deletion is not implemented, and that is a deliberate gap.** The `RESTRICT` foreign keys make
it impossible to delete a user who owns a poll or has participated. Supporting it properly requires an
anonymisation policy — replace the display name, keep the ballot — which is a product decision this
version does not make. The README lists it as a known limitation rather than pretending it works.

---

## 9. Code organisation

```
app/
├── Achievements/      AchievementDefinition, AchievementCatalogue, AchievementRegistry
│                      — definitions as data, and the graph validation
├── Actions/           one business use case each, command-named
│   ├── Achievements/  UnlockAchievement, UpdateAchievementProgress, EvaluateUserAchievements
│   ├── Auth/          RegisterUser
│   ├── Ballots/       PersistBallot (shared), SubmitRankingBallot, SubmitApprovalBallot
│   ├── DailyRewards/  ClaimDailyReward
│   ├── Participants/  ResolveParticipant
│   ├── Points/        AwardPoints, ReversePointTransaction, ReversePollPoints,
│   │                  RebuildPointBalances, and one awarder per rule
│   ├── PollOptions/   Add / Update / Remove / Reorder
│   └── Polls/         CreatePoll, UpdatePoll, TransitionPoll, ReconcilePollStatus,
│                      InviteUsersToPoll, RevokePollInvitation, RegeneratePollPublicId,
│                      LogPollActivity
├── Console/Commands/  AdvancePolls, RebuildPointBalances, BackfillPoints,
│                      EvaluateAchievements, RebuildDailyRewardStreaks, PruneNotifications
├── DailyRewards/      RewardSchedule (what a day pays), DailyRewardState (where an
│                      account stands) — both database-free apart from reading claims
├── Data/              immutable DTOs; Data/Scoring holds the database-free scoring inputs
├── Enums/             backed enums with translated labels
├── Events/            six poll lifecycle events, plus UserProfileUpdated
├── Exceptions/        domain refusals, all extending DomainRuleException
├── Http/
│   ├── Controllers/   thin; grouped by area (Auth, Polls, Public)
│   ├── Middleware/    SetLocale, EnsurePollStatusIsCurrent
│   └── Requests/      validation and authorization
├── Listeners/         notification dispatch and point awards, one class per event
├── Models/            relationships, casts, scopes, small state queries
├── Notifications/     four poll notifications over one shared base, plus the two
│                      request-time ones (achievement unlocked, reward claimed)
├── Policies/          PollPolicy, PollOptionPolicy, UserPolicy
├── Queries/Achievements/ AchievementProgressQuery — the tree with per-account state
├── Queries/DailyRewards/ ClaimHistory — claims grouped into consecutive-day runs
├── Queries/Points/    LedgerActivity — counts derived from the ledger; PointsBySource
│                      — the balance broken down by rule
├── Queries/Polls/     read models: cards, relevant polls, public directory, admin, filters,
│                      participation, audience, results
├── Queries/Rankings/  the leaderboard and its participation summary
├── Rules/             ContainsMeaningfulText
├── Scoring/           strategies behind BallotScorer, plus the shared ScoreboardBuilder
└── Support/           LocaleResolver, ThemeResolver, CollectionViewPreference,
                       ParticipantContext, PollPhaseResolver, PollCardPresenter,
                       PollTransitionOptions, SafeRedirect, RegionAwareMessageSelector,
                       MarkdownLibrary, ReleaseInformation, NotificationPresenter,
                       FlashNotifications, CollectionFragment
```

Things consciously **not** done, because each would have added ceremony without buying anything:

- **No repository layer.** Eloquent is the data layer. Query classes exist only where a read model is
  genuinely more complex than a scope — the relevant-polls collection, the leaderboard, the results read
  model — not as a blanket wrapper.
- **No generic collection-view framework.** The card/list toggle, filters, sorting and pagination are
  shared as one value object (`PollFilters`), one enum per axis, and a handful of Blade components. Three
  pages use them. Making it abstract enough for a fourth kind of record was not worth the indirection.
- **No interface per class.** `BallotScorer` is the only contract in the domain, and it exists because
  scoring strategies are genuinely replaceable. A second scoring method proves the boundary is real.
- **No generic `Services` folder.** Every action is named for the use case it performs.
- **No CQRS vocabulary.** `Actions` write, `Queries` read. Those two words are enough.
- **No event sourcing**, and no soft deletes with undefined semantics — archiving a poll is a soft
  delete with one defined meaning, recoverable by its owner and destroyable only by an administrator.
- **One moderation state, not a state machine.** `poll_options.status` is pending, approved or rejected,
  written only where a poll's owner asked to review what participants suggest. There is no transition
  table and no workflow engine: pending goes to one of the other two, through one gate, and nothing ever
  goes back.

Where a rule lives follows one principle: **validation belongs in Form Requests, invariants belong in
actions, and the important ones belong in the database too.** The overlap is intentional. A Form
Request gives a person a field-level error; an action refuses a replayed request whose world has since
changed; a constraint refuses regardless. `UpdatePoll` re-checks that the voting method has not changed
once ballots exist even though `UpdatePollRequest` already did, because the first ballot may have
arrived between the form being rendered and submitted.

Blade components are shared where they remove real duplication — form fields, buttons, cards, badges,
alerts, the poll card, the confirmation dialog — and no further. `PollCardPresenter` holds the
presentation decisions a card needs (which badge colour, which deadline sentence, which single action
matters to this viewer) so those choices are testable and not scattered through templates. It decides
nothing about authorization: every link it produces still passes a policy check when followed.

---

## 10. Concurrency, and every lock explained

Locks were added in exactly two places, each for a demonstrated race. Everywhere else, uniqueness
constraints and idempotent actions do the work.

**`TransitionPoll`** takes a row lock on the poll. Two requests — a scheduler tick and an owner
clicking "close voting" — can arrive together, both read `Voting`, and both try to close it. The lock
serialises them; the second finds the transition already applied and does nothing.

**`PersistBallot`** takes a row lock on the existing ballot. Two concurrent submissions for one
participant would otherwise both see "no ballot yet" and both insert. The lock narrows the window and
the unique constraint closes it: a genuine race raises
`UniqueConstraintViolationException`, which is caught and retried as an edit. **A double click is
therefore idempotent rather than an error** — the second click just updates the ballot the first
created.

Two non-locking mechanisms carry the rest:

**Notification claims are atomic conditional updates**, not locks:

```php
Poll::whereKey($id)->whereNull('voting_opened_notified_at')->update([...]) === 1
```

Exactly one caller sees `1`. Two overlapping scheduler runs cannot both notify — no coordination, no
lock, no cache key.

**Joining a poll relies on the unique constraint.** `ResolveParticipant` catches the violation a race
produces and returns whichever record won, because either is equally correct.

---

## 11. The points ledger

Points are the one feature where the naive implementation — `$user->increment('points')` in a controller
— fails in every direction at once: it double-credits on a retry, it cannot explain a total, and it
cannot be undone. So the design starts from the ledger.

`point_transactions` is **append-only and authoritative**. `users.points_balance` is a cache of its sum,
moved inside the same transaction as the row that changed it, and restatable with
`php artisan points:rebuild-balances --dry-run` to check before writing.

### The three properties everything else rests on

**Idempotent.** `PointTransaction::keyFor()` composes `rule:subject:user` into the unique
`idempotency_key`. A replayed event, a retried job or a repeated scheduler run inserts nothing the second
time — and because the guarantee comes from the index rather than from the preceding `SELECT`, two
concurrent awards race into a constraint violation instead of both crediting.

**Capped.** Daily ceilings live on `PointRule`, not in configuration, because the values are published on
a help page and asserted in tests — a rule whose worth drifts with an environment variable cannot honestly
be documented. A cap is all-or-nothing: an award that would cross the ceiling is skipped rather than paid
in part. `capGroup()` exists so the early-participation bonus draws from the ballot allowance instead of
opening a second budget.

**Reversible without deletion.** `ReversePointTransaction` writes a negative row referencing the award it
cancels, keyed off that award's id so a retried reversal cannot double-debit.

### Why timing does most of the anti-abuse work

The rules that could be farmed are paid **at the end**, which removes the abuse rather than policing it:

| Rule | Paid at | What that prevents |
| --- | --- | --- |
| `poll_option_accepted` | voting opens | an option withdrawn or removed before voting was never credited |
| `ballot_completed` | voting closes | editing a ballot cannot double-credit; a cancelled poll never paid |
| `early_participation_bonus` | voting closes | you cannot know at voting time whether the poll will reach five ballots |
| `winning_option` | results published | needs another person's poll, five ballots, and a winner |

`AwardPollCompletionPoints::hasGenuineTurnout()` is the single definition of "real turnout": two ballots
from non-owners, or three in total. Both thresholds exist because either alone has a hole — see the
docblock. The effect is that **owner-only activity qualifies for nothing.**

### Two rules whose amount is not fixed

`achievement_unlocked` and `daily_reward` pay a **variable** amount — the achievement's own value, the
schedule's value for that cycle day — so `PointRule::points()` cannot answer for them. Rather than
letting a caller optionally override any rule's value, `AwardPoints::handle()` takes `?int $points` and
`PointRule::hasVariablePoints()` makes the two cases mutually exclusive:

```php
if ($rule->hasVariablePoints() === ($points === null)) {
    throw new InvalidArgumentException(...);
}
```

Passing an amount for a fixed rule throws, and omitting it for a variable rule throws. A fixed rule's
worth therefore still cannot drift at a call site, which is the property the caps and the documentation
depend on. Neither rule is capped: an achievement is bounded by being unlockable once, and a daily reward
by the calendar.

### Where the wiring lives

One listener per event, auto-discovered, each delegating to an action:

```
PollPublished        → AwardPointsForPublishedPoll
PollVotingOpened     → AwardPointsForAcceptedOptions
PollVotingClosed     → AwardPointsForClosedPoll
                     → EvaluateAchievementsForClosedPoll     (voters and owner)
PollResultsPublished → AwardPointsForPublishedResults        (completion again, then winners)
                     → EvaluateAchievementsForPublishedResults
PollCancelled        → ReversePointsForCancelledPoll         (achievements are not reversed)
Verified             → AwardPointsForVerifiedProfile
                     → EvaluateAchievementsForVerifiedProfile
UserProfileUpdated   → AwardPointsForCompletedProfile
                     → EvaluateAchievementsForUpdatedProfile
```

Plus `ClaimDailyReward`, which evaluates `DAILY_KEYS` inline after the claim row exists — so the streak
the achievements read is the one just recorded.

Achievement evaluation is a **separate listener** on the same events rather than a step inside the point
awarders. The two are independent — an achievement can depend on a count no single award knows about, and
an award can happen for an achievement nobody is close to — and keeping them apart means a change to one
cannot silently alter the other.

There is deliberately **no listener on `PollPublished`**: nothing an achievement counts changes when a
poll is merely published. `first_poll` counts polls that *completed*, so evaluating at publication time
would be a guaranteed no-op, and adding it would suggest a relationship that does not exist.

Synchronous, not queued: the person who just closed their poll is looking at the page that renders their
balance, and the awards are a handful of indexed inserts. Queueing would buy nothing and open a window
where the page and the ledger disagree.

`PollResultsPublished` retries completion on purpose — results can be published for a poll whose close
event predates these rules — and the idempotency key makes the second attempt free.

Architecture tests enforce that **controllers, models, requests and policies never touch the ledger**, and
that every rule goes through `AwardPoints`.

### The one lifecycle subtlety

A poll with automatic result publication cannot be cancelled after voting closes: the reconciler moves it
to `ResultsPublished` on the next request, and `ResultsPublished` may only transition back to `Closed`.
Reversal on cancellation therefore applies to polls cancelled while collecting or voting, and to closed
polls with manual publication. This is pre-existing lifecycle behaviour, not a points decision, and the
test that covers it says so.

---

## 12. The leaderboard

Three problems at once, in `RankingQuery`.

**Privacy.** `User::listedInRankings()` is applied first and unconditionally, so an account that opted out
is absent before any search term, period or page is considered — it cannot be surfaced by a parameter
combination, and the reported total is the total of that narrowed set. Rows leave the query as
`RankingEntry`, which has **no field for an email address**, so a template cannot leak what it was never
handed.

**Correct ranks under pagination.** Competition ranking (1, 2, 2, 4) cannot be derived from a page: the
first row of page two needs to know how many accounts outscore it, and they are not on that page. So its
rank comes from one counting query over the whole board, and the rest are walked from there. Page one
skips the count, since it starts at rank one by definition.

Secondary ordering is presentation only. It decides which of two level accounts prints first; it never
decides which ranks higher, and both show the same number.

**Cost.** All-time reads `users.points_balance` — one indexed column, no join to the ledger. Only a
bounded period pays for an aggregate, and then it is one grouped `LEFT JOIN`, not a query per row. The
left join matters: `whereHas` would drop an account with nothing in the window before the aggregate ran,
where the requirement is that it scores zero and is then filtered out.

`standingFor()` answers for hidden accounts too, counted against the real board — hiding a row from other
people is not hiding it from its owner.

---

## 13. Achievements

### Definitions are code, not rows

`App\Achievements\AchievementCatalogue` returns seventeen `AchievementDefinition` value objects. There
is no achievements table, and adding one would be a mistake for two reasons.

The first is review. An achievement is a rule about what the product values. Kept in the catalogue, a
new one arrives as a diff somebody reads, tests and translates. Kept in a table, it arrives as an
`INSERT` nobody saw.

The second is the harder constraint: **an administrator must not be able to write executable unlock
logic into the database.** The way to guarantee that is for there to be nothing to execute. A definition
holds only data — a key, a category, an icon name, a point value, a target, a list of prerequisite keys,
and three booleans. The *evaluation* lives in typed actions. An architecture test asserts the
achievement layer never reaches `eval`, `call_user_func` or `unserialize`, so the guarantee is enforced
rather than merely intended.

`key` is the one field that is part of the database contract: it is stored on every `user_achievements`
row and in the metadata of every points ledger entry. **Renaming a key rewrites history.** Retiring an
achievement means `isActive: false`, which stops new unlocks and leaves existing ones readable.

### The graph, and why cycles fail loudly

Prerequisites form a directed graph. `AchievementRegistry` validates it on first use and throws on two
mistakes that would otherwise be silent:

- a prerequisite naming a key that does not exist, which makes the dependent permanently unreachable;
- a cycle, which makes every achievement in it permanently unreachable.

Cycle detection is a depth-first search with three-colour marking — the standard algorithm — and the
exception names the path, because "there is a cycle somewhere in seventeen nodes" is not an actionable
message. Both are developer errors, so they fail at the first call rather than being logged and skipped.
`tests/Feature/AchievementsTest.php` proves this against constructed graphs (direct cycle, three-node
cycle, self-reference, and a diamond that must be *accepted*), which is why the registry takes an
optional catalogue in its constructor: the validation is testable without adding a broken achievement to
the shipped set.

### Progress is set, never incremented

`UpdateAchievementProgress` takes the **current true count** and writes it. It does not add one.

This is the single most important decision in the subsystem. An unlock can be reached from a listener, a
backfill command and a retried queue job, potentially at once. Incrementing would drift the first time
any of those overlapped, and no amount of care at the call sites would fix it. Recomputing makes the
operation idempotent by construction: applying the same event twice writes the same number.

Two clamps sit on top. Progress never decreases, so a recount that comes back lower — a cancelled poll,
an invalidated ballot — cannot take away visible progress towards something somebody is working on. And
it is capped at the target, because "12 of 10" reads as a bug.

### Counts come from the ledger where a rule already encodes the condition

`EvaluateUserAchievements` derives most counts through `App\Queries\Points\LedgerActivity` rather than
re-querying polls. A `poll_option_accepted` transaction means precisely "this person's option reached the
ballot in somebody else's poll"; a `winning_option` transaction means precisely "their option won a poll
with at least five ballots". Those conditions were written once, in the awarders, and are tested there.
Recomputing them here would be two implementations of one rule, and they would drift.

Where no ledger entry corresponds — ballots, owned polls, streaks — the count is a direct aggregate.

Evaluation is **scoped**: callers pass a key group (`BALLOT_KEYS`, `POLL_KEYS`, …) so a finalised ballot
does not trigger a poll-ownership aggregate. Nothing scans all seventeen on every request.

### Unlocking is idempotent at three levels

1. `UnlockAchievement::claim()` uses a conditional update, so exactly one caller wins the race.
2. A unique index on `(user_id, achievement_key)` makes a second row impossible.
3. `AwardPoints` keys on rule and subject, so the ledger cannot double-credit even if the action were
   somehow entered twice.

Prerequisites are enforced inside the action rather than trusted from the caller. An achievement whose
path is incomplete silently does not unlock, and unlocks later when the missing prerequisite arrives —
because progress is re-evaluated on each relevant event.

### Achievements are durable, and points are not always

When a closed poll is cancelled, `ReversePollPoints` reverses the ballot awards. It does **not** revoke
achievements. The voter did cast their first ballot; cancelling was the organiser's administrative act,
and taking a badge off a voter for somebody else's decision would punish the wrong person. Asserted in
`PointsTest.php` — "keeps achievements earned in a poll that was later cancelled".

### Backfilling

`php artisan achievements:evaluate` exists because whether to award history is a product decision, not a
migration. It suppresses notifications: somebody who has been here for months would otherwise receive a
dozen unlock notifications at once, which reads as a bug rather than a reward. `--dry-run` reports
inside a rolled-back transaction; `--user=` takes an id or email; `--only=` takes keys and **fails** on
an unknown one rather than silently evaluating everything.

---

## 14. Notifications

### Payloads store keys, not sentences

A notification's `data` column holds a translation key plus its parameters. `NotificationPresenter`
renders it at read time, in the reader's *current* language. Switch from English to Portuguese and the
whole history switches too.

Storing rendered text would have frozen each notification in the language its recipient happened to be
using when it arrived. Storing rendered *HTML* would additionally have put unescaped markup into the
interface and bypassed translation entirely; an architecture test asserts the notification classes never
touch `View` or `HtmlString`.

Two robustness rules earn their place in the presenter:

- **Legacy rows.** Notifications written before the key/params shape stored `title` and `body`. Those
  are used verbatim when no key is present, so upgrading blanked nobody's history.
- **Missing content.** A payload with neither a key nor stored text renders as
  `notifications.unavailable` rather than an empty card, and a `url` that cannot be rebuilt renders with
  no action rather than throwing a routing exception and taking down the page.

### Two delivery paths, deliberately different

`FlashNotifications::send()` handles anything **the reader just caused**. It stores the row, marks it
read immediately, and pushes the presented text into a flashed session key for the overlay. The overlay
*is* the reader seeing it, so it must not also sit unread on the bell demanding attention already given.

Everything else goes through `$user->notify()` and waits unread.

This is why `AchievementUnlockedNotification` and `DailyRewardClaimedNotification` are the only two
notifications **not** implementing `ShouldQueue` — the row must exist before the response renders. An
architecture test pins both halves of that rule so neither drifts.

### The overlay is not layout

`resources/views/components/flash-notifications.blade.php` is `fixed` with `pointer-events-none` on the
container: the page beneath is unmoved and still clickable everywhere the cards are not, so nothing
reflows when one appears or leaves. `aria-live="polite"` with `aria-atomic="false"` means a screen reader
finishes its sentence first; focus is never moved, because these appear *after* an action while the
reader is often already reading something else. Every transition is `motion-safe`. Each card auto-
dismisses after five seconds, pauses while hovered or focused, and has a close button.

Session `flash` rather than `put`, so a reload does not replay it — asserted directly.

### Opening the list marks nothing read

A list that clears itself on sight cannot be used to track what still needs attention. Reading is always
explicit: per item, or "mark all as read". Every controller method scopes to
`$request->user()->notifications()`, so another account's notification is reported as **missing** rather
than forbidden — its existence is not this reader's business either.

### Retention

`php artisan notifications:prune` deletes read notifications after 180 days. Two exceptions:
**unread notifications are never pruned by age**, because deleting something nobody has seen loses it
silently; and **achievement unlocks are kept for the life of the account**, because they record
something earned rather than a passing alert.

---

## 15. Daily rewards

### Calendar days, computed on the server

`DailyRewardState` computes the local calendar date in the **application** timezone
(`Europe/Lisbon` by default). Democratia has no per-account timezone — polls carry one, accounts do not
— and inventing one purely to decide when a day rolls over would add a setting nobody asked for plus an
anti-abuse problem (somebody switching it to claim twice) that would then need solving. It is documented
as a limitation and the boundary is stated in the interface.

Timestamps stay UTC; only the *date* is computed in the application zone. That is what makes a claim at
00:30 Lisbon count as the new day, and it survives daylight saving because a calendar date has no time
component to shift.

Calendar days, not rolling windows: claiming at 23:50 and again at 00:10 is two days. A 24-hour window
would refuse, which is not what "daily" means to anybody. Nothing — date, offset, streak or amount — is
read from the request.

### The cycle caps, and that is the whole point

`RewardSchedule` pays 1/5/2/10/3/30 across six bands of a thirty-day cycle, **then repeats**. A streak
keeps counting up (day 47 is still day 47 to the reader) but the reward comes from where that lands in
the cycle, so day 31 pays like day 1.

A perfect cycle pays 114 points. Organising a handful of real polls over the same month earns more, and
that ordering is the design constraint: turning up should be worth something and never worth more than
taking part. Without the cap, a long enough streak would eventually out-earn every other route and the
leaderboard would rank persistence at logging in above participation.

### The unique index is the safety mechanism

A unique index on `(user_id, claim_date)` is what makes a double claim impossible. `ClaimDailyReward`
checks first as an optimisation, then catches `UniqueConstraintViolationException` and returns the claim
the winning request created, reported as `already_claimed`. So a double-clicked button yields one row,
one ledger entry, and an informational message — not an error, because the reader did nothing wrong.

**No disabled button is relied upon for any of this.** The brief is explicit about that, and a disabled
button is a hint about intent, not a constraint.

### Three places to claim, one route

The claim is offered from the dashboard panel, the rewards page and a pop-up shown once after signing
in. All three are the same `POST /daily-reward`, which is what makes them unable to disagree: there is
one set of guards, one unique index and one ledger write behind every one of them.

The pop-up deserves its own note, because it looks like the thing §7.2 forbids and is not. It **offers**;
it never awards. `PromptDailyRewardOnSignIn` listens for `Login` and, only when today is genuinely
unclaimed, sets a session flag. The component reads that flag with `pull()` — so it renders once and not
on every subsequent page — re-checks that the reward is still unclaimed, and draws a native `<dialog>`
containing an ordinary POST form. Signing in writes nothing to the ledger, and a test asserts exactly
that: sign in, load two pages, and both the claim table and the balance are still empty.

A native `<dialog>` rather than a hand-rolled overlay, so focus trapping, Escape and an inert background
come from the platform. It is opened from `x-init`, which means with JavaScript unavailable nothing
appears and nothing is broken — the same claim panel is on the dashboard either way.

Points, streak day and cycle day are all stored on the claim as **snapshots**. Recomputing them later —
after a schedule change — must never restate what somebody was actually paid.
`daily-rewards:rebuild-streaks` corrects a wrong `streak_day` from the claim history and deliberately
leaves `points` alone for exactly that reason.

---

## 16. Manual refresh, and why there is no live updating

There is no broadcasting, no polling loop, no websocket and no SSE. An architecture test asserts the
entire application never touches Laravel's broadcasting contracts, so reintroducing any of it fails a
test rather than quietly turning the manual controls into decoration.

Refreshing works because **`EnsurePollStatusIsCurrent` already reconciles the lifecycle on every poll
request**, and writes only when a transition is due. A refresh is therefore an ordinary GET of the same
page with `X-Requested-With: XMLHttpRequest`; the middleware brings the poll current, and the controller
returns a fragment instead of the full page. No transition logic is duplicated, which is what keeps a
fragment from reporting a different status from the page it belongs to. Tested: repeated refreshes
produce one transition, and an already-current poll is not written to at all.

`CollectionFragment` is the whole mechanism — one `render()` that picks the fragment view when the
request is AJAX and the full page otherwise.

**The controls sit in the region's header, not in the refreshed content.** Search, sort, filters and
layout are passed to `x-refresh-region` through its `controls` slot, which renders outside the element a
refresh replaces. The refresh button is in that same row — so it is still inside the region and still
uses its Alpine scope — but a refresh swaps only the count, the applied-filter chips and the collection.
That is what makes "a refresh never discards what you were typing" true by construction rather than by
remembering: the markup holding the input was never in the swap.

Everything in that row is a GET. Sort and layout are links because each replaces one value; search and
the filter panel are small forms because they gather input first. Each carries the others forward as
hidden fields or query parameters, so changing one setting never silently clears another — and the
resulting URL is the entire state, which is what makes it bookmarkable and what makes the back button
behave.

Two consequences fall out for free rather than needing code:

- **Filters, sorting, view mode and pagination survive**, because the refresh URL is
  `request()->fullUrl()`. State is preserved by construction.
- **Unsaved input survives**, because the forms that accept text sit outside the refreshed region.

The requirement that mattered most: a refresh re-evaluates **the available actions** alongside the
status. A refresh that updated the status text and left a stale "Vote" button would be worse than no
refresh at all — the page would look current and then fail on use. Fragments therefore re-render the
action area from the same freshly-resolved state, and the tests assert the button disappears, not just
that the label changes.

GET for read-only refresh, POST for writes, throttled per user and per IP.

### Releases are dated, not numbered

`ReleaseInformation` resolves the release date from config (`APP_RELEASED_AT`), falling back to the
newest changelog entry. Changelog files are named and headed with ISO dates and formatted per locale
with `isoFormat('LL')` at render time. There is exactly one statement of the date in the interface — the
footer — because the brief forbids hardcoding it in several templates, and an architecture test asserts
no `VERSION` constant or `version` config key exists anywhere under `app/` or `config/`.

---

## 17. One page for points, rewards and achievements

`/rewards` shows the balance, where it came from, the daily reward with its schedule and streak history,
and the achievement graph. These were three plausible pages and are deliberately one, because they are
three views of a single subject: a reader asking "how am I doing?" should not have to visit three pages
and add the numbers up, and three pages sourcing the same totals independently is three chances for them
to disagree.

`/achievements` is kept as a redirect to `#achievements` on this page rather than removed, because the
documentation and older stored notifications both link to it.

### The breakdown has to add up

`PointsBySource` includes reversals in each rule's sum rather than hiding them, so a rule that awarded
ten and then gave them back shows zero and the rows still total the balance printed beside them. A
breakdown that does not reconcile with the number next to it invites the reader to distrust both, which
is worse than showing no breakdown at all. Rules that have never paid this account are omitted, because
a column of zeroes is noise.

### Streaks are described as runs, not dates

`ClaimHistory` reads the claims once, ascending, and groups them into consecutive-day runs. "Seven days,
3 to 9 July, 14 points" is the shape somebody thinks in; a list of thirty dates is not. A run counts as
*current* while its last day is today **or yesterday** — the streak is not broken until today ends
unclaimed, and telling somebody at 9am that it is over would be wrong. Only the twelve most recent runs
are listed and the count of the rest is stated, because silently truncating reads as "this is
everything".

### The achievement tree is structure with decoration on top

The graph is a nested `<ul>`: each achievement's dependents are its child list. The connector lines are
borders and pseudo-elements drawn on that structure, and the frames are CSS `clip-path`. Nothing is a
canvas, an image map, or absolutely-positioned divs whose relationship exists only visually — §5.9 rules
that out, and a screen reader walks the paths in the order the tree draws them.

Each tile is a `<button>` whose accessible name states the achievement, its state and its progress, so
everything the frame and the fill convey visually is also available as text. The frame shape encodes the
*kind* of achievement (done-once, counts-to-a-target, rare) rather than its state, so the shape stays
put as somebody progresses and only the fill changes.

The panel is dark in both themes, which is a deliberate exception to the rest of the application. The
framed-tile look depends on tiles reading as lighter than their surroundings, so everything inside
carries its own foreground colours rather than inheriting the page's. Below the tree, the same
achievements appear as a plain descriptive list — not a fallback, but the form to read when deciding what
to go and do, where the tree is for seeing how far along a path you are.

The look is *inspired by* the framed-tile advancement screens common to this genre. None of it uses
anybody else's artwork, item names, fonts or exact art: the frames are CSS borders and clip paths, and
the glyphs come from the application's own inline icon set.

---

### Pinning is an ordering, never a filter

`poll_pins` is a join table, not a column on `polls`: two people can disagree about whether a poll
matters, and a pin is invisible to everybody but its owner. A column would have put one person's
ordering preference on a record they may not own.

`RelevantPollsQuery` adds `withExists(['pins as is_pinned' => …])` scoped to the reader — one subquery
per row rather than a loaded relation — and then `orderByDesc('is_pinned')` **before** the filters are
applied. That ordering matters: `PollFilters::applyTo` ends by applying the sort, and the first
`orderBy` wins, so pinned polls lead and the reader's chosen sort becomes the tiebreak within each
group.

The pin is applied as an ORDER BY and never as a WHERE. A pinned draft therefore does not appear in a
list filtered to "voting" — a pin that overrode a filter would make the filtered list quietly wrong,
which is worse than the pin being ignored for one view. Asserted directly in `PollPinningTest`.

`TogglePollPin` is idempotent in both directions and catches the unique-constraint violation rather
than checking first, because a check-then-insert still races on a double-pressed button. Authorisation
is the ordinary `view` policy: pinning grants nothing and reveals nothing, so the only question is
whether the reader may open the poll at all — without that check somebody could learn a private poll
exists from their own dashboard.

The toggle renders only where `is_pinned` was selected. On the public directory and the admin list the
attribute is absent and the control is simply not drawn, which is better than showing a wrong state or
paying for a query per row.

---

## 18. What a reviewer should check first

If you have five minutes and want to know whether this codebase does what it claims:

1. `app/Policies/PollPolicy.php` — the whole poll authorization model, admin included, in one file. The
   nullability of the first parameter *is* the read/act boundary.
2. `app/Queries/Polls/PollResultsQuery.php` — the guard that makes early totals impossible.
3. `app/Actions/Polls/TransitionPoll.php` — the single writer of `status`, with its five guarantees.
4. `app/Actions/Points/AwardPoints.php` — idempotency, caps and the cached balance in one file.
5. `app/Queries/Rankings/RankingQuery.php` — privacy, competition ranking and cost, with the reasoning.
6. `app/Scoring/ScoreboardBuilder.php` — tie handling, and the choice not to break real ties.
7. `tests/Feature/ResultSecrecyTest.php` and `tests/Feature/BallotIntegrityTest.php` — the two
   properties the product lives or dies by, asserted from the outside.
8. `tests/Feature/ArchitectureTest.php` — the layer boundaries, enforced rather than described.
9. `app/Policies/UserPolicy.php` — account administration, and the guards that stop an admin locking
   themselves out.
10. `app/Achievements/AchievementRegistry.php` — the graph validation, and why definitions are code.
11. `app/Actions/Achievements/UpdateAchievementProgress.php` — progress set rather than incremented,
    which is what makes the whole subsystem idempotent.
12. `app/Support/FlashNotifications.php` — the read/unread split between what the reader caused and
    what happened while they were away.
13. `app/DailyRewards/RewardSchedule.php` — the cap, and the arithmetic showing it stays below
    participation.
14. `app/Support/CollectionFragment.php` and `app/Http/Controllers/Polls/PollFragmentController.php` —
    manual refresh in about forty lines, reusing the lifecycle middleware instead of duplicating it.
15. `app/Listeners/PromptDailyRewardOnSignIn.php` — the distinction between offering a reward on sign-in
    and awarding one, which is the whole of §7.2 in one short class.
16. `app/Queries/Points/PointsBySource.php` — why the breakdown includes reversals.
17. `app/Queries/Polls/RelevantPollsQuery.php` — why pinning is an ORDER BY applied before the
    filters, and never a WHERE.
