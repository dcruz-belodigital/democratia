<?php

declare(strict_types=1);

namespace App\Data\Scoring;

final readonly class ScoredOption
{
    /**
     * @param  int  $position  1-based standing; tied options share a position
     * @param  bool  $tied  true when another option holds the same position
     * @param  array<int, int>  $positionCounts  rank => number of ballots (ranking polls only)
     * @param  int|null  $separatedAtPosition  the rank whose count separated this
     *                                         option from the next one, when the
     *                                         totals alone were level
     */
    public function __construct(
        public int $optionId,
        public int $score,
        public int $position,
        public bool $tied,
        public array $positionCounts = [],
        public ?int $separatedAtPosition = null,
    ) {}

    public function firstPlaces(): int
    {
        return $this->positionCounts[1] ?? 0;
    }

    public function shareOfBallots(int $ballotCount): float
    {
        return $ballotCount === 0 ? 0.0 : round(($this->score / $ballotCount) * 100, 1);
    }
}
