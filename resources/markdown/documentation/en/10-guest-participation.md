---
title: Guest participation
section: Access and participants
summary: How public polls recognise a returning visitor, and exactly what that does not prevent.
---

A public poll admits anyone holding its link, with no account. To make that work, Democratia needs some
way to recognise the same visitor twice — otherwise nobody could return to a ballot they had cast.

## How it works

When a guest gives a display name, the server generates a 43-character random token, sends it in a
cookie, and stores **only its SHA-256 hash**.

The cookie is:

- **encrypted**, so its contents are opaque to the browser and to anything reading traffic;
- **HTTP-only**, so no script can read it;
- **`SameSite=Lax`**, so it is not sent from other sites;
- **secure in production**, so it never travels over plain HTTP.

The raw token is never written to the database and never appears in a log. A copy of the database
therefore cannot be used to impersonate a guest.

A guest is asked for a name before they can submit an option or vote. The form says plainly that the
name does not prove who they are.

## What this does prevent

- **Accidental double submission.** Refreshing, double clicking or reopening the link does not create a
  second ballot.
- **Losing your ballot.** A guest can come back to the poll in the same browser, see what they
  submitted, and change it if the poll allows edits.
- **Editing somebody else's option.** Only the browser that submitted an option can edit or withdraw it.

## What this does not prevent

**Deliberate duplicate voting.** This has to be said plainly, because a claim of ballot integrity that
does not hold is worse than no claim at all.

A person who wants to vote twice in a public poll can:

- clear the cookie and vote again,
- open a private window and vote again,
- use a different browser or a different device.

None of that is difficult, and no cookie-based scheme can prevent it.

## What Democratia deliberately does not do

**No browser fingerprinting.** It would be a privacy intrusion, it is unreliable, and it would only
raise the effort required rather than remove the hole.

**No IP addresses as identity.** An IP is shared by whole offices and changes on every train journey.
Using it would block legitimate colleagues while failing to stop anyone determined, and would create a
privacy liability for no gain. IP addresses are not stored against participants at all.

**No pretending.** The interface tells guests their name does not prove identity, and this page tells you
what the mechanism is worth.

## The honest answer

**If a poll's integrity matters, make it private.** A private poll admits only invited registered
accounts, each with a confirmed email address, and the database allows exactly one ballot per account.
That is a real guarantee.

Public polls are the right tool for open suggestions, informal scheduling and anything where the cost of
a determined cheat is low. They are the wrong tool for a vote whose outcome somebody has an incentive to
manipulate.

## What is stored about a guest

Only two things: the display name they chose, and the hash of their token.

No email address. No IP address. No fingerprint. No user agent.

Clearing the cookie does not delete the participant record, because it may own a ballot and ballots are
never silently destroyed. It simply means the browser is no longer recognised, and a return visit starts
a new participation.

## Guests and notifications

Guests receive no notifications, because Democratia holds no way to reach them — no address, only a
cookie. When voting opens or results are published, only registered participants are notified. A guest
finds out by returning to the link.
