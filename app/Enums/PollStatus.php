<?php

declare(strict_types=1);

namespace App\Enums;

enum PollStatus: string
{
    case Draft = 'draft';
    case CollectingOptions = 'collecting_options';
    case Voting = 'voting';
    case Closed = 'closed';
    case ResultsPublished = 'results_published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.poll_status.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('enums.poll_status.'.$this->value.'.description');
    }

    /**
     * Statuses this status may legally move to.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::CollectingOptions, self::Cancelled],
            self::CollectingOptions => [self::Voting, self::Closed, self::Cancelled],
            self::Voting => [self::Closed, self::Cancelled],
            self::Closed => [self::ResultsPublished, self::Cancelled],
            self::ResultsPublished => [self::Closed],
            self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Where this status sits in the normal run of a poll, from draft to published
     * result.
     *
     * Used to tell a forward move from a rewind when an owner edits the schedule of
     * a poll that has already started: the clock alone says which phase the new
     * schedule describes, and this says whether reaching it means advancing or
     * going back. Cancelled is deliberately last and off the line — a cancelled
     * poll is never compared to anything, it simply stops.
     */
    public function sequence(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::CollectingOptions => 1,
            self::Voting => 2,
            self::Closed => 3,
            self::ResultsPublished => 4,
            self::Cancelled => 5,
        };
    }

    /**
     * Whether the poll is still moving through its schedule. Cancelled and
     * published polls never advance on their own again.
     */
    public function isTerminal(): bool
    {
        return $this === self::Cancelled;
    }

    /**
     * Whether a poll in this status may be put away.
     *
     * Only polls that have finished asking something of somebody. Archiving one that
     * is collecting options or open for voting would pull it out from under the
     * people taking part, mid-vote, with no notice — so the owner cancels it first,
     * which they can already do and which announces itself.
     */
    public function isArchivable(): bool
    {
        return match ($this) {
            self::Draft, self::Closed, self::ResultsPublished, self::Cancelled => true,
            self::CollectingOptions, self::Voting => false,
        };
    }

    public function acceptsOptions(): bool
    {
        return $this === self::CollectingOptions;
    }

    public function acceptsBallots(): bool
    {
        return $this === self::Voting;
    }

    public function hasPublishedResults(): bool
    {
        return $this === self::ResultsPublished;
    }

    /**
     * Statuses whose polls are visible to their participants. Drafts stay with
     * the owner until published.
     *
     * @return array<int, string>
     */
    public static function participantVisibleValues(): array
    {
        return [
            self::CollectingOptions->value,
            self::Voting->value,
            self::Closed->value,
            self::ResultsPublished->value,
            self::Cancelled->value,
        ];
    }
}
