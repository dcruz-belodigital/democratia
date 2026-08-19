<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Whether a poll collection is showing what is current or what has been put away.
 *
 * Not nullable, unlike every other poll filter, and that is the whole point. The
 * others mean "no constraint" when unset; this one has a real default — hide the
 * archived — because a list that quietly included them would be showing polls
 * their owner deliberately put away. It is modelled on RankingPeriod, which is the
 * existing filter with a genuine default, so the collection toolbar draws it with
 * no special case beyond `'any' => false`.
 *
 * There is deliberately no "everything" case. A mixed list reads as one thing and
 * behaves as two, and the archived rows in it would be the only cards on the
 * platform whose primary action is a page that refuses every control.
 */
enum PollArchiveFilter: string
{
    case Current = 'current';
    case Archived = 'archived';

    public function label(): string
    {
        return __('enums.poll_archive_filter.'.$this->value);
    }

    public static function default(): self
    {
        return self::Current;
    }

    public static function fromRequest(mixed $value): self
    {
        return is_string($value) ? self::tryFrom($value) ?? self::default() : self::default();
    }

    public function isArchived(): bool
    {
        return $this === self::Archived;
    }
}
