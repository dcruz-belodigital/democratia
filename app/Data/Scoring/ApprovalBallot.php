<?php

declare(strict_types=1);

namespace App\Data\Scoring;

final readonly class ApprovalBallot
{
    /**
     * @param  array<int, int>  $optionIds  the approved options
     */
    public function __construct(
        public int $ballotId,
        public array $optionIds,
    ) {}
}
