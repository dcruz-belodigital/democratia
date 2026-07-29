<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

final class PollIndexQuery
{
    public const SCOPE_ALL = 'all';

    public function __construct(private readonly PollCardQuery $cards) {}

    /**
     * @param  array{scope?: string|null, status?: string|null, method?: string|null, visibility?: string|null, term?: string|null}  $filters
     * @return LengthAwarePaginator<int, Poll>
     */
    public function paginate(User $user, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->scoped($user, $filters['scope'] ?? null);

        if ($status = PollStatus::tryFrom((string) ($filters['status'] ?? ''))) {
            $query->where('status', $status->value);
        }

        if ($method = VotingMethod::tryFrom((string) ($filters['method'] ?? ''))) {
            $query->where('voting_method', $method->value);
        }

        if ($visibility = PollVisibility::tryFrom((string) ($filters['visibility'] ?? ''))) {
            $query->where('visibility', $visibility->value);
        }

        if (is_string($filters['term'] ?? null) && trim($filters['term']) !== '') {
            $term = mb_strtolower(trim($filters['term']));
            $query->whereRaw('LOWER(title) LIKE ?', ['%'.$term.'%']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * The "everything" scope lists every poll on the platform and is available to
     * administrators only. The scope name arriving in a query string is not
     * trusted: it is checked against the policy here, not merely hidden in the UI.
     */
    private function scoped(User $user, ?string $scope): Builder
    {
        if ($scope === self::SCOPE_ALL) {
            return Gate::forUser($user)->allows('viewAll', Poll::class)
                ? $this->cards->withCardData(Poll::query(), $user)
                : $this->cards->accessibleTo($user);
        }

        return match ($scope) {
            'owned' => $this->cards->withCardData(Poll::query()->ownedBy($user), $user),
            'invited' => $this->cards->withCardData(
                Poll::query()->participantVisible()->invitationAccessibleBy($user),
                $user,
            ),
            'participated' => $this->cards->withCardData(
                Poll::query()->participantVisible()->participatedInBy($user),
                $user,
            ),
            default => $this->cards->accessibleTo($user),
        };
    }
}
