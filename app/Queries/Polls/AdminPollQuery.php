<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Every poll on the platform, for administrators.
 *
 * This lives behind `/admin` rather than as a scope on a personal collection.
 * When it was a query-string scope on the dashboard, the difference between "my
 * polls" and "all polls" was a URL parameter that had to be re-authorized inside
 * the query — a check that was easy to write and easy to forget. As its own route
 * it is gated by the `admin` middleware and a policy on the controller, and no
 * parameter can widen the personal collection any more.
 */
final class AdminPollQuery
{
    public function __construct(private readonly PollCardQuery $cards) {}

    /**
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginate(PollFilters $filters, User $administrator, int $perPage = 20): LengthAwarePaginator
    {
        return $filters
            ->applyTo($this->cards->withCardData(Poll::query(), $administrator), $administrator)
            ->paginate($perPage)
            ->withQueryString();
    }
}
