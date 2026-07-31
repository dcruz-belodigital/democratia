<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Points\RebuildPointBalances;
use Illuminate\Console\Command;

/**
 * Restates every cached balance from the ledger.
 *
 * Safe to run at any time: the ledger is the source of truth, so this can only
 * move `users.points_balance` towards agreement with it. With `--dry-run` it
 * reports the drift and writes nothing, which is how to check whether the cache
 * and the ledger have diverged without changing either.
 */
class RebuildPointBalancesCommand extends Command
{
    protected $signature = 'points:rebuild-balances
        {--dry-run : Report the drift without writing anything}';

    protected $description = 'Recompute every cached points balance from the ledger';

    public function handle(RebuildPointBalances $rebuild): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $drift = $rebuild->handle($dryRun);

        if ($drift === []) {
            $this->components->info('Every cached balance already matches the ledger.');

            return self::SUCCESS;
        }

        $this->table(
            ['Account', 'Cached', 'Ledger'],
            array_map(fn (array $row): array => [$row['user_id'], $row['from'], $row['to']], $drift),
        );

        $this->components->info(sprintf(
            '%d balance(s) %s.',
            count($drift),
            $dryRun ? 'would be corrected' : 'corrected',
        ));

        return self::SUCCESS;
    }
}
