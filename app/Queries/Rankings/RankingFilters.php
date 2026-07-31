<?php

declare(strict_types=1);

namespace App\Queries\Rankings;

use App\Enums\RankingPeriod;

/**
 * The filter state behind the leaderboard, read from a query string.
 *
 * Deliberately the same shape as PollFilters — `fromRequest`, `isEmpty`, `chips`,
 * `toQuery` — because the collection toolbar and the active-filter chips are written
 * against that contract and not against either page. Anything that can describe its
 * own state this way gets the search box, the filter panel and the chip row for free,
 * and cannot drift away from how the poll tables behave.
 *
 * There is no sort. A leaderboard is ordered by points by definition; offering to
 * reorder it would produce a table that is no longer a ranking.
 */
final readonly class RankingFilters
{
    public function __construct(
        public RankingPeriod $period = RankingPeriod::AllTime,
        public ?string $term = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromRequest(array $input): self
    {
        $term = is_string($input['term'] ?? null) ? trim($input['term']) : '';

        return new self(
            period: RankingPeriod::fromRequest($input['period'] ?? null),
            term: $term === '' ? null : mb_substr($term, 0, 120),
        );
    }

    /**
     * Whether the board is being read unfiltered.
     *
     * All-time is the default rather than the absence of a period, so it does not
     * count as a filter — the same way the default sort does not on a poll list.
     */
    public function isEmpty(): bool
    {
        return $this->period === RankingPeriod::default() && $this->term === null;
    }

    /**
     * @return array<int, array{key: string, label: string, value: string, without: array<string, string>}>
     */
    public function chips(): array
    {
        $chips = [];

        foreach ([
            ['period', __('rankings.period_label'), $this->period === RankingPeriod::default() ? null : $this->period->label()],
            ['term', __('common.filters.search'), $this->term],
        ] as [$key, $label, $value]) {
            if ($value === null) {
                continue;
            }

            $chips[] = [
                'key' => $key,
                'label' => $label,
                'value' => $value,
                'without' => $this->toQuery([$key => null]),
            ];
        }

        return $chips;
    }

    /**
     * @param  array<string, string|null>  $overrides  a null value drops the key
     * @return array<string, string>
     */
    public function toQuery(array $overrides = []): array
    {
        $query = array_filter([
            'period' => $this->period === RankingPeriod::default() ? null : $this->period->value,
            'term' => $this->term,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($query[$key]);

                continue;
            }

            $query[$key] = $value;
        }

        return $query;
    }
}
