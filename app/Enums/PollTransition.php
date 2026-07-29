<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The owner-initiated lifecycle actions. Each one maps to a target status and a
 * policy ability so routes stay declarative and every action is authorized.
 */
enum PollTransition: string
{
    case Publish = 'publish';
    case StartOptionCollection = 'start-option-collection';
    case CloseOptionCollection = 'close-option-collection';
    case StartVoting = 'start-voting';
    case CloseVoting = 'close-voting';
    case PublishResults = 'publish-results';
    case UnpublishResults = 'unpublish-results';
    case Cancel = 'cancel';

    public function label(): string
    {
        return __('polls.transitions.'.$this->value.'.label');
    }

    public function confirmation(): string
    {
        return __('polls.transitions.'.$this->value.'.confirmation');
    }

    /**
     * The status the poll ends in, or null when the action only moves the
     * schedule forward without changing status.
     */
    public function targetStatus(): ?PollStatus
    {
        return match ($this) {
            self::Publish => PollStatus::CollectingOptions,
            self::StartVoting => PollStatus::Voting,
            self::CloseVoting => PollStatus::Closed,
            self::PublishResults => PollStatus::ResultsPublished,
            self::UnpublishResults => PollStatus::Closed,
            self::Cancel => PollStatus::Cancelled,
            self::StartOptionCollection, self::CloseOptionCollection => null,
        };
    }

    public function activityEvent(): PollActivityEvent
    {
        return match ($this) {
            self::Publish => PollActivityEvent::PollPublished,
            self::StartOptionCollection => PollActivityEvent::OptionCollectionStarted,
            self::CloseOptionCollection => PollActivityEvent::OptionCollectionClosed,
            self::StartVoting => PollActivityEvent::VotingStarted,
            self::CloseVoting => PollActivityEvent::VotingClosed,
            self::PublishResults => PollActivityEvent::ResultsPublished,
            self::UnpublishResults => PollActivityEvent::ResultsUnpublished,
            self::Cancel => PollActivityEvent::PollCancelled,
        };
    }

    public function isDestructive(): bool
    {
        return match ($this) {
            self::Cancel, self::CloseVoting, self::UnpublishResults => true,
            default => false,
        };
    }
}
