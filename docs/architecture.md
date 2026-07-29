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

## 2. How authenticated users and public guests share one domain model

This was the central modelling decision. The naive approach — one path for members, another for guests
— would have duplicated every voting rule, and the duplicates would have drifted.

Instead there is one entity, `Participant`, and **every voting rule is written against it**:

```
Poll ──┬──▶ Participant ──▶ Ballot ──┬──▶ BallotPreference  (ranked)
       │      │                       └──▶ BallotSelection   (approval)
       │      │
       │      ├── user_id            ← a registered account, or
       │      └── guest_token_hash   ← a browser holding a token
       │
       └──▶ PollInvitation ──▶ User  (private polls only)
```

Exactly one of `user_id` and `guest_token_hash` is set. Nothing downstream of `Participant` knows or
cares which: `SubmitRankingBallot`, `SubmitApprovalBallot`, `PollResultsQuery` and every ballot
constraint operate on a participant id.

`ResolveParticipant` is the single place a participant is found or created. `ParticipantContext`
memoises the lookup per request and poll, so a page that asks several times still runs one query.

### The guest token

`GuestTokenStore` issues 43 characters from `Str::random` and puts them in an encrypted, HTTP-only,
`SameSite=Lax` cookie. The database stores only `hash('sha256', $token)`.

SHA-256 rather than bcrypt is deliberate and worth justifying: the input is 32 bytes of cryptographic
randomness, not a low-entropy human secret. There is no dictionary to attack, so a slow hash would buy
nothing and cost a hash on every request. What the hash does buy is that **a copy of the database
cannot be used to impersonate a guest**.

### What this protects and what it does not

It reliably prevents *accidental* double submission and lets a guest return to what they submitted.
It does **not** prevent deliberate duplicate voting — clearing a cookie is trivial. The README says
so plainly, and the guest-identity form says so in the interface.

The honest answer to "how do I stop ballot stuffing?" is: **make the poll private**. Private polls
admit only invited registered accounts, and `unique(poll_id, participant_id)` on `ballots` makes a
second ballot impossible.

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
| `participants` unique `(poll_id, guest_token_hash)` | one browser holding two identities in a poll |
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

**NULL-distinct uniqueness on `participants`** is how one table serves both identity kinds portably.
SQLite, MySQL and PostgreSQL all treat NULLs as distinct inside a unique index, so many guests coexist
in a poll (each with `user_id = NULL`) while any single account or token maps to one participant. No
partial or filtered index is needed, which is what keeps the schema portable.

**`poll_id` is duplicated onto `ballots`**, which is denormalisation and therefore needs a reason. It
has two: it backs the `(poll_id, participant_id)` unique constraint that makes a second ballot
impossible, and it lets results aggregate without a join. The consistency strategy is that both columns
are written once at creation and never updated, so they cannot drift.

The XOR invariant on `participants` — exactly one of `user_id` and `guest_token_hash` — is enforced in
`ResolveParticipant` rather than by a `CHECK`, because Laravel's schema builder has no portable
`check()`. That is a conscious gap, and the reason the single-creation-path design matters.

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

**Guest data is minimal by design**: a display name and a token hash. No email address, no IP address,
no fingerprint. Clearing the cookie orphans the participant record rather than deleting it, because it
may own a ballot.

**Activity logs** hold who did what, when, and which identifiers were involved. They never contain
guest tokens, ballot contents or option totals — `LogPollActivity` says so in its docblock, and every
call site passes only ids and counts.

**Account deletion is not implemented, and that is a deliberate gap.** The `RESTRICT` foreign keys make
it impossible to delete a user who owns a poll or has participated. Supporting it properly requires an
anonymisation policy — replace the display name, keep the ballot — which is a product decision this
version does not make. The README lists it as a known limitation rather than pretending it works.

---

## 9. Code organisation

```
app/
├── Actions/           one business use case each, command-named
│   ├── Auth/          RegisterUser
│   ├── Ballots/       PersistBallot (shared), SubmitRankingBallot, SubmitApprovalBallot
│   ├── Participants/  ResolveParticipant
│   ├── PollOptions/   Add / Update / Remove / Reorder
│   └── Polls/         CreatePoll, UpdatePoll, TransitionPoll, ReconcilePollStatus,
│                      InviteUsersToPoll, RevokePollInvitation, RegeneratePollPublicId,
│                      LogPollActivity
├── Console/Commands/  AdvancePolls
├── Data/              immutable DTOs; Data/Scoring holds the database-free scoring inputs
├── Enums/             backed enums with translated labels
├── Events/            five domain events
├── Exceptions/        domain refusals, all extending DomainRuleException
├── Http/
│   ├── Controllers/   thin; grouped by area (Auth, Polls, Public)
│   ├── Middleware/    SetLocale, EnsurePollStatusIsCurrent
│   └── Requests/      validation and authorization
├── Listeners/         notification dispatch
├── Models/            relationships, casts, scopes, small state queries
├── Notifications/     four poll notifications over one shared base
├── Policies/          PollPolicy, PollOptionPolicy, UserPolicy
├── Queries/Polls/     read models: cards, dashboard groups, index, participation, audience, results
├── Rules/             ContainsMeaningfulText
├── Scoring/           strategies behind BallotScorer, plus the shared ScoreboardBuilder
└── Support/           LocaleResolver, ThemeResolver, GuestTokenStore, ParticipantContext,
                       PollPhaseResolver, PollCardPresenter, PollTransitionOptions,
                       SafeRedirect, RegionAwareMessageSelector
```

Things consciously **not** done, because each would have added ceremony without buying anything:

- **No repository layer.** Eloquent is the data layer. Query classes exist only where a read model is
  genuinely more complex than a scope — the dashboard groupings, the results read model — not as a
  blanket wrapper.
- **No interface per class.** `BallotScorer` is the only contract in the domain, and it exists because
  scoring strategies are genuinely replaceable. A second scoring method proves the boundary is real.
- **No generic `Services` folder.** Every action is named for the use case it performs.
- **No CQRS vocabulary.** `Actions` write, `Queries` read. Those two words are enough.
- **No moderation state machine**, no soft deletes with undefined semantics, no event sourcing.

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

## 11. What a reviewer should check first

If you have five minutes and want to know whether this codebase does what it claims:

1. `app/Policies/PollPolicy.php` — the whole poll authorization model, admin included, in one file.
2. `app/Queries/Polls/PollResultsQuery.php` — the guard that makes early totals impossible.
3. `app/Actions/Polls/TransitionPoll.php` — the single writer of `status`, with its five guarantees.
4. `app/Scoring/ScoreboardBuilder.php` — tie handling, and the choice not to break real ties.
5. `tests/Feature/ResultSecrecyTest.php` and `tests/Feature/BallotIntegrityTest.php` — the two
   properties the product lives or dies by, asserted from the outside.
6. `tests/Feature/ArchitectureTest.php` — the layer boundaries, enforced rather than described.
7. `app/Policies/UserPolicy.php` — account administration, and the guards that stop an admin locking
   themselves out.
