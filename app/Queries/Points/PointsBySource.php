<?php

declare(strict_types=1);

namespace App\Queries\Points;

use App\Enums\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Where an account's points came from, one row per rule.
 *
 * Reversals are included in the sums rather than hidden, because a rule that awarded ten
 * and then gave them back has contributed nothing and should say so. That means a row can
 * legitimately show zero, and the total of the rows equals the balance — which is the
 * property that makes this worth showing at all. A breakdown that does not add up to the
 * number beside it invites the reader to distrust both.
 */
final class PointsBySource
{
    /**
     * @return array{
     *     sources: Collection<int, array{rule: PointRule, points: int, awards: int}>,
     *     total: int,
     * }
     */
    public function for(User $user): array
    {
        $rows = PointTransaction::query()
            ->whereBelongsTo($user)
            ->selectRaw('rule, SUM(points) as total_points, SUM(CASE WHEN points > 0 THEN 1 ELSE 0 END) as awards')
            ->groupBy('rule')
            ->get()
            ->keyBy('rule');

        $sources = (new Collection(PointRule::cases()))
            ->map(fn (PointRule $rule): array => [
                'rule' => $rule,
                'points' => (int) ($rows->get($rule->value)->total_points ?? 0),
                'awards' => (int) ($rows->get($rule->value)->awards ?? 0),
            ])
            // A rule that has never paid this account is noise, not information.
            ->filter(fn (array $source): bool => $source['awards'] > 0)
            ->sortByDesc('points')
            ->values();

        return [
            'sources' => $sources,
            'total' => (int) $sources->sum('points'),
        ];
    }
}
