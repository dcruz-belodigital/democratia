<?php

declare(strict_types=1);

namespace App\Queries\DailyRewards;

use App\Models\DailyRewardClaim;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * An account's daily reward history, as runs of consecutive days rather than a flat list.
 *
 * A list of dates tells somebody very little; "seven days from 3 to 9 July, 14 points" is
 * the shape they actually think in. So the claims are read once, ascending, and grouped
 * into runs — a gap of a day ends a run and starts the next.
 *
 * The totals come from the same read, so the streaks and the sums cannot disagree.
 */
final class ClaimHistory
{
    /**
     * How many runs to describe. Older ones are counted in the totals but not listed —
     * an account claiming daily for a year would otherwise render 365 rows.
     */
    private const RUNS_SHOWN = 12;

    /**
     * @return array{
     *     runs: Collection<int, array{from: CarbonImmutable, to: CarbonImmutable, days: int, points: int, current: bool}>,
     *     total_claims: int,
     *     total_points: int,
     *     longest_streak: int,
     *     older_runs: int,
     * }
     */
    public function for(User $user, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::now()->startOfDay();

        $claims = DailyRewardClaim::query()
            ->whereBelongsTo($user)
            ->orderBy('claim_date')
            ->get(['claim_date', 'points', 'streak_day']);

        $runs = $this->runs($claims, $today);
        $shown = $runs->take(-self::RUNS_SHOWN)->reverse()->values();

        return [
            'runs' => $shown,
            'total_claims' => $claims->count(),
            'total_points' => (int) $claims->sum('points'),
            'longest_streak' => (int) ($claims->max('streak_day') ?? 0),
            'older_runs' => max(0, $runs->count() - $shown->count()),
        ];
    }

    /**
     * Groups ascending claims into consecutive-day runs.
     *
     * @param  Collection<int, DailyRewardClaim>  $claims
     * @return Collection<int, array{from: CarbonImmutable, to: CarbonImmutable, days: int, points: int, current: bool}>
     */
    private function runs(Collection $claims, CarbonImmutable $today): Collection
    {
        $runs = new Collection;
        $current = null;

        foreach ($claims as $claim) {
            $date = CarbonImmutable::parse($claim->claim_date)->startOfDay();

            if ($current !== null && $current['to']->addDay()->isSameDay($date)) {
                $current['to'] = $date;
                $current['days']++;
                $current['points'] += (int) $claim->points;

                continue;
            }

            if ($current !== null) {
                $runs->push($current);
            }

            $current = ['from' => $date, 'to' => $date, 'days' => 1, 'points' => (int) $claim->points];
        }

        if ($current !== null) {
            $runs->push($current);
        }

        return $runs->map(function (array $run) use ($today): array {
            /*
             * A run is still live if its last day is today or yesterday. Yesterday counts
             * because the streak has not been broken until today ends unclaimed — telling
             * somebody at 9am that their streak is over would be wrong.
             */
            $run['current'] = $run['to']->isSameDay($today) || $run['to']->isSameDay($today->subDay());

            return $run;
        });
    }
}
