<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the reader personally stands with a poll, as opposed to where the poll
 * stands in its own lifecycle.
 *
 * `NeedsVote` is the one that earns its place on the dashboard: it is the only
 * state that represents an outstanding request of the reader, which is why it is
 * also what the "needs you" filter selects.
 */
enum PollParticipationState: string
{
    case NeedsVote = 'needs_vote';
    case Voted = 'voted';
    case NotStarted = 'not_started';
    case Completed = 'completed';

    public function label(): string
    {
        return __('polls.participation.'.$this->value);
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::NeedsVote => 'warning',
            self::Voted => 'success',
            self::Completed => 'neutral',
            self::NotStarted => 'neutral',
        };
    }

    public static function tryFromRequest(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }
}
