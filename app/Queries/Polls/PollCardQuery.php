<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * Builds the query behind every poll card and list.
 *
 * It deliberately selects no aggregate result data. Turnout counts are loaded
 * because a card may show them to an owner, but option totals are only ever
 * read by the published-results query.
 */
final class PollCardQuery
{
    /**
     * Polls this person may see: their own, plus polls they were invited to or
     * have taken part in. Other people's public polls are never listed — a
     * public poll is reached through its link, not through a directory.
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

    public function withCardData(Builder $query, User $user): Builder
    {
        return $query
            ->with('owner:id,name')
            ->withCount([
                'options',
                'ballots',
                'participants',
                'invitations as active_invitations_count' => fn (Builder $nested) => $nested->active(),
            ])
            ->withExists([
                'participants as viewer_has_joined' => fn (Builder $nested) => $nested->whereBelongsTo($user),
                'participants as viewer_has_voted' => fn (Builder $nested) => $nested
                    ->whereBelongsTo($user)
                    ->whereHas('ballot'),
            ])
            ->latest('updated_at');
    }
}
