<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\NotificationCategory;
use Carbon\CarbonImmutable;

/**
 * One notification, reduced to exactly what a template needs to draw it.
 *
 * This object is where the localisation strategy lands. Notifications store a
 * **translation key and its parameters**, not rendered text, so a person who
 * switches language sees their whole history in the new one. Rendering therefore
 * happens here, at read time, rather than at send time.
 *
 * The cost of that choice is that editing a translation retroactively changes what
 * an old notification says. That is the right trade for an interface string — a
 * notification is a pointer to something that happened, not a legal record of the
 * words used. Rows written before this change stored `title` and `body` directly,
 * and NotificationPresenter still falls back to them, so no history was lost.
 *
 * `url` may be null: the thing a notification points at can be deleted, and a
 * notification about a vanished poll must still render rather than throw.
 */
final readonly class NotificationView
{
    public function __construct(
        public string $id,
        public NotificationCategory $category,
        public string $title,
        public string $body,
        public ?string $url,
        public ?string $actionLabel,
        public bool $isUnread,
        public CarbonImmutable $createdAt,
    ) {}

    public function icon(): string
    {
        return $this->category->icon();
    }

    public function variant(): string
    {
        return $this->category->variant();
    }
}
