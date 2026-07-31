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
        $reversed = 0;
        $metadata = ['reason' => $reason, 'poll_id' => (int) $poll->getKey()];

        // Awards whose subject is the poll itself.
        foreach ([PointRule::PollPublished, PointRule::PollCompleted] as $rule) {
            $reversed += $this->reverse->forSubject($rule, $poll, $metadata);
        }

        // Awards whose subject is one of the poll's options or ballots. Found
        // through the metadata this poll's awards always carry, so a single query
        // per rule covers every subject type without walking the relations.
        $reversed += $this->reverseByPollMetadata($poll, $metadata);

        return $reversed;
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
