<?php

declare(strict_types=1);

namespace App\Support;

use App\Data\NotificationView;
use App\Enums\NotificationCategory;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Turns a stored notification row into something renderable.
 *
 * Notifications store a translation key plus parameters, so this is where they
 * become sentences — in the reader's *current* language, not the one they had when
 * the notification was sent.
 *
 * Two robustness rules earn their place here:
 *
 *  - **Legacy rows.** Notifications written before the key/params payload stored
 *    rendered `title` and `body`. Those are used verbatim when no key is present,
 *    so upgrading did not blank anybody's history.
 *
 *  - **Deleted subjects.** A notification outlives the poll it is about. A row whose
 *    `url` cannot be rebuilt renders as plain text with no action, rather than
 *    throwing a routing exception and taking the whole page down.
 */
final class NotificationPresenter
{
    public function present(DatabaseNotification $notification): NotificationView
    {
        /** @var array<string, mixed> $payload */
        $payload = $notification->data ?? [];

        $category = NotificationCategory::tryFrom((string) ($payload['category'] ?? ''))
            ?? NotificationCategory::System;

        $key = is_string($payload['key'] ?? null) ? $payload['key'] : null;
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];

        return new NotificationView(
            id: (string) $notification->id,
            category: $category,
            title: $this->line($key, 'title', $params, $payload['title'] ?? null)
                // A row with neither a key nor a stored title should still read as
                // something rather than as a blank line — an empty card looks broken
                // and gives the reader nothing to act on or dismiss knowingly.
                ?: __('notifications.unavailable'),
            body: $this->line($key, 'body', $params, $payload['body'] ?? null),
            url: $this->url($payload),
            actionLabel: $key !== null
                ? __($key.'.action')
                : (is_string($payload['action'] ?? null) ? $payload['action'] : null),
            isUnread: $notification->read_at === null,
            createdAt: CarbonImmutable::instance($notification->created_at),
        );
    }

    /**
     * Translates `{key}.{suffix}` with its parameters, falling back to the text a
     * legacy row stored, and finally to an empty string so a template never has to
     * guard against null.
     *
     * @param  array<string, mixed>  $params
     */
    private function line(?string $key, string $suffix, array $params, mixed $stored): string
    {
        if ($key !== null) {
            return __($key.'.'.$suffix, $params);
        }

        return is_string($stored) ? $stored : '';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function url(array $payload): ?string
    {
        $url = $payload['url'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }
}
