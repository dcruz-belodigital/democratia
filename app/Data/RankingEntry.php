<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One row of the leaderboard, already reduced to what may be shown publicly.
 *
 * This object is the privacy boundary. It carries a display name, a total, a rank
 * and two participation counts — and no email address, no account id beyond what a
 * rank needs, and none of the ledger's metadata. A view cannot leak what it was
 * never handed, so the decision about what is public is made once, here, rather
 * than in each template that renders a row.
 */
final readonly class RankingEntry
{
    public function __construct(
        public int $rank,
        public string $name,
        public int $points,
        public int $ballots,
        public int $pollsCreated,
        public bool $isViewer = false,
        public bool $sharesRank = false,
    ) {}

    /**
     * A short, non-identifying badge for the top three, so the shape of the board
     * is readable at a glance without colour alone carrying the meaning.
     */
    public function medal(): ?string
    {
        return match ($this->rank) {
            1 => '🥇',
            2 => '🥈',
            3 => '🥉',
            default => null,
        };
    }
}
