<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * The windows the leaderboard can be read over.
 *
 * All-time is not just the default but a structurally different query: it reads the
 * cached balance on the account, one indexed column, while every other period has
 * to sum the ledger over a date range. That is why the period list is short and
 * fixed — each additional window is another aggregate over a growing table, not a
 * free filter.
 */
enum RankingPeriod: string
{
    case AllTime = 'all';
    case ThisYear = 'year';
    case ThisMonth = 'month';
    case ThisWeek = 'week';

    public function label(): string
    {
        return __('rankings.periods.'.$this->value);
    }

    public static function default(): self
    {
        return self::AllTime;
    }

    public static function fromRequest(mixed $value): self
    {
        return is_string($value) ? self::tryFrom($value) ?? self::default() : self::default();
    }

    public function isAllTime(): bool
    {
        return $this === self::AllTime;
    }

    /**
     * The first instant counted, or null for all time.
     *
     * Boundaries follow the reader's locale through Carbon, so "this week" starts on
     * the day their calendar starts rather than on a fixed weekday.
     */
    public function startsAt(?CarbonImmutable $now = null): ?CarbonImmutable
    {
        $now ??= CarbonImmutable::now();

        return match ($this) {
            self::AllTime => null,
            self::ThisYear => $now->startOfYear(),
            self::ThisMonth => $now->startOfMonth(),
            self::ThisWeek => $now->startOfWeek(),
        };
    }
}
