<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Achievements\AchievementRegistry;
use App\Actions\Achievements\EvaluateUserAchievements;
use App\Models\User;
use App\Models\UserAchievement;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Evaluates achievements for accounts that already exist.
 *
 * Whether to run this is a product decision, which is why it is a command rather than a
 * migration. Run it and long-standing members immediately hold the achievements their
 * history has already earned; skip it and everybody starts from nothing. Either is
 * defensible — awarding half the history is not.
 *
 * Notifications are **suppressed**. Somebody who has been here for months would
 * otherwise receive a dozen unlock notifications at once, which reads as a bug rather
 * than a reward. The achievements and their points appear; the announcements do not.
 *
 * Idempotent, because it calls the same evaluator the listeners call: progress is
 * recomputed from counts rather than incremented, and unlocking is guarded by a unique
 * index. Running it twice changes nothing.
 */
class EvaluateAchievementsCommand extends Command
{
    protected $signature = 'achievements:evaluate
        {--user= : Evaluate one account by id or email}
        {--only=* : Limit to these achievement keys}
        {--dry-run : Report what would change without writing anything}';

    protected $description = 'Evaluate achievement progress for existing accounts';

    public function handle(EvaluateUserAchievements $evaluate, AchievementRegistry $registry): int
    {
        $only = $this->only($registry);

        if ($only === false) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            DB::beginTransaction();
        }

        $before = UserAchievement::whereNotNull('unlocked_at')->count();
        $accounts = 0;

        try {
            $this->accounts()->each(function (User $user) use ($evaluate, $only, &$accounts): void {
                // Notifications off: a backfill announces nothing.
                $evaluate->handle($user, $only, notify: false);
                $accounts++;
            });

            $unlocked = UserAchievement::whereNotNull('unlocked_at')->count() - $before;
        } finally {
            if ($dryRun) {
                DB::rollBack();
            }
        }

        $this->components->info(sprintf(
            '%d account(s) evaluated, %d achievement(s) %s.',
            $accounts,
            $unlocked,
            $dryRun ? 'would be unlocked' : 'unlocked',
        ));

        if ($dryRun) {
            $this->components->warn('Dry run: nothing was written.');
        }

        return self::SUCCESS;
    }

    /**
     * The accounts to evaluate, chunked so this scales past what fits in memory.
     *
     * @return LazyCollection<int, User>
     */
    private function accounts()
    {
        $identifier = $this->option('user');

        return User::query()
            ->when($identifier !== null, fn ($query) => $query
                ->where('id', $identifier)
                ->orWhere('email', $identifier))
            ->orderBy('id')
            ->lazyById(200);
    }

    /**
     * The keys to evaluate.
     *
     * Three distinct answers, which is why this is not simply an array: a list of keys,
     * `null` for "every achievement" when none were named, and `false` when a named key
     * does not exist. An unknown key is a typo, and silently evaluating everything
     * instead would hide it — so it stops with the list of valid keys.
     *
     * @return array<int, string>|null|false
     */
    private function only(AchievementRegistry $registry): array|null|false
    {
        /** @var array<int, string> $only */
        $only = (array) $this->option('only');

        if ($only === []) {
            // Nothing named: evaluate everything.
            return null;
        }

        $unknown = array_values(array_filter($only, fn (string $key): bool => ! $registry->has($key)));

        if ($unknown !== []) {
            $this->components->error('Unknown achievement key(s): '.implode(', ', $unknown));
            $this->line('Valid keys: '.$registry->all()->keys()->implode(', '));

            return false;
        }

        return $only;
    }
}
