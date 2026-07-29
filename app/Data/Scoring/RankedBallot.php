<?php

declare(strict_types=1);

namespace App\Data\Scoring;

final readonly class RankedBallot
{
    /**
     * @param  array<int, int>  $ranks  option id => rank, where 1 is most preferred
     */
    public function __construct(
        public int $ballotId,
        public array $ranks,
    ) {}
}
