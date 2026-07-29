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
                'polls',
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
            'polls',
            'participants',
            'pollInvitations as invitations_count',
        ])->load([
            'polls' => fn (Builder $query) => $query->latest('updated_at')->limit(10),
        ]);
    }
}
