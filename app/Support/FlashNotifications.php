<?php

declare(strict_types=1);

namespace App\Support;

use App\Data\NotificationView;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Delivers a notification the reader has *just caused*, as opposed to one that
 * happened while they were away.
 *
 * The distinction is the whole point of this class, and it is a product decision
 * rather than a technical one. If you unlock an achievement by casting a vote, you
 * find out about it immediately — so the bell demanding you come and read it again
 * would be nagging you about something you already know. Such a notification is
 * therefore filed as **already read**, and shown once as an overlay.
 *
 * Anything you were not present for — an invitation, voting opening on schedule,
 * results published by somebody else — stays **unread** on the bell until you
 * actually read it, and never appears as an overlay on some later unrelated page.
 * Democratia has no live delivery, and pretending otherwise by flashing a backlog
 * at somebody who just opened their dashboard would be worse than not trying.
 *
 * Both paths store the same database row. The only differences are `read_at` and
 * whether a payload is put in the session for this response to draw.
 */
final class FlashNotifications
{
    /**
     * The session key holding notifications for the current response to display.
     */
    public const SESSION_KEY = 'flash_notifications';

    public function __construct(private readonly NotificationPresenter $presenter) {}

    /**
     * Sends a notification the reader caused: stored, marked read, and queued for
     * the overlay.
     *
     * Returns the row so a caller — an achievement unlock, say — can record which
     * transaction or record it belongs to.
     */
    public function send(User $user, Notification $notification): ?DatabaseNotification
    {
        /*
         * The identifier is assigned *before* sending so the row can be found by key
         * afterwards.
         *
         * Reading it back as "the latest notification" is wrong, and wrong in a way that
         * only shows up in the case that matters: claiming a daily reward writes the
         * unlock of `first_claim` and the claim itself within the same second, so
         * ordering by `created_at` cannot tell them apart. The second `send()` would then
         * mark the first notification read a second time and leave its own unread — the
         * reader sees an overlay for something the bell still says they have not seen.
         *
         * Laravel only assigns an id when the notification does not already carry one
         * (NotificationSender::sendToNotifiable), so setting it here is honoured rather
         * than overwritten.
         */
        $notification->id ??= (string) Str::uuid();

        $user->notify($notification);

        /** @var DatabaseNotification|null $stored */
        $stored = $user->notifications()->whereKey($notification->id)->first();

        if ($stored === null) {
            // The notification does not use the database channel, so there is no row to
            // mark read and nothing to draw.
            return null;
        }

        // Read immediately: the overlay below *is* the reader seeing it.
        $stored->markAsRead();

        $this->push($this->presenter->present($stored->refresh()));

        return $stored;
    }

    /**
     * Adds an already-presented notification to this response's overlay queue.
     *
     * Kept separate from `send()` so a caller that has already stored a row — a
     * queued listener that ran inside the same request, for instance — can still
     * surface it without writing a second one.
     */
    public function push(NotificationView $view): void
    {
        $queued = Session::get(self::SESSION_KEY, []);

        $queued[] = [
            'category' => $view->category->value,
            'variant' => $view->variant(),
            'icon' => $view->icon(),
            'title' => $view->title,
            'body' => $view->body,
            'url' => $view->url,
            'action' => $view->actionLabel,
        ];

        // `flash` rather than `put`: the overlay is for this response only, so a
        // reload must not replay it.
        Session::flash(self::SESSION_KEY, $queued);
    }

    /**
     * What the overlay should draw, as plain arrays of already-translated text.
     *
     * @return array<int, array<string, string|null>>
     */
    public function queued(): array
    {
        $queued = Session::get(self::SESSION_KEY, []);

        return is_array($queued) ? $queued : [];
    }
}
