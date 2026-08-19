<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\PollSchedule;
use App\Enums\PollInvitationStatus;
use App\Enums\PollOptionMode;
use App\Enums\PollOptionStatus;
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
use Illuminate\Database\Eloquent\SoftDeletes;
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
    'require_option_approval',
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
     * Archiving is this model's soft delete.
     *
     * Read `$poll->delete()` on this class as **archive**, not destroy. That is a
     * different meaning from `$option->delete()`, `$ballot->delete()` and
     * `$pin->delete()` elsewhere in the application, which all remove a row for
     * good, and it is the one thing about this model worth knowing before editing
     * it. Destroying a poll outright is `PurgePoll`, which is admin-only and has to
     * walk the children in a specific order.
     *
     * Pointing the trait at `archived_at` keeps the schema in the vocabulary the
     * rest of the lifecycle uses, and the global scope it installs is what keeps
     * archived polls out of every list, every route binding and the scheduler
     * without a single query having to remember to ask.
     */
    use SoftDeletes;

    public const DELETED_AT = 'archived_at';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PollStatus::Draft->value,
        'is_discoverable' => false,
        'require_option_approval' => false,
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
            'require_option_approval' => 'boolean',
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
            'archived_at' => 'datetime',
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

    /**
     * Every option ever suggested for this poll, whatever became of it.
     *
     * This is the record, not the ballot. It includes options still waiting to be
     * reviewed and options the owner turned down, because an owner moderating
     * suggestions needs to see what they are moderating and because a suggestion
     * that was refused still happened. What people may vote on is
     * `approvedOptions()`.
     *
     * @return HasMany<PollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The options a ballot may refer to and a result may contain.
     *
     * Identical to `options()` for every poll that does not moderate suggestions,
     * which is every poll by default. Where the two differ, this is the one that
     * decides anything: what the ballot screen offers, what the ballot rules
     * accept, what the scorers see, and whether there is enough to vote on at all.
     *
     * @return HasMany<PollOption, $this>
     */
    public function approvedOptions(): HasMany
    {
        return $this->options()->where('status', PollOptionStatus::Approved->value);
    }

    /**
     * Suggestions waiting for the owner to look at them.
     *
     * @return HasMany<PollOption, $this>
     */
    public function pendingOptions(): HasMany
    {
        return $this->options()->where('status', PollOptionStatus::Pending->value);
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
     * Whether there is enough to vote on.
     *
     * Counts only options people may actually vote for, so a poll whose
     * suggestions are all still awaiting review cannot start voting on nothing.
     *
     * Relies on `withCount('approvedOptions')` when available so lists stay free of
     * N+1 queries, and falls back to a direct count for single polls. Reading a
     * differently named attribute from the unfiltered `options_count` is
     * deliberate: a caller that eager-loaded the wrong one gets one extra query
     * rather than the wrong answer.
     */
    public function hasEnoughOptionsToVote(): bool
    {
        $count = $this->approved_options_count ?? $this->approvedOptions()->count();

        return (int) $count >= $this->minimumOptions();
    }

    /**
     * Eager-loads the count `hasEnoughOptionsToVote()` reads.
     *
     * A scope rather than a bare `withCount`, so the alias string is written once
     * in the application. A caller that spelled it itself and got it slightly wrong
     * would load a count nothing consults, and the poll would answer from a query
     * instead — quietly, one per row.
     *
     * @param  Builder<Poll>  $query
     * @return Builder<Poll>
     */
    #[Scope]
    protected function withApprovedOptionsCount(Builder $query): Builder
    {
        return $query->withCount(['approvedOptions as approved_options_count']);
    }

    /**
     * Loads the approved-option count if the caller has not already provided it.
     *
     * The three actions that reconcile a poll's phase each need this and each used
     * to inline the same guarded `loadCount`. Naming it once means the alias string
     * appears in exactly one place in the application, which is what stops a caller
     * eager-loading a count under a name `hasEnoughOptionsToVote()` does not read.
     */
    public function ensureApprovedOptionsCount(): void
    {
        if (! array_key_exists('approved_options_count', $this->getAttributes())) {
            $this->loadCount(['approvedOptions as approved_options_count']);
        }
    }

    /**
     * Whether suggestions from participants wait for the owner before they count.
     *
     * Meaningful only where participants may suggest anything at all, and the
     * configuration refuses to store it otherwise — but asking both questions here
     * means no caller has to remember that.
     */
    public function moderatesParticipantOptions(): bool
    {
        return $this->require_option_approval && $this->option_mode->isOpenToParticipants();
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
