<?php

declare(strict_types=1);

namespace App\Actions\Achievements;

use App\Achievements\AchievementDefinition;
use App\Achievements\AchievementRegistry;
use App\Actions\Points\AwardPoints;
use App\Enums\PointRule;
use App\Models\User;
use App\Models\UserAchievement;
use App\Notifications\AchievementUnlockedNotification;
use App\Support\FlashNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Unlocks one achievement for one account: awards its points, files a notification,
 * and shows it on screen.
 *
 * Idempotent at three levels, because an unlock can be reached from an event, a
 * scheduler run and a backfill command all at once:
 *
 *  1. The row is claimed with a conditional update, so exactly one caller wins.
 *  2. The unique index on (user, achievement_key) makes a second row impossible.
 *  3. `AwardPoints` keys on the rule and subject, so the ledger cannot double-credit
 *     even if this action were somehow entered twice.
 *
 * Prerequisites are enforced here rather than trusted from the caller: an achievement
 * whose path is incomplete silently does not unlock, and will unlock later when the
 * missing prerequisite arrives, because progress is re-evaluated on each event.
 */
class UnlockAchievement
{
    public function __construct(
        private readonly AchievementRegistry $registry,
        private readonly AwardPoints $award,
        private readonly FlashNotifications $flash,
    ) {}

    /**
     * @param  bool  $notify  false for backfills, where flooding somebody with a
     *                        hundred historical unlocks would be worse than silence
     */
    public function handle(User $user, AchievementDefinition $achievement, bool $notify = true): ?UserAchievement
    {
        if (! $achievement->isActive || ! $this->prerequisitesMet($user, $achievement)) {
            return null;
        }

        $record = $this->claim($user, $achievement);

        if ($record === null) {
            // Already unlocked. Not an error — this is the idempotent path.
            return null;
        }

        $transaction = $this->award->handle(
            $user,
            PointRule::AchievementUnlocked,
            $record,
            ['achievement' => $achievement->key],
            points: $achievement->points,
        );

        if ($transaction !== null) {
            $record->forceFill(['point_transaction_id' => $transaction->getKey()])->save();
        }

        if ($notify) {
            // A read notification plus an on-screen card: the reader caused this, and
            // is looking at the page, so the bell must not also demand attention.
            $this->flash->send($user, new AchievementUnlockedNotification($achievement));
        }

        return $record;
    }

    /**
     * Marks the achievement unlocked, or returns null if it already was.
     *
     * A conditional update rather than a read-then-write: two concurrent callers both
     * see "not unlocked" if they read first, and only one can win an UPDATE guarded on
     * `unlocked_at` still being null.
     */
    private function claim(User $user, AchievementDefinition $achievement): ?UserAchievement
    {
        return DB::transaction(function () use ($user, $achievement): ?UserAchievement {
            $record = UserAchievement::firstOrCreate(
                ['user_id' => $user->getKey(), 'achievement_key' => $achievement->key],
                ['progress' => 0, 'target' => $achievement->target],
            );

            if ($record->isUnlocked()) {
                return null;
            }

            $claimed = UserAchievement::query()
                ->whereKey($record->getKey())
                ->whereNull('unlocked_at')
                ->update([
                    'unlocked_at' => CarbonImmutable::now(),
                    // Progress is completed on unlock so the page never shows
                    // "9 of 10" beside an achievement that is plainly earned.
                    'progress' => max($record->progress, $achievement->target),
                    'updated_at' => CarbonImmutable::now(),
                ]) === 1;

            return $claimed ? $record->refresh() : null;
        });
    }

    private function prerequisitesMet(User $user, AchievementDefinition $achievement): bool
    {
        if (! $achievement->hasPrerequisites()) {
            return true;
        }

        $unlocked = UserAchievement::query()
            ->whereBelongsTo($user)
            ->unlocked()
            ->whereIn('achievement_key', $achievement->prerequisites)
            ->pluck('achievement_key')
            ->all();

        // Every prerequisite, not any: a path is a sequence, not a choice.
        return count(array_unique($unlocked)) === count(array_unique($achievement->prerequisites));
    }
}
