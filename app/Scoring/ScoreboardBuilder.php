<?php

declare(strict_types=1);

namespace App\Scoring;

use App\Data\Scoring\Scoreboard;
use App\Data\Scoring\ScoredOption;

/**
 * Turns raw totals into an ordered standing.
 *
 * Shared by every scorer so ordering, tie detection and position numbering
 * behave identically no matter which method a poll used.
 */
final class ScoreboardBuilder
{
    /**
     * @param  array<int, int>  $optionIds
     * @param  array<int, int>  $scores  option id => total
     * @param  array<int, array<int, int>>  $positionCounts  option id => rank => count
     */
    public function build(array $optionIds, array $scores, array $positionCounts, int $ballotCount): Scoreboard
    {
        $ordered = $optionIds;

        usort($ordered, fn (int $a, int $b): int => $this->compare($a, $b, $scores, $positionCounts));

        $entries = [];
        $position = 0;

        foreach ($ordered as $index => $optionId) {
            $previous = $index > 0 ? $ordered[$index - 1] : null;
            $next = $ordered[$index + 1] ?? null;

            $tiedWithPrevious = $previous !== null && $this->areLevel($previous, $optionId, $scores, $positionCounts);
            $tiedWithNext = $next !== null && $this->areLevel($optionId, $next, $scores, $positionCounts);

            if (! $tiedWithPrevious) {
                $position = $index + 1;
            }

            $entries[] = new ScoredOption(
                optionId: $optionId,
                score: $scores[$optionId] ?? 0,
                position: $position,
                tied: $tiedWithPrevious || $tiedWithNext,
                positionCounts: $positionCounts[$optionId] ?? [],
                separatedAtPosition: $next !== null
                    ? $this->separatingRank($optionId, $next, $scores, $positionCounts)
                    : null,
            );
        }

        $winners = array_values(array_map(
            fn (ScoredOption $entry): int => $entry->optionId,
            array_filter($entries, fn (ScoredOption $entry): bool => $entry->position === 1),
        ));

        // With no ballots nothing has been decided, so there is no winner.
        return new Scoreboard(
            entries: $entries,
            ballotCount: $ballotCount,
            winnerOptionIds: $ballotCount === 0 ? [] : $winners,
        );
    }

    /**
     * @param  array<int, int>  $scores
     * @param  array<int, array<int, int>>  $positionCounts
     */
    private function compare(int $a, int $b, array $scores, array $positionCounts): int
    {
        $byScore = ($scores[$b] ?? 0) <=> ($scores[$a] ?? 0);

        if ($byScore !== 0) {
            return $byScore;
        }

        $rank = $this->separatingRank($a, $b, $scores, $positionCounts);

        if ($rank !== null) {
            return ($positionCounts[$b][$rank] ?? 0) <=> ($positionCounts[$a][$rank] ?? 0);
        }

        // A real tie. Order by identifier only so the output is reproducible;
        // the entries are flagged as tied rather than silently separated.
        return $a <=> $b;
    }

    /**
     * The first rank at which two level-scoring options differ, or null when
     * they cannot be separated at all.
     *
     * @param  array<int, int>  $scores
     * @param  array<int, array<int, int>>  $positionCounts
     */
    private function separatingRank(int $a, int $b, array $scores, array $positionCounts): ?int
    {
        if (($scores[$a] ?? 0) !== ($scores[$b] ?? 0)) {
            return null;
        }

        $ranks = array_keys($positionCounts[$a] ?? []);
        sort($ranks);

        foreach ($ranks as $rank) {
            if (($positionCounts[$a][$rank] ?? 0) !== ($positionCounts[$b][$rank] ?? 0)) {
                return $rank;
            }
        }

        return null;
    }

    /**
     * @param  array<int, int>  $scores
     * @param  array<int, array<int, int>>  $positionCounts
     */
    private function areLevel(int $a, int $b, array $scores, array $positionCounts): bool
    {
        return ($scores[$a] ?? 0) === ($scores[$b] ?? 0)
            && $this->separatingRank($a, $b, $scores, $positionCounts) === null;
    }
}
