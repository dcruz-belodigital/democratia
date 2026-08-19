<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\PollStatus;
use Carbon\CarbonImmutable;

/**
 * What saving a set of poll settings would actually do to a poll that is already
 * running.
 *
 * A poll's phase is derived from its schedule, so editing the schedule is not a
 * clerical change: moving a deadline can open option collection that had closed,
 * reopen voting that had finished, or take a poll back to a phase whose ballots no
 * longer make sense. This object is the answer to "what happens if I press save",
 * computed before anything is written, and it is used twice — once to ask the
 * owner to confirm, and once to tell the participants what changed.
 *
 * It holds facts, not decisions. Whether the consequences are severe enough to
 * interrupt the owner is `requiresConfirmation()`; what is actually carried out is
 * UpdatePoll's business.
 */
final readonly class PollUpdateImpact
{
    /**
     * @param  array<int, string>  $changedAttributes  poll columns this save would write
     * @param  array<string, array{before: CarbonImmutable, after: CarbonImmutable}>  $movedDeadlines  keyed by column
     */
    public function __construct(
        public PollStatus $from,
        public PollStatus $to,
        public array $changedAttributes,
        public array $movedDeadlines,
        public int $ballotCount,
        public string $timezone,
    ) {}

    public function changesPhase(): bool
    {
        return $this->from !== $this->to;
    }

    public function scheduleChanged(): bool
    {
        return $this->movedDeadlines !== [];
    }

    public function changesAnything(): bool
    {
        return $this->changedAttributes !== [] || $this->changesPhase();
    }

    /**
     * Whether the votes already cast would be thrown away.
     *
     * Returning to option collection is the one move that cannot keep them: the
     * option list becomes editable again, and a ballot is an ordering of a list
     * that is about to change. Every other move — voting closing early, voting
     * resuming, results being withheld — leaves the ballots intact.
     */
    public function discardsBallots(): bool
    {
        return $this->to === PollStatus::CollectingOptions
            && $this->from !== PollStatus::CollectingOptions
            && $this->ballotCount > 0;
    }

    public function withdrawsResults(): bool
    {
        return $this->from === PollStatus::ResultsPublished && $this->to !== PollStatus::ResultsPublished;
    }

    /**
     * Whether points already credited for this poll would be taken back. Ballot
     * and completion points are only ever paid once voting has closed, so there is
     * nothing to reverse unless the poll had reached that far.
     */
    public function reversesPoints(): bool
    {
        return $this->discardsBallots()
            && $this->from->sequence() >= PollStatus::Closed->sequence();
    }

    /**
     * Whether the owner should be shown the consequences and asked again.
     *
     * A draft concerns nobody but its owner, so it saves straight through. Once a
     * poll is live, any change to its schedule is worth confirming even when the
     * phase stays put: the dates participants were given are part of what they
     * agreed to take part in.
     */
    public function requiresConfirmation(): bool
    {
        return $this->from !== PollStatus::Draft
            && ($this->scheduleChanged() || $this->changesPhase() || $this->discardsBallots());
    }

    /**
     * The consequences, in the order they will happen, as plain sentences.
     *
     * @return array<int, string>
     */
    public function sentences(): array
    {
        return array_values(array_filter([
            $this->phaseSentence(),
            ...$this->deadlineSentences(),
            ...$this->consequenceSentences(),
            __('polls.impact.participants_notified'),
        ]));
    }

    private function phaseSentence(): string
    {
        return $this->changesPhase()
            ? __('polls.impact.phase_change', [
                'from' => $this->from->label(),
                'to' => $this->to->label(),
            ])
            : __('polls.impact.phase_unchanged', ['status' => $this->to->label()]);
    }

    /**
     * @return array<int, string>
     */
    private function deadlineSentences(): array
    {
        $sentences = [];

        foreach ($this->movedDeadlines as $field => $move) {
            $sentences[] = __('polls.impact.deadline_moved', [
                'field' => __('polls.fields.'.$field),
                'before' => $this->formatted($move['before']),
                'after' => $this->formatted($move['after']),
            ]);
        }

        return $sentences;
    }

    /**
     * @return array<int, string>
     */
    private function consequenceSentences(): array
    {
        $closed = PollStatus::Closed->sequence();
        $voting = PollStatus::Voting->sequence();

        return array_values(array_filter([
            $this->to === PollStatus::CollectingOptions && $this->from !== PollStatus::CollectingOptions
                ? __('polls.impact.options_reopened')
                : null,

            $this->discardsBallots()
                ? trans_choice('polls.impact.ballots_discarded', $this->ballotCount, ['count' => $this->ballotCount])
                : null,

            $this->reversesPoints() ? __('polls.impact.points_reversed') : null,

            $this->withdrawsResults() ? __('polls.impact.results_withdrawn') : null,

            $this->to === PollStatus::Voting && $this->from->sequence() < $voting
                ? __('polls.impact.voting_opens')
                : null,

            $this->to === PollStatus::Voting && $this->from->sequence() > $voting
                ? __('polls.impact.voting_resumes')
                : null,

            $this->to->sequence() >= $closed && $this->from === PollStatus::Voting
                ? __('polls.impact.voting_closes')
                : null,

            $this->to->sequence() >= $closed && $this->from === PollStatus::CollectingOptions
                ? __('polls.impact.poll_closes')
                : null,

            $this->to === PollStatus::ResultsPublished && $this->from !== PollStatus::ResultsPublished
                ? __('polls.impact.results_published')
                : null,
        ]));
    }

    private function formatted(CarbonImmutable $moment): string
    {
        return $moment->setTimezone($this->timezone)->isoFormat('LLL');
    }
}
