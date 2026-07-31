<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Poll;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * The orderings any poll collection can be read in.
 *
 * Every case ends with a tiebreak on the primary key. Without it two polls with
 * the same timestamp or title could swap places between page one and page two,
 * so a row would be shown twice and another never — a paginated list must have a
 * total order, not merely a sort key.
 */
enum PollSort: string
{
    case RecentlyUpdated = 'recent';
    case Newest = 'newest';
    case Oldest = 'oldest';
    case DeadlineSoonest = 'deadline';
    case DeadlineLatest = 'deadline_last';
    case TitleAscending = 'title';
    case TitleDescending = 'title_desc';
    case Status = 'status';

    public function label(): string
    {
        return __('common.sort.'.$this->value);
    }

    public static function default(): self
    {
        return self::RecentlyUpdated;
    }

    public static function fromRequest(mixed $value): self
    {
        return is_string($value) ? self::tryFrom($value) ?? self::default() : self::default();
    }

    /**
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    public function applyTo(Builder $query): Builder
    {
        return match ($this) {
            self::RecentlyUpdated => $query->orderByDesc('updated_at')->orderByDesc('id'),
            self::Newest => $query->orderByDesc('created_at')->orderByDesc('id'),
            self::Oldest => $query->orderBy('created_at')->orderBy('id'),
            self::DeadlineSoonest => $query->orderByRelevantDeadline('asc')->orderByDesc('id'),
            self::DeadlineLatest => $query->orderByRelevantDeadline('desc')->orderByDesc('id'),
            self::TitleAscending => $query->orderBy('title')->orderByDesc('id'),
            self::TitleDescending => $query->orderByDesc('title')->orderByDesc('id'),
            self::Status => $query->orderByLifecycle()->orderByDesc('updated_at')->orderByDesc('id'),
        };
    }
}
