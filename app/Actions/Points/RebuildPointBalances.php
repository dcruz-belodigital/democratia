<?php

declare(strict_types=1);

namespace App\Actions\Points;

use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes every cached balance from the ledger.
 *
 * This is what makes `users.points_balance` safe to treat as a cache rather than a
 * second source of truth: whatever it currently says, the ledger can restate it.
 * Run it after a data repair, after a backfill, or to prove the two agree.
 */
class RebuildPointBalances
{
    /**
     * @return array<int, array{user_id: int, from: int, to: int}> the accounts whose balance was wrong
     */
    public function handle(bool $dryRun = false): array
    {
        // One grouped query rather than a query per account, so this stays usable
        // on a platform with more accounts than fit in memory.
        $totals = PointTransaction::query()
            ->selectRaw('user_id, SUM(points) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $drift = [];

        User::query()
            ->select(['id', 'points_balance'])
            ->orderBy('id')
            ->chunkById(500, function ($users) use ($totals, $dryRun, &$drift): void {
                foreach ($users as $user) {
                    $expected = (int) ($totals[$user->getKey()] ?? 0);
                    $current = (int) $user->points_balance;

                    if ($expected === $current) {
                        continue;
                    }

                    $drift[] = [
                        'user_id' => (int) $user->getKey(),
                        'from' => $current,
                        'to' => $expected,
                    ];

                    if (! $dryRun) {
                        DB::table('users')
                            ->where('id', $user->getKey())
                            ->update(['points_balance' => $expected]);
                    }
                }
            });

        return $drift;
    }
}
