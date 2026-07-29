<?php

declare(strict_types=1);

namespace App\Scoring;

use App\Data\Scoring\RankedBallot;
use App\Data\Scoring\Scoreboard;
use App\Scoring\Contracts\BallotScorer;

/**
 * Borda count.
 *
 * With n options, first place is worth n - 1 points and last place none.
 *
 * Ties are broken deterministically and never randomly:
 *   1. higher total score;
 *   2. more first places, then more second places, and so on down every rank;
 *   3. options still level are reported as a genuine tie.
 *
 * Submission time is deliberately not a tie-breaker: it would hide a real tie
 * behind an accident of timing.
 */
class BordaCountScorer implements BallotScorer
{
    /**
     * @param  array<int, int>  $optionIds
     * @param  array<int, RankedBallot>  $ballots
     */
    public function score(array $optionIds, array $ballots): Scoreboard
    {
        $optionIds = array_values(array_map('intval', $optionIds));
        $optionCount = count($optionIds);

        $scores = array_fill_keys($optionIds, 0);
        $positionCounts = [];

        foreach ($optionIds as $optionId) {
            $positionCounts[$optionId] = array_fill_keys(range(1, max($optionCount, 1)), 0);
        }

        foreach ($ballots as $ballot) {
            foreach ($ballot->ranks as $optionId => $rank) {
                $optionId = (int) $optionId;
                $rank = (int) $rank;

                if (! array_key_exists($optionId, $scores) || $rank < 1 || $rank > $optionCount) {
                    continue;
                }

                $scores[$optionId] += $optionCount - $rank;
                $positionCounts[$optionId][$rank]++;
            }
        }

        return (new ScoreboardBuilder)->build(
            optionIds: $optionIds,
            scores: $scores,
            positionCounts: $positionCounts,
            ballotCount: count($ballots),
        );
    }
}
