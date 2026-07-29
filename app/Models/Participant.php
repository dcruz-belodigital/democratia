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
 * A participant is the single identity every voting rule is written against, so
 * authenticated users and public guests share one domain model. Exactly one of
 * `user_id` or `guest_token_hash` is set.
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

    /**
     * The hash stored for a guest token. SHA-256 is appropriate here because the
     * input is 32 bytes of cryptographic randomness, not a low-entropy secret.
     */
    public static function hashGuestToken(string $token): string
    {
        return hash('sha256', $token);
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

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    public function hasSubmittedBallot(): bool
    {
        return $this->relationLoaded('ballot')
            ? $this->ballot !== null
            : $this->ballot()->exists();
    }
}
