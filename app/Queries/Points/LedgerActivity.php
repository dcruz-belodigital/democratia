<?php

declare(strict_types=1);

namespace App\Queries\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Read-only questions about what an account has done, answered from the points ledger.
 *
 * This exists so that the achievement evaluator can ask "how many of their options were
 * accepted?" without knowing how the ledger is shaped. The value is not indirection for
 * its own sake — it is that the *meaning* of each count stays in the points layer, next
 * to the rule that defines it. A `poll_option_accepted` transaction means exactly one
 * thing, decided by AwardPollOptionPoints, and this class is where that meaning is
 * turned into a number.
 *
 * Every method is a single aggregate. Nothing here writes.
 */
final class LedgerActivity
{
    /**
     * How many times a rule has awarded points to this account.
     */
    public function timesAwarded(User $user, PointRule ...$rules): int
    {
        return PointTransaction::query()
            ->whereBelongsTo($user)
            ->awards()
            ->forRules(...$rules)
            ->count();
    }

    /**
     * Winning options in polls that drew at least the given number of ballots.
     *
     * The turnout is read from the metadata the award recorded, so this reflects the
     * poll as it stood when it closed rather than as it might look now.
     */
    public function winningOptionsInPollsWithBallots(User $user, int $ballots): int
    {
        return PointTransaction::query()
            ->whereBelongsTo($user)
            ->awards()
            ->forRules(PointRule::WinningOption, PointRule::TiedWinningOption)
            ->where('metadata->ballots', '>=', $ballots)
            ->count();
    }

    /**
     * The distinct calendar weeks in which a rule awarded points, ascending.
     *
     * Returned as `Y-m-d` strings for the Monday of each week, which is all a
     * consecutive-run calculation needs.
     *
     * @return array<int, string>
     */
    public function activeWeeks(User $user, PointRule ...$rules): array
    {
        return PointTransaction::query()
            ->whereBelongsTo($user)
            ->awards()
            ->forRules(...$rules)
            ->pluck('created_at')
            ->map(fn ($moment): string => CarbonImmutable::instance($moment)->startOfWeek()->toDateString())
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
