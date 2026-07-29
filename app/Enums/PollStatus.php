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
     * Whether the poll is still moving through its schedule. Cancelled and
     * published polls never advance on their own again.
     */
    public function isTerminal(): bool
    {
        return $this === self::Cancelled;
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
