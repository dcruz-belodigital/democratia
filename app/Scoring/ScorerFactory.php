<?php

declare(strict_types=1);

namespace App\Scoring;

use App\Enums\VotingMethod;
use App\Scoring\Contracts\BallotScorer;

final class ScorerFactory
{
    public function __construct(
        private readonly BordaCountScorer $borda,
        private readonly ApprovalScorer $approval,
    ) {}

    public function for(VotingMethod $method): BallotScorer
    {
        return match ($method) {
            VotingMethod::Ranking => $this->borda,
            VotingMethod::Approval => $this->approval,
        };
    }
}
