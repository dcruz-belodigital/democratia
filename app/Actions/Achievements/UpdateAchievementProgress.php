<?php

declare(strict_types=1);

namespace App\Actions\Achievements;

use App\Achievements\AchievementDefinition;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserAchievement as Record;
use Illuminate\Support\Facades\DB;

/**
 * Records how far an account has got towards one achievement, and unlocks it when the
 * target is reached.
 *
 * Progress is **set, not incremented**. Every caller recomputes the real count — how
 * many ballots, how many completed polls — and passes that. Incrementing would drift
 * the moment an event fired twice or a backfill ran alongside a listener, and no
 * amount of care at the call sites would fix it. Recomputing makes the operation
 * idempotent by construction: applying the same event twice writes the same number.
 *
 * Progress never decreases, so a later recount that comes back lower — a ballot
 * invalidated, a poll cancelled — cannot take away visible progress towards something
 * somebody was working on. It is also clamped to the target, because "12 of 10" reads
 * as a bug.
 */
class UpdateAchievementProgress
{
    public function __construct(private readonly UnlockAchievement $unlock) {}

    public function handle(
        User $user,
        AchievementDefinition $achievement,
        int $progress,
        bool $notify = true,
    ): ?UserAchievement {
        if (! $achievement->isActive) {
            return null;
        }

        $record = $this->store($user, $achievement, $progress);

        if (! $record->isUnlocked() && $record->progress >= $achievement->target) {
            return $this->unlock->handle($user, $achievement, $notify) ?? $record->refresh();
        }

        return $record;
    }

    private function store(User $user, AchievementDefinition $achievement, int $progress): Record
    {
        // Clamped at both ends: never negative, never past the target.
        $clamped = max(0, min($progress, $achievement->target));

        return DB::transaction(function () use ($user, $achievement, $clamped): Record {
            $record = UserAchievement::firstOrCreate(
                ['user_id' => $user->getKey(), 'achievement_key' => $achievement->key],
                ['progress' => 0, 'target' => $achievement->target],
            );

            if ($clamped > $record->progress) {
                $record->forceFill(['progress' => $clamped])->save();
            }

            return $record;
        });
    }
}
