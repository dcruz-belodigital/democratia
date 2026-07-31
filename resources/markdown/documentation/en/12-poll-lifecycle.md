---
title: The poll lifecycle
section: Automation
summary: The six phases, every way a poll moves between them, and what happens when the clock slips.
---

A poll is always in exactly one of six phases.

| Phase | What it means |
| --- | --- |
| **Draft** | Only the owner can see it. Nothing has been announced. |
| **Collecting options** | Published. Options are being gathered. Voting has not started. |
| **Voting** | Ballots are being cast. Options are frozen. Results are hidden. |
| **Closed** | Voting is over. The result exists but nobody can see it. |
| **Results published** | The result is final and visible to everyone who can see the poll. |
| **Cancelled** | Closed permanently. Ballots already cast are kept. |

```
Draft ──publish──▶ Collecting options ──▶ Voting ──▶ Closed ──▶ Results published
  │                        │                 │          │              │
  └────────────────────────┴─────────────────┴──────────┘              │
                          cancel                                       │
                                              Closed ◀──withdraw───────┘
```

## Automatic transitions

Given a schedule, the poll moves on its own:

- **Collecting options → voting** when the voting window opens, *provided the poll has at least two
  options*.
- **Voting → closed** when the voting window closes.
- **Closed → results published** if the poll publishes automatically.

A draft never moves on its own — it waits for an explicit publication. Neither does a cancelled poll.

## Manual transitions

The owner can always act by hand, from the poll's management page. Every action is confirmed first, and
only the ones that make sense in the current phase are offered.

| Action | Effect |
| --- | --- |
| **Publish poll** | Draft → collecting options |
| **Start collecting options now** | Brings the collection opening forward to now |
| **Close option collection now** | Brings the collection closing forward to now |
| **Start voting now** | Collecting options → voting; needs at least two options |
| **Close voting now** | Voting → closed |
| **Publish results** | Closed → results published |
| **Withdraw results** | Results published → closed, and disables automatic publication |
| **Cancel poll** | Closes the poll permanently, keeping every ballot |

## Guarantees on every transition

1. **Authorized.** Only the owner, and only with a confirmed email address.
2. **Valid.** Checked against a table of allowed moves. You cannot publish results for a draft.
3. **Transactional.** Status, timestamps and the audit entry are written together or not at all.
4. **Idempotent.** Repeating a transition that already happened changes nothing and logs nothing, so a
   double-submitted form is harmless.
5. **Serialised.** The poll row is locked, so an owner clicking "close voting" at the same moment the
   scheduler does cannot produce two closures.
6. **Audited.** Every transition is recorded with who did it and what the poll became.
7. **Announced.** The matching notification is sent after the change is committed, never before.

## Schedule dates only ever move earlier

"Start voting now" sets the voting opening to now — but only if it was in the future. A date that has
already passed is left alone.

This one rule is what makes the manual and automatic paths interchangeable. Applying a transition that
was due yesterday does not rewrite yesterday's timestamp to now, so the record stays truthful.

## When the clock slips

Suppose the scheduler is down for an hour and a poll's voting window opened during that hour.

The application does not wait. **Whenever a poll is accessed, its phase is reconciled first**, using
exactly the same logic the scheduler uses. So the first person to open that poll sees it in the voting
phase, correctly, and the transition is recorded and announced at that moment.

A consequence worth knowing: if the scheduler is down long enough that a poll's **entire** voting window
elapses, the poll goes straight to closed without passing through voting. The audit log records that
voting closed; it does not record that voting started, and no "voting is open" email goes out.

That is deliberate. Announcing that voting is open for a window that shut yesterday would be a lie, and
an audit entry for a phase in which nobody could act is worse than no entry.

## Cancelling versus deleting

**Only a draft can be deleted.** A draft has never been visible to anyone, so it cannot have ballots, and
deleting it is safe.

**Everything else is cancelled.** Cancelling closes the poll permanently, keeps every ballot and leaves
the record legible. The owner gets what they wanted — the poll is over — without destroying evidence.

Cancelled is terminal. A cancelled poll cannot be reopened.

One consequence worth knowing if you intend to cancel a poll after voting has closed: a poll that
publishes its results **automatically** will already have moved on to *results published* by the time you
look, and the only move available from there is back to *closed*. Withdraw the results first, then cancel.
A poll set to publish manually stays closed and can be cancelled directly.

Cancelling also reverses any points the poll awarded — see [Points](/docs/points).
