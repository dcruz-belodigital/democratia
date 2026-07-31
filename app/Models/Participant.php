<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A participant is the single identity every voting rule is written against.
 *
 * Every participant created today belongs to a `User`. Rows written before
 * participation required an account instead carry `guest_token_hash`, the SHA-256
 * of a browser cookie whose plaintext no longer exists anywhere. Those rows are
 * read-only history: their ballots still count, `displayName()` still names them,
 * and `isLegacyGuest()` is how the interface tells the two apart. Nothing in the
 * application can create another one — see ResolveParticipant.
 */
#[Hidden(['guest_token_hash'])]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Poll, $this> */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<Ballot, $this> */
    public function ballot(): HasOne
    {
        return $this->hasOne(Ballot::class);
    }

    /** @return HasMany<PollOption, $this> */
    public function submittedOptions(): HasMany
    {
        return $this->hasMany(PollOption::class);
    }

    /**
     * Whether this record predates the account requirement. Kept because results
     * that name their voters should not present a historical anonymous browser as
     * though it were a member of the platform.
     */
    public function isLegacyGuest(): bool
    {
        return $this->user_id === null;
    }

    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * The name to show for this participant. The linked account is preferred so a
     * renamed profile is reflected everywhere; the stored value is a fallback for
     * legacy guest rows, which have no account to read a name from.
     */
    public function displayName(): string
    {
        if ($this->user_id !== null && $this->relationLoaded('user') && $this->user !== null) {
            return $this->user->name;
        }

        return (string) $this->display_name;
    }

    public function hasSubmittedBallot(): bool
    {
        return $this->relationLoaded('ballot')
            ? $this->ballot !== null
            : $this->ballot()->exists();
    }
}
