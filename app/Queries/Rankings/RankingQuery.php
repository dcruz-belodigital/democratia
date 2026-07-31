<?php

declare(strict_types=1);

namespace App\Queries\Rankings;

use App\Data\RankingEntry;
use App\Enums\RankingPeriod;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

/**
 * The public leaderboard.
 *
 * Three problems at once, and the reason for each answer:
 *
 * **Privacy.** `listedInRankings()` is applied first and unconditionally. An account
 * that opted out is absent before any search term, period or page is considered, so
 * no combination of parameters can surface it — and the total reported is the total
 * of that same narrowed set. Rows leave here as RankingEntry, which has no field for
 * an email address, so a template cannot leak one it was never given.
 *
 * **Correct ranks under pagination.** Competition ranking (1, 2, 2, 4) cannot be
 * derived from a page alone: the first row of page two needs to know how many
 * accounts outscore it, and they are not on that page. So its rank is established
 * with one counting query over the whole board and the rest are walked from there.
 * Ties therefore show the same number even when they straddle a page boundary.
 *
 * **Cost.** All-time reads `users.points_balance` — one indexed column, no join to
 * the ledger at all. Only a bounded period pays for an aggregate, and then it is one
 * grouped join rather than a query per row.
 */
final class RankingQuery
{
    public function __construct(private readonly RankingParticipation $participation) {}

    /**
     * @return LengthAwarePaginator<int, RankingEntry>
     */
    public function paginate(
        RankingPeriod $period,
        ?string $term = null,
        ?User $viewer = null,
        int $perPage = 25,
    ): LengthAwarePaginator {
        $accounts = $this->scored($period, $term)->paginate($perPage)->withQueryString();
        $items = new Collection($accounts->items());

        $entries = $this->toEntries(
            $items,
            $this->rankOfFirstRow($period, $term, $accounts->firstItem(), $items),
            $viewer,
        );

        // Rebuilt around the presented rows, so the view is handed RankingEntry
        // objects and never the User models they came from.
        return new Paginator($entries, $accounts->total(), $accounts->perPage(), $accounts->currentPage(), [
            'path' => $accounts->path(),
            'query' => request()->query(),
        ]);
    }

    /**
     * Where the reader stands.
     *
     * Answered even for an account that opted out: hiding a row from other people is
     * not hiding it from its owner. Null only when the account scored nothing in the
     * period.
     */
    public function standingFor(User $viewer, RankingPeriod $period): ?RankingEntry
    {
        $points = $this->pointsFor($viewer, $period);

        if ($points <= 0) {
            return null;
        }

        $counts = $this->participation->for([(int) $viewer->getKey()]);

        return new RankingEntry(
            // Counted over the public board, so a hidden account is told the
            // position it would occupy rather than one that ignores the others.
            rank: $this->countScoringAbove($period, null, $points) + 1,
            name: $viewer->name,
            points: $points,
            ballots: $counts[$viewer->getKey()]['ballots'] ?? 0,
            pollsCreated: $counts[$viewer->getKey()]['polls'] ?? 0,
            isViewer: true,
        );
    }

    /**
     * Accounts eligible for the board, each carrying a `ranking_points` column, best
     * first.
     *
     * The secondary ordering is for display stability only. It decides which of two
     * level accounts is printed first, never which of them ranks higher — both are
     * still given the same rank number.
     *
     * @return Builder<User>
     */
    private function scored(RankingPeriod $period, ?string $term): Builder
    {
        $query = User::query()->listedInRankings();

        if ($period->isAllTime()) {
            // The cached balance is a plain column, so this is a WHERE rather than a
            // HAVING — which also keeps the SQL portable, since referring to a select
            // alias in HAVING without grouping is not valid everywhere.
            $query->select(['id', 'name'])
                ->selectRaw('points_balance as ranking_points')
                ->where('points_balance', '>', 0);
        } else {
            // A left join rather than whereHas: an account with nothing in the window
            // must score zero and be filtered out by the HAVING, not disappear before
            // the aggregate is computed.
            $query->select(['users.id', 'users.name'])
                ->selectRaw('COALESCE(SUM(point_transactions.points), 0) as ranking_points')
                ->leftJoin('point_transactions', function ($join) use ($period): void {
                    $join->on('point_transactions.user_id', '=', 'users.id')
                        ->where('point_transactions.created_at', '>=', $period->startsAt());
                })
                ->groupBy('users.id', 'users.name')
                ->havingRaw('COALESCE(SUM(point_transactions.points), 0) > 0');
        }

        if ($term !== null && $term !== '') {
            $query->whereRaw('LOWER(users.name) LIKE ?', ['%'.mb_strtolower($term).'%']);
        }

        return $query->orderByDesc('ranking_points')->orderBy('users.id');
    }

    /**
     * How many eligible accounts score strictly more than the given total. This is
     * what makes a competition rank correct on any page.
     */
    private function countScoringAbove(RankingPeriod $period, ?string $term, int $points): int
    {
        $query = $this->scored($period, $term);

        if ($period->isAllTime()) {
            return $query->where('points_balance', '>', $points)->count();
        }

        /*
         * Counted with `*`, not with a named column.
         *
         * A grouped query cannot be counted in place, so this one is wrapped:
         * `select count(…) from (the grouped query)`. Inside that derived table the
         * columns are `id`, `name` and `ranking_points` — there is no `users` to
         * qualify against any more, so counting `users.id` asked for a column that
         * only exists one level down and the whole page failed with "no such column".
         * Every row of the derived table is one account by construction, which is what
         * makes `*` both correct and portable here.
         */
        return $query
            ->havingRaw('COALESCE(SUM(point_transactions.points), 0) > ?', [$points])
            ->getQuery()
            ->getCountForPagination();
    }

    /**
     * @param  Collection<int, User>  $items
     */
    private function rankOfFirstRow(RankingPeriod $period, ?string $term, ?int $firstItem, Collection $items): int
    {
        // Page one starts at rank one by definition, so the page almost everybody
        // reads costs no extra query.
        if ($items->isEmpty() || $firstItem === 1) {
            return 1;
        }

        return $this->countScoringAbove($period, $term, (int) $items->first()->ranking_points) + 1;
    }

    /**
     * Walks the page assigning competition ranks: equal totals share a rank, and the
     * next different total skips to its true position — 1, 2, 2, 4.
     *
     * @param  Collection<int, User>  $accounts
     * @return array<int, RankingEntry>
     */
    private function toEntries(Collection $accounts, int $firstRank, ?User $viewer): array
    {
        $counts = $this->participation->for($accounts->pluck('id')->map('intval')->all());
        $scores = $accounts->map(fn (User $user): int => (int) $user->ranking_points)->values()->all();

        $entries = [];
        $rank = $firstRank;

        foreach ($accounts->values() as $index => $account) {
            $score = $scores[$index];

            if ($index > 0 && $score !== $scores[$index - 1]) {
                $rank = $firstRank + $index;
            }

            $entries[] = new RankingEntry(
                rank: $rank,
                name: $account->name,
                points: $score,
                ballots: $counts[$account->getKey()]['ballots'] ?? 0,
                pollsCreated: $counts[$account->getKey()]['polls'] ?? 0,
                isViewer: $viewer !== null && $viewer->getKey() === $account->getKey(),
                sharesRank: ($scores[$index - 1] ?? null) === $score || ($scores[$index + 1] ?? null) === $score,
            );
        }

        return $entries;
    }

    private function pointsFor(User $user, RankingPeriod $period): int
    {
        if ($period->isAllTime()) {
            return $user->points();
        }

        return (int) PointTransaction::query()
            ->whereBelongsTo($user)
            ->where('created_at', '>=', $period->startsAt())
            ->sum('points');
    }
}
