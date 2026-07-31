<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\PollSchedule;
use App\Enums\PollInvitationStatus;
use App\Enums\PollOptionMode;
use App\Enums\PollStatus;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use Carbon\CarbonImmutable;
use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * `public_id`, `status` and the notification timestamps are deliberately absent
 * from the fillable list: they are only ever written by their own actions.
 */
#[Fillable([
    'title',
    'description',
    'instructions',
    'visibility',
    'is_discoverable',
    'option_mode',
    'voting_method',
    'approval_selection_limit',
    'max_participants',
    'timezone',
    'options_open_at',
    'options_close_at',
    'voting_open_at',
    'voting_close_at',
    'publish_results_automatically',
    'allow_ballot_edits',
    'allow_participant_option_edits',
    'show_option_submitter_names',
    'anonymous_results',
])]
class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PollStatus::Draft->value,
        'is_discoverable' => false,
        'publish_results_automatically' => true,
        'allow_ballot_edits' => true,
        'allow_participant_option_edits' => true,
        'show_option_submitter_names' => true,
        'anonymous_results' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => PollVisibility::class,
            'is_discoverable' => 'boolean',
            'status' => PollStatus::class,
            'option_mode' => PollOptionMode::class,
            'voting_method' => VotingMethod::class,
            'approval_selection_limit' => 'integer',
            'max_participants' => 'integer',
            'options_open_at' => 'datetime',
            'options_close_at' => 'datetime',
            'voting_open_at' => 'datetime',
            'voting_close_at' => 'datetime',
            'publish_results_automatically' => 'boolean',
            'allow_ballot_edits' => 'boolean',
            'allow_participant_option_edits' => 'boolean',
            'show_option_submitter_names' => 'boolean',
            'anonymous_results' => 'boolean',
            'published_at' => 'datetime',
            'results_published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'voting_opened_notified_at' => 'datetime',
            'voting_closing_soon_notified_at' => 'datetime',
            'results_published_notified_at' => 'datetime',
        ];
    }

    /**
     * A cryptographically secure, unguessable identifier for participant links.
     */
    public static function generatePublicId(): string
    {
        return Str::random((int) config('democratia.polls.public_id_length', 32));
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Pins on this poll, across every account. Read only as an existence check scoped
     * to one reader — see RelevantPollsQuery.
     *
     * @return HasMany<PollPin, $this>
     */
    public function pins(): HasMany
    {
        return $this->hasMany(PollPin::class);
    }

    /** @return HasMany<PollOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<PollInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(PollInvitation::class);
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return HasMany<Ballot, $this> */
    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    /** @return HasMany<PollActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(PollActivityLog::class);
    }

    public function schedule(): PollSchedule
    {
        return new PollSchedule(
            CarbonImmutable::instance($this->options_open_at),
            CarbonImmutable::instance($this->options_close_at),
            CarbonImmutable::instance($this->voting_open_at),
            CarbonImmutable::instance($this->voting_close_at),
        );
    }

    public function isPublic(): bool
    {
        return $this->visibility->isPublic();
    }

    /**
     * Whether this poll may appear in the public directory. Visibility alone is
     * not enough: a public poll is readable by anyone holding its link, but it is
     * advertised only if its owner asked for that.
     */
    public function isPubliclyListed(): bool
    {
        return $this->is_discoverable
            && $this->isPublic()
            && in_array($this->status->value, PollStatus::participantVisibleValues(), true);
    }

    public function isPrivate(): bool
    {
        return $this->visibility->isPrivate();
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->getKey() === $this->owner_id;
    }

    public function acceptsOptionsAt(?CarbonImmutable $at = null): bool
    {
        $at ??= CarbonImmutable::now();

        return $this->status->acceptsOptions()
            && $at->greaterThanOrEqualTo($this->options_open_at)
            && $at->lessThan($this->options_close_at);
    }

    public function acceptsVotesAt(?CarbonImmutable $at = null): bool
    {
        $at ??= CarbonImmutable::now();

        return $this->status->acceptsBallots()
            && $at->greaterThanOrEqualTo($this->voting_open_at)
            && $at->lessThan($this->voting_close_at);
    }

    public function hasPublishedResults(): bool
    {
        return $this->status->hasPublishedResults();
    }

    public function minimumOptions(): int
    {
        return (int) config('democratia.polls.minimum_options', 2);
    }

    /**
     * Relies on `withCount('options')` when available so lists stay free of
     * N+1 queries, and falls back to a direct count for single polls.
     */
    public function hasEnoughOptionsToVote(): bool
    {
        $count = $this->options_count ?? $this->options()->count();

        return (int) $count >= $this->minimumOptions();
    }

    /**
     * Participants may add options only when the poll is configured for it.
     */
    public function acceptsParticipantOptionsAt(?CarbonImmutable $at = null): bool
    {
        return $this->option_mode->isOpenToParticipants() && $this->acceptsOptionsAt($at);
    }

    /**
     * Uses the eager-loaded invitations when the caller provided them, so poll
     * lists can authorize many polls without a query each.
     */
    public function hasActiveInvitationFor(User $user): bool
    {
        if ($this->relationLoaded('invitations')) {
            return $this->invitations
                ->contains(fn (PollInvitation $invitation): bool => $invitation->user_id === $user->getKey()
                    && $invitation->grantsAccess());
        }

        return $this->invitations()->whereBelongsTo($user)->active()->exists();
    }

    public function isAtParticipantCapacity(): bool
    {
        if ($this->max_participants === null) {
            return false;
        }

        $count = $this->participants_count ?? $this->participants()->count();

        return (int) $count >= $this->max_participants;
    }

    /**
     * Atomically records that the "voting has opened" notification has been
     * dispatched. Returns false if another process claimed it first, which is
     * what makes repeated scheduler runs safe.
     */
    public function claimVotingOpenedNotification(): bool
    {
        return $this->claimNotification('voting_opened_notified_at');
    }

    public function claimVotingClosingSoonNotification(): bool
    {
        return $this->claimNotification('voting_closing_soon_notified_at');
    }

    public function claimResultsPublishedNotification(): bool
    {
        return $this->claimNotification('results_published_notified_at');
    }

    private function claimNotification(string $column): bool
    {
        $now = CarbonImmutable::now();

        $claimed = static::query()
            ->whereKey($this->getKey())
            ->whereNull($column)
            ->update([$column => $now]) === 1;

        if ($claimed) {
            $this->setAttribute($column, $now);
            $this->syncOriginalAttribute($column);
        }

        return $claimed;
    }

    #[Scope]
    protected function ownedBy(Builder $query, User $user): Builder
    {
        return $query->whereBelongsTo($user, 'owner');
    }

    /**
     * The polls the public directory may list.
     *
     * All three conditions are required and none of them implies another. Public
     * visibility says anyone holding the link may read the poll; discoverable says
     * the owner asked for it to be advertised; and a draft is nobody's business but
     * its owner's even once both of the others are true.
     */
    #[Scope]
    protected function publiclyListed(Builder $query): Builder
    {
        return $query->where('is_discoverable', true)
            ->where('visibility', PollVisibility::Public->value)
            ->participantVisible();
    }

    /**
     * Orders by the deadline that currently matters, which is not one column: a
     * poll collecting options is waiting on its collection close, everything else
     * is measured against the close of voting.
     *
     * Written as one expression rather than a PHP sort so it composes with
     * pagination — sorting a single page would order that page, not the list.
     */
    #[Scope]
    protected function orderByRelevantDeadline(Builder $query, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return $query->orderByRaw(
            "CASE WHEN status = ? THEN options_close_at ELSE voting_close_at END {$direction}",
            [PollStatus::CollectingOptions->value],
        );
    }

    /**
     * Orders by where a poll sits in its lifecycle rather than by the alphabetical
     * accident of its stored status, so "collecting options" precedes "voting".
     */
    #[Scope]
    protected function orderByLifecycle(Builder $query): Builder
    {
        $order = [
            PollStatus::Voting,
            PollStatus::CollectingOptions,
            PollStatus::Draft,
            PollStatus::Closed,
            PollStatus::ResultsPublished,
            PollStatus::Cancelled,
        ];

        $cases = [];
        $bindings = [];

        foreach ($order as $position => $status) {
            $cases[] = 'WHEN status = ? THEN '.$position;
            $bindings[] = $status->value;
        }

        return $query->orderByRaw('CASE '.implode(' ', $cases).' ELSE '.count($order).' END', $bindings);
    }

    #[Scope]
    protected function withStatus(Builder $query, PollStatus ...$statuses): Builder
    {
        return $query->whereIn('status', array_map(fn (PollStatus $status): string => $status->value, $statuses));
    }

    /**
     * Polls a participant may see: everything except other people's drafts.
     */
    #[Scope]
    protected function participantVisible(Builder $query): Builder
    {
        return $query->whereIn('status', PollStatus::participantVisibleValues());
    }

    #[Scope]
    protected function invitationAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->whereHas('invitations', function (Builder $query) use ($user): void {
            $query->whereBelongsTo($user)
                ->whereNot('status', PollInvitationStatus::Revoked->value);
        });
    }

    #[Scope]
    protected function participatedInBy(Builder $query, User $user): Builder
    {
        return $query->whereHas('participants', fn (Builder $query) => $query->whereBelongsTo($user));
    }

    /**
     * Polls that are open for voting and have no ballot from this person yet: the
     * only state that represents an outstanding request of them.
     */
    #[Scope]
    protected function needingBallotFrom(Builder $query, User $user): Builder
    {
        return $query->where('status', PollStatus::Voting->value)
            ->whereDoesntHave('participants', fn (Builder $nested) => $nested
                ->whereBelongsTo($user)
                ->whereHas('ballot'));
    }

    /**
     * Polls whose stored status may be behind their schedule. Used by the
     * scheduler to avoid scanning polls that cannot possibly have moved.
     */
    #[Scope]
    protected function possiblyDueForTransition(Builder $query, CarbonImmutable $at): Builder
    {
        return $query->where(function (Builder $query) use ($at): void {
            $query->where(function (Builder $query) use ($at): void {
                $query->where('status', PollStatus::CollectingOptions->value)
                    ->where('voting_open_at', '<=', $at);
            })->orWhere(function (Builder $query) use ($at): void {
                $query->where('status', PollStatus::Voting->value)
                    ->where('voting_close_at', '<=', $at);
            })->orWhere(function (Builder $query): void {
                $query->where('status', PollStatus::Closed->value)
                    ->where('publish_results_automatically', true);
            });
        });
    }
}
