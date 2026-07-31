<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Enums\PollParticipationState;
use App\Enums\PollRole;
use App\Enums\PollSort;
use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;

/**
 * The filter and sort state behind a poll collection, read from a query string.
 *
 * Two things make this worth a class rather than a handful of `request()` calls.
 * It parses once into typed values, so an unrecognised `status=nonsense` becomes
 * null here and cannot reach SQL. And it can describe itself back to the view —
 * `chips()` and `toQuery()` — so the active-filter summary, the "clear" link and
 * the paginator's links are all generated from the same parsed state rather than
 * from three separate readings of the URL.
 *
 * Filters that depend on the reader (role, participation) need a viewer and are
 * skipped when there is none, which is what lets the public directory reuse this
 * unchanged.
 */
final readonly class PollFilters
{
    public function __construct(
        public ?PollStatus $status = null,
        public ?PollVisibility $visibility = null,
        public ?VotingMethod $method = null,
        public ?PollRole $role = null,
        public ?PollParticipationState $participation = null,
        public ?string $term = null,
        public PollSort $sort = PollSort::RecentlyUpdated,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromRequest(array $input): self
    {
        $term = is_string($input['term'] ?? null) ? trim($input['term']) : '';

        return new self(
            status: PollStatus::tryFrom((string) ($input['status'] ?? '')),
            visibility: PollVisibility::tryFrom((string) ($input['visibility'] ?? '')),
            method: VotingMethod::tryFrom((string) ($input['method'] ?? '')),
            role: PollRole::tryFromRequest($input['role'] ?? null),
            participation: PollParticipationState::tryFromRequest($input['participation'] ?? null),
            term: $term === '' ? null : mb_substr($term, 0, 160),
            sort: PollSort::fromRequest($input['sort'] ?? null),
        );
    }

    /**
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    public function applyTo(Builder $query, ?User $viewer = null): Builder
    {
        if ($this->status !== null) {
            $query->where('status', $this->status->value);
        }

        if ($this->visibility !== null) {
            $query->where('visibility', $this->visibility->value);
        }

        if ($this->method !== null) {
            $query->where('voting_method', $this->method->value);
        }

        if ($this->term !== null) {
            $term = mb_strtolower($this->term);

            $query->whereRaw('LOWER(title) LIKE ?', ['%'.$term.'%']);
        }

        if ($viewer !== null) {
            $this->applyRole($query, $viewer);
            $this->applyParticipation($query, $viewer);
        }

        return $this->sort->applyTo($query);
    }

    public function isEmpty(): bool
    {
        return $this->status === null
            && $this->visibility === null
            && $this->method === null
            && $this->role === null
            && $this->participation === null
            && $this->term === null;
    }

    /**
     * The active filters as label/value pairs plus the query string that removes
     * each one, so the summary above a collection can offer to drop them
     * individually without the view knowing how any filter is spelled.
     *
     * @return array<int, array{key: string, label: string, value: string, without: array<string, string>}>
     */
    public function chips(): array
    {
        $chips = [];

        foreach ([
            ['status', __('common.filters.status'), $this->status?->label()],
            ['visibility', __('common.filters.visibility'), $this->visibility?->label()],
            ['method', __('common.filters.method'), $this->method?->label()],
            ['role', __('common.filters.role'), $this->role?->label()],
            ['participation', __('common.filters.participation'), $this->participation?->label()],
            ['term', __('common.filters.search'), $this->term],
        ] as [$key, $label, $value]) {
            if ($value === null) {
                continue;
            }

            $chips[] = [
                'key' => $key,
                'label' => $label,
                'value' => $value,
                'without' => $this->toQuery([$key => null]),
            ];
        }

        return $chips;
    }

    /**
     * This state as query-string parameters, so a link can carry the collection
     * forward while changing one thing about it.
     *
     * @param  array<string, string|null>  $overrides  a null value drops the key
     * @return array<string, string>
     */
    public function toQuery(array $overrides = []): array
    {
        $query = array_filter([
            'status' => $this->status?->value,
            'visibility' => $this->visibility?->value,
            'method' => $this->method?->value,
            'role' => $this->role?->value,
            'participation' => $this->participation?->value,
            'term' => $this->term,
            'sort' => $this->sort === PollSort::default() ? null : $this->sort->value,
        ], fn (?string $value): bool => $value !== null && $value !== '');

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($query[$key]);

                continue;
            }

            $query[$key] = $value;
        }

        return $query;
    }

    /**
     * @param  Builder<Poll>  $query
     */
    private function applyRole(Builder $query, User $viewer): void
    {
        match ($this->role) {
            PollRole::Owner => $query->ownedBy($viewer),
            PollRole::Invited => $query->invitationAccessibleBy($viewer),
            PollRole::Participant => $query->participatedInBy($viewer),
            null => null,
        };
    }

    /**
     * @param  Builder<Poll>  $query
     */
    private function applyParticipation(Builder $query, User $viewer): void
    {
        match ($this->participation) {
            PollParticipationState::NeedsVote => $query
                ->where('status', PollStatus::Voting->value)
                ->whereDoesntHave('participants', fn (Builder $nested) => $nested
                    ->whereBelongsTo($viewer)
                    ->whereHas('ballot')),
            PollParticipationState::Voted => $query
                ->whereHas('participants', fn (Builder $nested) => $nested
                    ->whereBelongsTo($viewer)
                    ->whereHas('ballot')),
            PollParticipationState::NotStarted => $query
                ->whereDoesntHave('participants', fn (Builder $nested) => $nested->whereBelongsTo($viewer)),
            PollParticipationState::Completed => $query->whereIn('status', [
                PollStatus::Closed->value,
                PollStatus::ResultsPublished->value,
            ]),
            null => null,
        };
    }
}
