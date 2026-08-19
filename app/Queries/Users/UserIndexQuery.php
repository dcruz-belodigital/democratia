<?php

declare(strict_types=1);

namespace App\Queries\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The account list behind the administration area.
 *
 * Counts are loaded with the page rather than per row, so the query count stays
 * flat however many accounts are listed.
 */
final class UserIndexQuery
{
    /**
     * @param  array{role?: string|null, verified?: string|null, term?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = User::query()
            ->withCount([
                // Archived polls are counted here, and this is the one screen where
                // that matters: the count sits beside a Delete button whose refusal
                // reads the same set. A "0 polls" account the platform refuses to
                // delete is a contradiction an administrator has to take on trust.
                'polls' => fn (Builder $polls) => $polls->withTrashed(),
                'participants',
                'pollInvitations as invitations_count',
            ])
            ->orderBy('name');

        if ($role = UserRole::tryFrom((string) ($filters['role'] ?? ''))) {
            $query->withRole($role);
        }

        match ($filters['verified'] ?? null) {
            'yes' => $query->whereNotNull('email_verified_at'),
            'no' => $query->whereNull('email_verified_at'),
            default => null,
        };

        if (is_string($filters['term'] ?? null) && trim($filters['term']) !== '') {
            $query->matchingSearchTerm($filters['term']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * A single account with everything the detail page shows.
     */
    public function detail(User $user): User
    {
        return $user->loadCount([
            'polls' => fn (Builder $polls) => $polls->withTrashed(),
            'participants',
            'pollInvitations as invitations_count',
        ])->load([
            // Archived polls included, and badged as such in the view: an admin
            // looking into an account needs to see everything it holds, which is
            // exactly the set that decides whether the account can be removed.
            'polls' => fn (Builder $query) => $query->withTrashed()->latest('updated_at')->limit(10),
        ]);
    }
}
