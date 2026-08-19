<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\Poll;

/**
 * Takes back everything a poll paid out, for when a poll is cancelled or removed
 * for abuse after it had already credited somebody.
 *
 * Most rules need nothing here by design: ballot, option and winning-option points
 * are only ever awarded once the thing they reward is final, so a poll cancelled
 * mid-flight has nothing to reverse. What this exists for is the case that can
 * happen — a poll that was published, credited its owner, and was then cancelled or
 * found to be abusive.
 *
 * Every reversal is a new negative row referencing the award it cancels. Nothing is
 * deleted, so a balance that goes down can always be explained.
 */
class ReversePollPoints
{
    public function __construct(private readonly ReversePointTransaction $reverse) {}

    /**
     * @param  string  $reason  recorded on the reversal for audit; never shown publicly
     * @return int how many awards were reversed
     */
    public function handle(Poll $poll, string $reason): int
    {
        $metadata = $this->metadata($poll, $reason);

        // Publishing the poll is the one award that is about the poll existing at
        // all rather than about it finishing, so it is only reversed here — where
        // the poll is being taken out of circulation entirely.
        return $this->reverse->forSubject(PointRule::PollPublished, $poll, $metadata)
            + $this->reverseParticipation($poll, $metadata);
    }

    /**
     * Takes back only what the poll paid out for taking part in it: the owner's
     * completion bonus and every award tied to an option or a ballot.
     *
     * This is what a poll rewound to an earlier phase needs. Its ballots are gone,
     * so the credit they earned has to go with them, but the poll itself is still
     * published and still running — reversing the publication award as well would
     * charge the owner for a poll they never withdrew.
     *
     * @param  string  $reason  recorded on the reversal for audit; never shown publicly
     * @return int how many awards were reversed
     */
    public function reverseParticipationAwards(Poll $poll, string $reason): int
    {
        return $this->reverseParticipation($poll, $this->metadata($poll, $reason));
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function reverseParticipation(Poll $poll, array $metadata): int
    {
        // The completion bonus has the poll itself as its subject; everything else
        // is found through the metadata this poll's awards always carry, so a single
        // query per rule covers every subject type without walking the relations.
        return $this->reverse->forSubject(PointRule::PollCompleted, $poll, $metadata)
            + $this->reverseByPollMetadata($poll, $metadata);
    }

    /**
     * @return array<string, mixed>
     */
    private function metadata(Poll $poll, string $reason): array
    {
        return ['reason' => $reason, 'poll_id' => (int) $poll->getKey()];
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function reverseByPollMetadata(Poll $poll, array $metadata): int
    {
        $reversed = 0;

        PointTransaction::query()
            ->awards()
            ->forRules(
                PointRule::PollOptionAccepted,
                PointRule::BallotCompleted,
                PointRule::EarlyParticipationBonus,
                PointRule::WinningOption,
                PointRule::TiedWinningOption,
            )
            ->whereJsonContains('metadata->poll_id', (int) $poll->getKey())
            ->whereDoesntHave('reversals')
            ->each(function (PointTransaction $award) use ($metadata, &$reversed): void {
                if ($this->reverse->handle($award, $metadata) !== null) {
                    $reversed++;
                }
            });

        return $reversed;
    }
}
