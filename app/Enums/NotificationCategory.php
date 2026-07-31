<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a notification is about, for filtering and for choosing an icon.
 *
 * Stored in the notification payload, so these values are part of the database
 * contract: renaming a case rewrites the history of every row that used it. A
 * category being retired means stopping its use, not deleting the case.
 */
enum NotificationCategory: string
{
    case Poll = 'poll';
    case Achievement = 'achievement';
    case Points = 'points';
    case System = 'system';

    public function label(): string
    {
        return __('notifications.categories.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Poll => 'vote',
            self::Achievement => 'trophy',
            self::Points => 'gift',
            self::System => 'alert',
        };
    }

    /**
     * The flash-overlay styling this category gets when it is shown on screen.
     */
    public function variant(): string
    {
        return match ($this) {
            self::Achievement => 'achievement',
            self::Points => 'points',
            self::Poll => 'info',
            self::System => 'info',
        };
    }

    public static function tryFromRequest(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
