<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BallotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ballot extends Model
{
    /** @use HasFactory<BallotFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Poll, $this> */
    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /** @return HasMany<BallotPreference, $this> */
    public function preferences(): HasMany
    {
        return $this->hasMany(BallotPreference::class)->orderBy('rank');
    }

    /** @return HasMany<BallotSelection, $this> */
    public function selections(): HasMany
    {
        return $this->hasMany(BallotSelection::class);
    }
}
