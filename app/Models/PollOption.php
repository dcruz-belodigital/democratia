<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PollOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['subject', 'description', 'submitted_by_name', 'position'])]
class PollOption extends Model
{
    /** @use HasFactory<PollOptionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /**
     * Folds case, accents and whitespace so "The  Blue   Door" and
     * "the blue door" are recognised as the same suggestion.
     */
    public static function normalizeSubject(string $subject): string
    {
        return Str::of($subject)->squish()->ascii()->lower()->toString();
    }

    /** @return BelongsTo<Poll, $this> */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /** @return BelongsTo<User, $this> */
    public function submittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /** @return HasMany<BallotPreference, $this> */
    public function ballotPreferences(): HasMany
    {
        return $this->hasMany(BallotPreference::class);
    }

    /** @return HasMany<BallotSelection, $this> */
    public function ballotSelections(): HasMany
    {
        return $this->hasMany(BallotSelection::class);
    }

    public function wasSubmittedBy(?Participant $participant): bool
    {
        return $participant !== null
            && $this->participant_id !== null
            && $this->participant_id === $participant->getKey();
    }
}
