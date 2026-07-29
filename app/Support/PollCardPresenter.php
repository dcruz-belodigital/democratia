<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\PollStatus;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Presentation decisions for poll cards and headers: which badge colour, which
 * deadline sentence, and which single action matters most to this viewer.
 *
 * It decides nothing about authorization — every link it produces still passes
 * through a policy when it is followed.
 */
final class PollCardPresenter
{
    public function __construct(private readonly PollPhaseResolver $resolver) {}

    public function statusVariant(PollStatus $status): string
    {
        return match ($status) {
            PollStatus::Draft => 'neutral',
            PollStatus::CollectingOptions => 'accent',
            PollStatus::Voting => 'warning',
            PollStatus::Closed => 'neutral',
            PollStatus::ResultsPublished => 'success',
            PollStatus::Cancelled => 'danger',
        };
    }

    public function nextDeadline(Poll $poll): ?CarbonImmutable
    {
        return $this->resolver->nextDeadline($poll->status, $poll->schedule(), CarbonImmutable::now());
    }

    /**
     * A one-line description of where the poll is in its schedule, with dates
     * rendered in the poll's own time zone.
     */
    public function scheduleLabel(Poll $poll): ?string
    {
        $now = CarbonImmutable::now();

        return match ($poll->status) {
            PollStatus::CollectingOptions => $now->lessThan($poll->options_close_at)
                ? __('polls.schedule.collecting_until', ['date' => $this->formatted($poll, $poll->options_close_at)])
                : __('polls.schedule.collection_closed_voting_opens', ['date' => $this->formatted($poll, $poll->voting_open_at)]),
            PollStatus::Voting => __('polls.schedule.voting_until', ['date' => $this->formatted($poll, $poll->voting_close_at)]),
            PollStatus::Closed => __('polls.schedule.voting_closed_at', ['date' => $this->formatted($poll, $poll->voting_close_at)]),
            PollStatus::ResultsPublished => $poll->results_published_at !== null
                ? __('polls.schedule.results_published_at', ['date' => $this->formatted($poll, $poll->results_published_at)])
                : null,
            PollStatus::Cancelled => $poll->cancelled_at !== null
                ? __('polls.schedule.cancelled_at', ['date' => $this->formatted($poll, $poll->cancelled_at)])
                : null,
            PollStatus::Draft => null,
        };
    }

    /**
     * The single action a card offers. Owners are pointed at management; anybody
     * else is pointed at whatever the poll needs from them right now.
     *
     * @return array{label: string, url: string}|null
     */
    public function primaryAction(Poll $poll, ?User $user): ?array
    {
        if ($poll->isOwnedBy($user)) {
            return [
                'label' => $poll->status === PollStatus::Draft
                    ? __('polls.card.action_publish')
                    : __('polls.card.action_manage'),
                'url' => route('polls.show', $poll),
            ];
        }

        return match ($poll->status) {
            PollStatus::ResultsPublished => [
                'label' => __('polls.card.action_view_results'),
                'url' => route('poll.results', $poll),
            ],
            PollStatus::Voting => $this->hasVoted($poll)
                ? ($poll->allow_ballot_edits ? [
                    'label' => __('polls.card.action_edit_ballot'),
                    'url' => route('poll.ballot.create', $poll),
                ] : [
                    'label' => __('polls.card.action_open'),
                    'url' => route('poll.show', $poll),
                ])
                : [
                    'label' => __('polls.card.action_vote'),
                    'url' => route('poll.ballot.create', $poll),
                ],
            PollStatus::CollectingOptions => [
                'label' => $poll->acceptsParticipantOptionsAt()
                    ? __('polls.card.action_add_options')
                    : __('polls.card.action_open'),
                'url' => route('poll.show', $poll),
            ],
            default => [
                'label' => __('polls.card.action_open'),
                'url' => route('poll.show', $poll),
            ],
        };
    }

    public function roleLabel(Poll $poll, ?User $user): ?string
    {
        if ($poll->isOwnedBy($user)) {
            return __('polls.card.owner');
        }

        if ($this->hasVoted($poll)) {
            return __('polls.card.voted');
        }

        return $poll->isPrivate() ? __('polls.card.participant') : null;
    }

    public function formatted(Poll $poll, CarbonImmutable $moment): string
    {
        return $moment->setTimezone($poll->timezone)->isoFormat('LLL');
    }

    /**
     * Renders an instant for a `datetime-local` input in the poll's time zone.
     */
    public function forDateTimeInput(string $timezone, CarbonImmutable $moment): string
    {
        return $moment->setTimezone($timezone)->format('Y-m-d\TH:i');
    }

    private function hasVoted(Poll $poll): bool
    {
        return (bool) ($poll->viewer_has_voted ?? false);
    }
}
