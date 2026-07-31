<?php

declare(strict_types=1);

namespace App\Queries\Achievements;

use App\Achievements\AchievementDefinition;
use App\Achievements\AchievementRegistry;
use App\Data\AchievementProgress;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Everything the achievements page needs, in two queries.
 *
 * One read of the account's rows, then the whole page is assembled in memory against
 * the registry — seventeen definitions is not a data set worth paginating, and doing
 * it this way means the tree, the totals and the per-node state all come from the same
 * snapshot and cannot disagree.
 *
 * Whether a locked achievement is *reachable* is computed here too, because a node
 * whose prerequisites are unmet needs to be drawn differently from one that is merely
 * unfinished — see §9.2.
 */
final class AchievementProgressQuery
{
    public function __construct(private readonly AchievementRegistry $registry) {}

    /**
     * @return Collection<string, AchievementProgress>
     */
    public function for(User $user): Collection
    {
        $records = UserAchievement::query()
            ->whereBelongsTo($user)
            ->get()
            ->keyBy('achievement_key');

        $unlockedKeys = $records
            ->filter(fn (UserAchievement $record): bool => $record->isUnlocked())
            ->keys()
            ->all();

        return $this->registry->active()->map(function (AchievementDefinition $achievement) use ($records, $unlockedKeys): AchievementProgress {
            $record = $records->get($achievement->key);

            return new AchievementProgress(
                achievement: $achievement,
                progress: (int) ($record->progress ?? 0),
                unlockedAt: $record?->unlocked_at !== null
                    ? CarbonImmutable::instance($record->unlocked_at)
                    : null,
                prerequisitesMet: $this->prerequisitesMet($achievement, $unlockedKeys),
            );
        });
    }

    /**
     * Totals for the page header. Hidden achievements are counted in the denominator:
     * omitting them would make the percentage misleading, and their existence is not
     * itself a secret — only what they require is.
     *
     * @param  Collection<string, AchievementProgress>  $progress
     * @return array{unlocked: int, total: int, percentage: int, points: int}
     */
    public function summarise(Collection $progress): array
    {
        $unlocked = $progress->filter(fn (AchievementProgress $entry): bool => $entry->isUnlocked());
        $total = $progress->count();

        return [
            'unlocked' => $unlocked->count(),
            'total' => $total,
            'percentage' => $total === 0 ? 0 : (int) round(($unlocked->count() / $total) * 100),
            'points' => $unlocked->sum(fn (AchievementProgress $entry): int => $entry->achievement->points),
        ];
    }

    /**
     * @param  array<int, string>  $unlockedKeys
     */
    private function prerequisitesMet(AchievementDefinition $achievement, array $unlockedKeys): bool
    {
        foreach ($achievement->prerequisites as $prerequisite) {
            if (! in_array($prerequisite, $unlockedKeys, true)) {
                return false;
            }
        }

        return true;
    }
}
