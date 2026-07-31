<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One claimed daily reward.
 *
 * An immutable audit record: written once by ClaimDailyReward and never updated. The
 * streak is derivable from these rows alone, which is what makes the cached copy on
 * the account safe to rebuild.
 */
class DailyRewardClaim extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // A local calendar date, not an instant. See the migration for why.
            'claim_date' => 'date',
            'streak_day' => 'integer',
            'cycle_day' => 'integer',
            'points' => 'integer',
            'claimed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PointTransaction, $this> */
    public function pointTransaction(): BelongsTo
    {
        return $this->belongsTo(PointTransaction::class);
    }
}
