<?php

declare(strict_types=1);

namespace App\Models;

use App\Achievements\AchievementDefinition;
use App\Achievements\AchievementRegistry;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An account's standing on one achievement.
 *
 * The row exists as soon as there is progress worth recording, so `unlocked_at`
 * distinguishes "working towards it" from "has it". Written only by the achievement
 * actions, which is why everything is guarded.
 */
class UserAchievement extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
            'target' => 'integer',
            'unlocked_at' => 'datetime',
            'metadata' => 'array',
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

    public function isUnlocked(): bool
    {
        return $this->unlocked_at !== null;
    }

    /**
     * The definition behind this row, or null if the achievement has since been
     * removed from the catalogue entirely. Removing rather than deactivating one is
     * discouraged, but history must still render if somebody does.
     */
    public function definition(): ?AchievementDefinition
    {
        return app(AchievementRegistry::class)->find($this->achievement_key);
    }

    #[Scope]
    protected function unlocked(Builder $query): Builder
    {
        return $query->whereNotNull('unlocked_at');
    }
}
