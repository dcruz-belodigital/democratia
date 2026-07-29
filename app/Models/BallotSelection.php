<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BallotSelection extends Model
{
    protected $guarded = ['id'];

    /** @return BelongsTo<Ballot, $this> */
    public function ballot(): BelongsTo
    {
        return $this->belongsTo(Ballot::class);
    }

    /** @return BelongsTo<PollOption, $this> */
    public function pollOption(): BelongsTo
    {
        return $this->belongsTo(PollOption::class);
    }
}
