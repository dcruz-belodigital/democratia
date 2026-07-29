<?php

declare(strict_types=1);

namespace App\Models;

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
#[Fillable(['name', 'email', 'password', 'locale', 'theme'])]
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

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function themePreference(): ThemePreference
    {
        return $this->theme ?? ThemePreference::System;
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
        return ! $this->polls()->exists() && ! $this->participants()->exists();
    }
}
