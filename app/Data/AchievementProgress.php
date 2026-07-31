<?php

declare(strict_types=1);

namespace App\Data;

use App\Achievements\AchievementDefinition;
use Carbon\CarbonImmutable;

/**
 * One achievement as it stands for one account.
 *
 * The five states a node can be in are derived here rather than in the template, so
 * the page cannot invent a sixth:
 *
 *   unlocked      — earned, with a date
 *   in progress   — some progress towards a cumulative target
 *   available     — prerequisites met, nothing done yet
 *   locked        — prerequisites not yet met
 *   hidden        — exists, but what it requires is not revealed
 *
 * Hidden is a presentation state layered over the others: a hidden achievement that
 * has been unlocked reveals itself completely, because there is no longer anything to
 * spoil.
 */
final readonly class AchievementProgress
{
    public function __construct(
        public AchievementDefinition $achievement,
        public int $progress,
        public ?CarbonImmutable $unlockedAt,
        public bool $prerequisitesMet,
    ) {}

    public function isUnlocked(): bool
    {
        return $this->unlockedAt !== null;
    }

    public function isInProgress(): bool
    {
        return ! $this->isUnlocked() && $this->progress > 0;
    }

    public function isLocked(): bool
    {
        return ! $this->isUnlocked() && ! $this->prerequisitesMet;
    }

    /**
     * Whether the details should be withheld. A hidden achievement stays hidden only
     * until it is earned.
     */
    public function isConcealed(): bool
    {
        return $this->achievement->isHidden && ! $this->isUnlocked();
    }

    public function name(): string
    {
        return $this->isConcealed() ? __('achievements.hidden.name') : $this->achievement->name();
    }

    public function description(): string
    {
        return $this->isConcealed() ? __('achievements.hidden.description') : $this->achievement->description();
    }

    public function icon(): string
    {
        return $this->isConcealed() ? 'lock' : $this->achievement->icon;
    }

    /**
     * Progress as a percentage, for the bar. Only meaningful for cumulative
     * achievements — a one-shot achievement is either done or not.
     */
    public function percentage(): int
    {
        if ($this->achievement->target <= 1) {
            return $this->isUnlocked() ? 100 : 0;
        }

        return (int) round((min($this->progress, $this->achievement->target) / $this->achievement->target) * 100);
    }

    public function showsProgressBar(): bool
    {
        return $this->achievement->isCumulative() && ! $this->isConcealed() && ! $this->isUnlocked();
    }

    /**
     * The state name used for the visible label and the test hooks, so "how does this
     * node read" has exactly one answer.
     */
    public function state(): string
    {
        return match (true) {
            $this->isUnlocked() => 'unlocked',
            $this->isLocked() => 'locked',
            $this->isInProgress() => 'in_progress',
            default => 'available',
        };
    }

    public function stateLabel(): string
    {
        return __('achievements.states.'.$this->state());
    }
}
