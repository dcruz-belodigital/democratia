<?php

declare(strict_types=1);

namespace App\Scoring\Contracts;

use App\Data\Scoring\Scoreboard;

/**
 * A scoring strategy.
 *
 * This is a genuine replaceable boundary: adding Condorcet or instant-runoff
 * means adding an implementation, not touching controllers or views. Scorers
 * receive plain identifiers and never see Eloquent models, so they are unit
 * testable without a database.
 */
interface BallotScorer
{
    /**
     * @param  array<int, int>  $optionIds  every eligible option, in display order
     * @param  array<int, object>  $ballots  the strategy's own ballot value objects
     */
    public function score(array $optionIds, array $ballots): Scoreboard;
}
