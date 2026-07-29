---
title: Collecting options
section: Running a poll
summary: How options are gathered, validated, reordered, and why they freeze when voting starts.
---

An option is one thing people can vote for. Every option has a **subject** (a short name), a
**description** (why it deserves a vote) and a **submitter name**.

## Who may add options

The poll's option mode decides this.

**Only the owner adds options.** You write the list. You can do it while the poll is still a draft, so
a poll can go straight from draft to voting with a complete list.

**Participants may add options.** Anyone who can reach the poll may propose options, but only while
collection is open. A registered participant is joined automatically on their first submission; a
public guest is asked for a display name first, because the submission has to be attributable and they
have to be able to come back to it.

The owner can always add options in either mode.

## Managing options as the owner

The management screen lists every option with an inline edit form and a remove button, plus a **display
order** panel where you assign each option a position with a dropdown.

Display order affects only what participants see before they vote. It has no effect on scoring — the
Borda count uses the ranks each participant chose, not the order you listed things in.

## Validation

Every submission must have all three fields, and each one is checked beyond merely being present:

- **Whitespace is collapsed.** `"  Serra   da    Estrela  "` is stored as `"Serra da Estrela"`.
- **Punctuation-only input is rejected.** `"   "`, `"---"` and `"...!?"` are not option names. The
  field must contain at least one letter or digit.
- **Near-duplicates are refused.** Case, accents and spacing are folded before comparing, so
  `"serra DA estrela"` will not sit beside `"Serra da Estrela"`. The comparison is per poll, so the
  same subject in a different poll is fine.
- **Length limits** apply: 160 characters for a subject, 2000 for a description, 120 for a name.

Everything is escaped on the way out. A description containing `<script>` is displayed as text — it is
never rendered as markup.

## Editing and withdrawing

**The owner** can edit or remove any option while the poll is a draft or collecting options.

**A participant** can edit or withdraw their own option only if all three of these hold:

1. the poll allows participant option edits,
2. collection is still open, and
3. it is the option they submitted.

Anyone else attempting it gets an authorization error, whichever route they try.

## Options freeze when voting starts

Once voting opens, options become permanent. No edits, no removals, no additions — for anyone,
including the owner.

This is not a policy that could be forgotten. The database is the guarantee: the tables holding ranked
preferences and approval selections refer to options with a `RESTRICT` foreign key, so the database
itself refuses to delete an option any ballot points at.

The reason is simple. A ballot says "this participant ranked *that* option second". Change or delete the
option and the ballot becomes a claim about something that no longer exists, and the published result
would be unverifiable.

## Two options minimum

Voting cannot open until the poll has at least two options. A choice between one thing is not a choice.

If the voting window arrives and the poll has fewer than two, it **stays** in collecting options and the
management page tells you why. If the whole voting window then elapses without enough options, the poll
closes with no ballots — a poll that never happened, recorded honestly rather than silently discarded.

## Deadlines and countdowns

Both the poll page and the dashboard card show the next deadline as an absolute date in the poll's time
zone, with a live countdown beside it. The absolute date is always rendered server-side, so it is there
whether or not JavaScript runs.
