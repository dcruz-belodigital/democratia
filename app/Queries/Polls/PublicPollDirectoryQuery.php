<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Actions\Polls\ReconcilePollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The public poll directory: what anybody, signed in or not, may browse.
 *
 * The whole security surface of this page is the `publiclyListed` scope, so it is
 * applied first and unconditionally, before any filter the reader supplied. A
 * private poll cannot be reached from here by guessing a filter value, by paging
 * past the end, or by searching for its title, because it was never in the result
 * set to begin with — and the totals and counts this page reports are counts of
 * that same already-narrowed set.
 */
final class PublicPollDirectoryQuery
{
    public function __construct(
        private readonly PollCardQuery $cards,
        private readonly ReconcilePollStatus $reconcile,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginate(PollFilters $filters, ?User $viewer = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->cards->withCardData(Poll::query()->publiclyListed(), $viewer);

        /*
         * The viewer is passed so a signed-in reader's own participation shows on
         * the cards, but not to `applyTo`: the reader-specific filters belong to a
         * personal collection, and offering them here would let a signed-out
         * visitor's URL differ in meaning from a signed-in one's.
         *
         * The archive scope is forced back to its default for a stronger reason. It
         * is not reader-specific, so it *would* apply here — and `?archive=archived`
         * on a page anybody can reach is a visitor asking this query to show polls
         * their owners put away. `publiclyListed()` does not exclude them; the
         * model's scope does, and that is exactly what this filter would lift.
         */
        $paginator = $filters
            ->onlyCurrent()
            ->applyTo($query)
            ->paginate($perPage)
            ->withQueryString();

        $this->reconcile->handleMany(new Collection($paginator->items()));

        return $paginator;
    }
}
