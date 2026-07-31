<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a person is connected to a poll. Used to filter a personal collection, and
 * to label a row so the reader can tell at a glance why the poll concerns them.
 *
 * These are not exclusive in the data — an owner may also have voted — so a poll
 * is labelled with the strongest relationship it matches, owner first.
 */
enum PollRole: string
{
    case Owner = 'owner';
    case Invited = 'invited';
    case Participant = 'participant';

    public function label(): string
    {
        return __('polls.roles.'.$this->value);
    }

    public static function tryFromRequest(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
