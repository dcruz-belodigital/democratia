<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CollectionViewMode;
use App\Enums\PollInvitationStatus;
use App\Enums\ThemePreference;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * `role` is deliberately absent from the fillable list. Registration and profile
 * updates both pass validated arrays straight to the model, so an attacker who
 * adds `role=admin` to either form must not be able to escalate. The role is
 * changed only by ChangeUserRole, which authorizes first.
 */
#[Fillable(['name', 'email', 'password', 'locale', 'theme', 'poll_view_mode', 'show_in_rankings'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'role' => UserRole::Member->value,
        'theme' => ThemePreference::System->value,
        'poll_view_mode' => CollectionViewMode::Card->value,
        'show_in_rankings' => true,
        'points_balance' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'theme' => ThemePreference::class,
            'poll_view_mode' => CollectionViewMode::class,
            'show_in_rankings' => 'boolean',
            'points_balance' => 'integer',
        ];
    }

    /** @return HasMany<Poll, $this> */
    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class, 'owner_id');
    }

    /** @return HasMany<PollInvitation, $this> */
    public function pollInvitations(): HasMany
    {
        return $this->hasMany(PollInvitation::class);
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    /** @return HasMany<PollPin, $this> */
    public function pollPins(): HasMany
    {
        return $this->hasMany(PollPin::class);
    }

    /** @return HasMany<UserAchievement, $this> */
    public function achievements(): HasMany
    {
        return $this->hasMany(UserAchievement::class);
    }

    /** @return HasMany<DailyRewardClaim, $this> */
    public function dailyRewardClaims(): HasMany
    {
        return $this->hasMany(DailyRewardClaim::class);
    }

    /**
     * This account's points ledger. Authoritative: `points_balance` is a cache of
     * the sum of these rows.
     *
     * @return HasMany<PointTransaction, $this>
     */
    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /**
     * The cached total. Equal to the ledger's sum by construction — every award and
     * reversal moves both inside one transaction — and restatable from it with
     * `php artisan points:rebuild-balances`.
     */
    public function points(): int
    {
        return (int) ($this->points_balance ?? 0);
    }

    #[Scope]
    protected function matchingSearchTerm(Builder $query, string $term): Builder
    {
        $term = mb_strtolower(trim($term));

        return $query->where(function (Builder $query) use ($term): void {
            $query->whereRaw('LOWER(name) LIKE ?', ['%'.$term.'%'])
                ->orWhereRaw('LOWER(email) LIKE ?', [$term.'%']);
        });
    }

    /**
     * Invitations that still grant access, i.e. everything except revoked ones.
     */
    #[Scope]
    protected function invitedToPoll(Builder $query, int $pollId): Builder
    {
        return $query->whereHas('pollInvitations', function (Builder $query) use ($pollId): void {
            $query->where('poll_id', $pollId)
                ->whereNot('status', PollInvitationStatus::Revoked->value);
        });
    }

    #[Scope]
    protected function withRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role->value);
    }

    /**
     * Accounts that may appear on the public leaderboard.
     *
     * Applied by the ranking query before anything the reader supplied, so an
     * account that opted out cannot be surfaced by a search term, a period filter
     * or a page number — it was never in the result set.
     */
    #[Scope]
    protected function listedInRankings(Builder $query): Builder
    {
        return $query->where('show_in_rankings', true);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function themePreference(): ThemePreference
    {
        return $this->theme ?? ThemePreference::System;
    }

    public function pollViewMode(): CollectionViewMode
    {
        return $this->poll_view_mode ?? CollectionViewMode::default();
    }

    /**
     * Whether this account appears on the public leaderboard. Opting out hides
     * the row from everybody else; it never affects the points themselves, and
     * the account still sees its own standing.
     */
    public function appearsInRankings(): bool
    {
        return (bool) ($this->show_in_rankings ?? true);
    }

    public function role(): UserRole
    {
        return $this->role ?? UserRole::Member;
    }

    public function isAdmin(): bool
    {
        return $this->role()->isAdmin();
    }

    /**
     * Whether this account can be removed outright. An account that owns polls or
     * has taken part in one cannot: the database refuses it, because deleting it
     * would orphan a poll or destroy a ballot.
     */
    public function isDeletable(): bool
    {
        // Archived polls count. They are soft-deleted, so the default scope hides
        // them — but `polls.owner_id` is RESTRICT, so the database would refuse the
        // delete anyway and an admin would get a foreign-key error where this class
        // promises a domain one. UserPolicy::delete reads this too, so without
        // `withTrashed()` the admin page also offers a button that cannot work.
        return ! $this->polls()->withTrashed()->exists() && ! $this->participants()->exists();
    }
}
