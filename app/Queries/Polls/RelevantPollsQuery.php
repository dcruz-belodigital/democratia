<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Actions\Polls\ReconcilePollStatus;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one collection the dashboard is built from.
 *
 * This replaced five fixed groups — drafts, awaiting options, awaiting vote,
 * active, completed. Each group ran its own capped query, so a reader with more
 * than five polls in a group could not reach the sixth, the same poll appeared in
 * two groups at once, and there was no way to ask a question that crossed groups
 * ("everything closing this week"). One filtered, sorted, paginated collection
 * answers all of those and is a shorter page.
 *
 * "Relevant" means owned, invited to, or taken part in — see
 * PollCardQuery::accessibleTo for why discoverable public polls are excluded.
 */
final class RelevantPollsQuery
{
    public function __construct(
        private readonly PollCardQuery $cards,
        private readonly ReconcilePollStatus $reconcile,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginate(User $user, PollFilters $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->cards->accessibleTo($user)
            // One extra `exists` per row rather than a second query or a loaded
            // relation, so the card can draw its pin state without an N+1.
            ->withExists([
                'pins as is_pinned' => fn (Builder $pins) => $pins->where('user_id', $user->getKey()),
            ]);

        /*
         * Pinned first, then whatever the reader chose.
         *
         * Added *before* the filters, because `PollFilters::applyTo` ends by applying
         * the sort and the first `orderBy` wins. So this is the primary ordering and the
         * chosen sort becomes the tiebreak within each group — pinned polls stay at the
         * top and are still sorted sensibly among themselves.
         *
         * Note this is an ordering, not a filter: a pinned poll that does not match the
         * current filters is *not* shown. Pinning says "keep this near the top of what I
         * am looking at", not "always show me this" — a pin that overrode a filter would
         * make a filtered list quietly wrong.
         */
        $query->orderByDesc('is_pinned');

        $paginator = $filters
            ->applyTo($query, $user)
            ->paginate($perPage)
            ->withQueryString();

        // A dashboard is an access point, so any poll whose clock has moved on is
        // brought up to date before it is drawn. Only the current page is
        // reconciled: the rest are not being shown to anybody yet.
        $this->reconcile->handleMany(new Collection($paginator->items()));

        return $paginator;
    }

    /**
     * How many polls are waiting on this reader, for the dashboard's summary. Runs
     * as its own count rather than reading the paginator, because the answer must
     * not change when the reader filters or pages the collection.
     */
    public function countNeedingAction(User $user): int
    {
        return $this->cards->accessibleTo($user)
            ->clone()
            ->whereNot('owner_id', $user->getKey())
            ->needingBallotFrom($user)
            ->count();
    }
}
