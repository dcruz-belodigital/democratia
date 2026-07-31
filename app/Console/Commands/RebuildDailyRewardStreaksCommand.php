<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\DailyRewardClaim;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes the streak recorded on each daily reward claim from the claims themselves.
 *
 * The claims are authoritative — `streak_day` is a snapshot written when the claim was
 * made — so this exists for the case where that snapshot is wrong: a data repair, an
 * import, or a bug that has since been fixed. It never invents claims and never changes
 * what anybody was paid; only the streak number is corrected, because the points were a
 * fact at the time.
 *
 * Reports drift with `--dry-run` and writes nothing.
 */
class RebuildDailyRewardStreaksCommand extends Command
{
    protected $signature = 'daily-rewards:rebuild-streaks
        {--dry-run : Report the drift without writing anything}';

    protected $description = 'Recompute daily reward streak days from the claim history';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $corrected = [];

        User::query()
            ->whereHas('dailyRewardClaims')
            ->orderBy('id')
            ->lazyById(200)
            ->each(function (User $user) use (&$corrected, $dryRun): void {
                $claims = DailyRewardClaim::query()
                    ->whereBelongsTo($user)
                    ->orderBy('claim_date')
                    ->get();

                $streak = 0;
                $previous = null;

                foreach ($claims as $claim) {
                    $date = CarbonImmutable::parse($claim->claim_date)->startOfDay();

                    // Consecutive calendar days continue the streak; any gap restarts it.
                    $streak = ($previous !== null && $previous->addDay()->isSameDay($date)) ? $streak + 1 : 1;
                    $previous = $date;

                    if ($claim->streak_day === $streak) {
                        continue;
                    }

                    $corrected[] = [
                        'user' => $user->getKey(),
                        'date' => $date->toDateString(),
                        'from' => $claim->streak_day,
                        'to' => $streak,
                    ];

                    if (! $dryRun) {
                        // Only the streak. The points stay as paid.
                        DB::table('daily_reward_claims')
                            ->where('id', $claim->getKey())
                            ->update(['streak_day' => $streak]);
                    }
                }
            });

        if ($corrected === []) {
            $this->components->info('Every recorded streak already matches the claim history.');

            return self::SUCCESS;
        }

        $this->table(
            ['Account', 'Claim date', 'Recorded', 'Correct'],
            array_map(fn (array $row): array => array_values($row), $corrected),
        );

        $this->components->info(sprintf(
            '%d claim(s) %s.',
            count($corrected),
            $dryRun ? 'would be corrected' : 'corrected',
        ));

        return self::SUCCESS;
    }
}
