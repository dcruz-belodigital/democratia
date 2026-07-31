---
title: Automation and the scheduler
section: Automation
summary: The one cron entry that runs the platform, and why running it twice is harmless.
---

Democratia needs a single cron entry. Everything time-based flows through it.

## Setting it up

```cron
* * * * * cd /path/to/democratia && php artisan schedule:run >> /dev/null 2>&1
```

Locally, this does the same thing in the foreground:

```bash
php artisan schedule:work
```

You can also apply anything due right now, by hand:

```bash
php artisan polls:advance
```

## What the command does

`polls:advance` runs every minute and does two jobs.

**It applies due transitions.** It finds polls whose stored phase is behind their schedule — and only
those, using an indexed query rather than scanning every poll — then moves each one through the same
transition path a manual action would take. Same validation, same audit entries, same notifications.

**It sends deadline reminders.** For polls closing within the next 24 hours, it reminds people who have
not yet voted. People who have already voted are not pestered.

## Why running it twice is harmless

The command is designed on the assumption that it will overlap with itself, run twice, or run late.

- **Transitions are idempotent.** A poll already in the target phase is skipped.
- **Notifications are claimed atomically.** Before sending "voting has opened", the command performs a
  conditional update that succeeds for exactly one caller. Two overlapping runs cannot both notify.
- **Polls are processed in chunks**, so memory does not grow with the number of polls.
- **A failing poll is logged and skipped**, not allowed to abort the batch. The log entry carries the
  poll id and the exception, and never a participant token or a vote total.

On top of that, the schedule declares `withoutOverlapping` and `onOneServer`, so a slow run does not
spawn a second one and a multi-server deployment does not do the same work twice.

## Notifications sent

| Notification | When | Who receives it |
| --- | --- | --- |
| **Invited to a poll** | immediately, on invitation | the people invited |
| **Voting has opened** | when voting starts | private: invitees; public: everyone taking part |
| **Voting closes soon** | within 24 hours of closing | only those who have not voted |
| **Results published** | on publication | everyone who can see the poll |

Each arrives twice: as a record in the in-app inbox, and as an email. Both are rendered in the
recipient's own language, not the language of whoever triggered them.

**Participants from before accounts were required receive nothing**, because Democratia holds no way to
reach them — a cookie is not an address. They are skipped silently rather than failing the batch.

## The queue

Notification emails are queued, so no web request and no scheduler tick waits on a mail server. Run a
worker:

```bash
php artisan queue:work --tries=3
```

Under a process supervisor in production. Without a worker everything still functions; those emails
simply wait.

## Do you actually need the scheduler?

Phases would still change without it, because the application reconciles a poll whenever somebody opens
it. What you would lose is notifications: nobody would be told voting had opened until someone happened
to visit the poll.

So: the scheduler is not required for correctness, but it is required for the platform to feel like it
is paying attention. Set up the cron entry.

## Checking it is working

```bash
php artisan schedule:list
```

You should see `polls:advance` due within the next minute. If a poll seems stuck, run
`php artisan polls:advance` and read the output — it reports how many polls it advanced and how many
reminders it sent.
