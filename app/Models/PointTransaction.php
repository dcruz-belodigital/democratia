<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PointRule;
use Carbon\CarbonImmutable;
use Database\Factories\PointTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One line in the points ledger, and the source of truth for every balance.
 *
 * The table is append-only. An award that stops being valid is undone by writing
 * a second row with the negated amount and `reversal_of_id` pointing at the
 * original, so a balance is always the sum of its history and that history can
 * always be explained. Nothing in the application updates or deletes a row here;
 * `users.points_balance` is a cache of this table, rebuildable at any time with
 * `php artisan points:rebuild-balances`.
 *
 * `$guarded` is deliberately everything: rows are written by AwardPoints and
 * ReversePointTransaction alone, never from request input.
 */
class PointTransaction extends Model
{
    /** @use HasFactory<PointTransactionFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rule' => PointRule::class,
            'points' => 'integer',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The poll, option or ballot this award is about. Null for rules that concern
     * the account itself, such as a completed profile.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<self, $this> */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    /**
     * The rows that cancel this award. At most one in practice, because a reversal
     * derives its idempotency key from what it cancels.
     *
     * @return HasMany<self, $this>
     */
    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    public function isReversal(): bool
    {
        return $this->reversal_of_id !== null;
    }

    /**
     * Composes the key that makes an award idempotent.
     *
     * The shape is `rule:subject:user`. Because the column is unique, a replayed
     * event, a retried queue job or a repeated scheduler run collides with the row
     * it already wrote instead of crediting twice — and the collision is detected
     * by the database, not by a prior SELECT, so two concurrent awards cannot both
     * pass a check and then both insert.
     */
    public static function keyFor(PointRule $rule, User $user, ?Model $subject = null): string
    {
        $subjectKey = $subject === null
            ? 'account'
            : $subject->getMorphClass().':'.$subject->getKey();

        return $rule->value.':'.$subjectKey.':'.$user->getKey();
    }

    #[Scope]
    protected function awardedOn(Builder $query, CarbonImmutable $day): Builder
    {
        return $query->whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()]);
    }

    #[Scope]
    protected function forRules(Builder $query, PointRule ...$rules): Builder
    {
        return $query->whereIn('rule', array_map(fn (PointRule $rule): string => $rule->value, $rules));
    }

    /**
     * Awards only, excluding the reversals that cancel them. Used where the
     * question is "was this ever awarded", not "what is the balance".
     */
    #[Scope]
    protected function awards(Builder $query): Builder
    {
        return $query->whereNull('reversal_of_id');
    }
}
