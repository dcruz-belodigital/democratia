<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Builds the query behind every poll card and list row.
 *
 * It deliberately selects no aggregate result data. Turnout counts are loaded
 * because a card may show them to an owner, but option totals are only ever read
 * by the published-results query.
 *
 * It also deliberately applies no ordering. The sort belongs to the collection's
 * query-string state, and an ordering added here would quietly take precedence
 * over the reader's choice — see PollSort.
 */
final class PollCardQuery
{
    /**
     * The polls that concern this person: their own, plus polls they were invited
     * to or have taken part in.
     *
     * Other people's public polls are excluded even when discoverable. The public
     * directory is for browsing; a personal collection that filled up with every
     * advertised poll on the platform would stop being personal.
     *
     * @return Builder<Poll>
     */
    public function accessibleTo(User $user): Builder
    {
        return Poll::query()
            ->where(function (Builder $query) use ($user): void {
                $query->whereBelongsTo($user, 'owner')
                    ->orWhere(fn (Builder $nested) => $nested->participantVisible()->invitationAccessibleBy($user))
                    ->orWhere(fn (Builder $nested) => $nested->participantVisible()->participatedInBy($user));
            })
            ->tap(fn (Builder $query) => $this->withCardData($query, $user));
    }

    /**
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    public function withCardData(Builder $query, ?User $user = null): Builder
    {
        $query->with('owner:id,name')
            // The approved count, not the raw one: no card renders a number of
            // options, and this exists so the phase reconciliation these lists run
            // does not fire one COUNT per row.
            ->withApprovedOptionsCount()
            ->withCount([
                'ballots',
                'participants',
                'invitations as active_invitations_count' => fn (Builder $nested) => $nested->active(),
            ]);

        // A reader with no account has no participation to report, and asking for
        // it would add two correlated subqueries per row for a constant answer.
        if ($user !== null) {
            $query->withExists([
                'participants as viewer_has_joined' => fn (Builder $nested) => $nested->whereBelongsTo($user),
                'participants as viewer_has_voted' => fn (Builder $nested) => $nested
                    ->whereBelongsTo($user)
                    ->whereHas('ballot'),
            ]);
        }

        return $query;
    }
}
