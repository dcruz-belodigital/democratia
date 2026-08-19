<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PollOptionStatus;
use Database\Factories\PollOptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * `submitted_by_name` is absent from the fillable list on purpose. Attribution is
 * derived from `submitted_by_user_id`; the column survives only to name options
 * contributed before participation required an account. See submitterName().
 *
 * `status` and the review columns are absent for a different reason: they are the
 * owner's decision about the option, never the submitter's, so they are written
 * only by AddPollOption and by the two review actions.
 */
#[Fillable(['subject', 'description', 'position'])]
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
            'status' => PollOptionStatus::class,
            'reviewed_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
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

    /**
     * The options people may actually vote on.
     */
    #[Scope]
    protected function approved(Builder $query): Builder
    {
        return $query->where('status', PollOptionStatus::Approved->value);
    }

    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', PollOptionStatus::Pending->value);
    }

    /**
     * Everything still in the running: approved, or waiting to be looked at.
     *
     * This is the set the duplicate check and the maximum-options cap measure. A
     * rejected suggestion should neither hold one of the poll's hundred slots nor
     * stop somebody proposing the same thing better.
     */
    #[Scope]
    protected function notRejected(Builder $query): Builder
    {
        return $query->whereNot('status', PollOptionStatus::Rejected->value);
    }

    /**
     * The options this participant may see: everything approved, plus whatever
     * they suggested themselves, whatever became of it.
     *
     * Somebody who has just proposed something must be able to see that it arrived
     * — a form that swallows a suggestion looks broken — and if it was turned down
     * they are owed the answer rather than a list it silently never joined.
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?Participant $participant): Builder
    {
        return $query->where(function (Builder $query) use ($participant): void {
            $query->approved();

            if ($participant !== null) {
                $query->orWhere('participant_id', $participant->getKey());
            }
        });
    }

    public function isApproved(): bool
    {
        return $this->status->isApproved();
    }

    public function wasSubmittedBy(?Participant $participant): bool
    {
        return $participant !== null
            && $this->participant_id !== null
            && $this->participant_id === $participant->getKey();
    }

    /**
     * The name to credit this option to, or null when there is nobody to credit.
     *
     * The linked account wins, so renaming a profile updates every option that
     * account ever contributed. `submitted_by_name` is only consulted for options
     * submitted before participation required an account: for those the snapshot
     * is the sole record of who suggested it, which is why the column survives
     * rather than being dropped.
     *
     * Callers must still honour the poll's `show_option_submitter_names` setting;
     * this method answers "who", not "may this be shown".
     */
    public function submitterName(): ?string
    {
        if ($this->submitted_by_user_id !== null) {
            $name = $this->relationLoaded('submittedByUser')
                ? $this->submittedByUser?->name
                : $this->submittedByUser()->value('name');

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        $snapshot = (string) ($this->submitted_by_name ?? '');

        return $snapshot === '' ? null : $snapshot;
    }
}
