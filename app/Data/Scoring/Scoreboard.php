<?php

declare(strict_types=1);

namespace App\Data\Scoring;

final readonly class Scoreboard
{
    /**
     * @param  array<int, ScoredOption>  $entries  ordered best first
     * @param  array<int, int>  $winnerOptionIds  every option sharing first place
     */
    public function __construct(
        public array $entries,
        public int $ballotCount,
        public array $winnerOptionIds,
    ) {}

    public function hasWinner(): bool
    {
        return $this->winnerOptionIds !== [];
    }

    public function isTiedAtTheTop(): bool
    {
        return count($this->winnerOptionIds) > 1;
    }

    public function entryFor(int $optionId): ?ScoredOption
    {
        foreach ($this->entries as $entry) {
            if ($entry->optionId === $optionId) {
                return $entry;
            }
        }

        return null;
    }
}
