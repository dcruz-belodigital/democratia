<?php

declare(strict_types=1);

namespace App\Scoring;

use App\Data\Scoring\ApprovalBallot;
use App\Data\Scoring\Scoreboard;
use App\Scoring\Contracts\BallotScorer;

/**
 * Approval voting: each selected option receives one point.
 *
 * There is no secondary tie-breaker. Options with the same number of approvals
 * are reported as tied, because nothing in an approval ballot distinguishes
 * them.
 */
class ApprovalScorer implements BallotScorer
{
    /**
     * @param  array<int, int>  $optionIds
     * @param  array<int, ApprovalBallot>  $ballots
     */
    public function score(array $optionIds, array $ballots): Scoreboard
    {
        $optionIds = array_values(array_map('intval', $optionIds));
        $scores = array_fill_keys($optionIds, 0);

        foreach ($ballots as $ballot) {
            foreach (array_unique(array_map('intval', $ballot->optionIds)) as $optionId) {
                if (array_key_exists($optionId, $scores)) {
                    $scores[$optionId]++;
                }
            }
        }

        return (new ScoreboardBuilder)->build(
            optionIds: $optionIds,
            scores: $scores,
            positionCounts: [],
            ballotCount: count($ballots),
        );
    }
}
