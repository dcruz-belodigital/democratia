<?php

declare(strict_types=1);

namespace App\Support;

use App\Data\PollConfiguration;
use App\Data\PollSchedule;
use App\Data\PollUpdateImpact;
use App\Models\Poll;
use Carbon\CarbonImmutable;

/**
 * Works out what a proposed set of settings would do to a poll, without writing
 * anything.
 *
 * The controller asks this before saving so the owner can be shown the
 * consequences, and UpdatePoll asks it again while saving so what is announced to
 * participants describes what actually happened. Both readings are cheap and pure,
 * which is why they are not shared through the session: the second one is computed
 * against the state at the moment of the write, not the state the form was
 * rendered against.
 */
final class PollUpdateAnalyser
{
    /**
     * The four scheduled moments, and the configuration accessor each one reads.
     */
    private const DEADLINES = [
        'options_open_at' => 'optionsOpenAt',
        'options_close_at' => 'optionsCloseAt',
        'voting_open_at' => 'votingOpenAt',
        'voting_close_at' => 'votingCloseAt',
    ];

    public function __construct(private readonly PollPhaseResolver $resolver) {}

    public function analyse(Poll $poll, PollConfiguration $configuration, ?CarbonImmutable $at = null): PollUpdateImpact
    {
        $at ??= CarbonImmutable::now();

        return new PollUpdateImpact(
            from: $poll->status,
            to: $this->resolver->resolveForSchedule(
                $poll->status,
                $configuration->schedule,
                $poll->hasEnoughOptionsToVote(),
                $configuration->publishResultsAutomatically,
                $at,
            ),
            changedAttributes: $this->changedAttributes($poll, $configuration),
            movedDeadlines: $this->movedDeadlines($poll, $configuration->schedule),
            ballotCount: $poll->ballots()->count(),
            timezone: $configuration->timezone,
        );
    }

    /**
     * The columns the save would write, found by filling a copy rather than the
     * poll itself so nothing downstream sees attributes that may never be saved.
     *
     * @return array<int, string>
     */
    private function changedAttributes(Poll $poll, PollConfiguration $configuration): array
    {
        $probe = clone $poll;
        $probe->fill($configuration->toAttributes());

        return array_keys($probe->getDirty());
    }

    /**
     * Which of the four scheduled moments moved, and where from.
     *
     * Compared to the minute, because that is the resolution the form collects: a
     * poll whose stored deadline carries seconds must not report a change the owner
     * did not make.
     *
     * @return array<string, array{before: CarbonImmutable, after: CarbonImmutable}>
     */
    private function movedDeadlines(Poll $poll, PollSchedule $schedule): array
    {
        $moved = [];

        foreach (self::DEADLINES as $column => $accessor) {
            $before = CarbonImmutable::instance($poll->{$column});
            $after = $schedule->{$accessor};

            if (! $before->startOfMinute()->equalTo($after->startOfMinute())) {
                $moved[$column] = ['before' => $before, 'after' => $after];
            }
        }

        return $moved;
    }
}
