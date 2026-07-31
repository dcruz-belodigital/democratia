<?php

declare(strict_types=1);

namespace App\Achievements;

use App\Enums\AchievementCategory;

/**
 * One achievement, defined in code.
 *
 * **Why code and not database rows.** An achievement is a rule, and a rule needs
 * reviewing, testing and translating. Kept in the registry, a new achievement
 * arrives as a diff somebody reads; kept in a table, it arrives as an INSERT nobody
 * saw. The brief is also explicit that administrators must not be able to write
 * executable unlock logic into the database — with definitions in code there is
 * nothing to execute, because the *evaluation* lives in typed actions and the
 * definition holds only data.
 *
 * `key` is the one field that is part of the database contract: it is stored on every
 * `user_achievements` row and in every points ledger entry. Renaming a key rewrites
 * history and must not be done. Retiring an achievement means setting `isActive` to
 * false, which stops new unlocks while leaving existing ones intact.
 *
 * `target` is the count an achievement is reached at — ten ballots, five polls. A
 * target of 1 means "do this once", which is why the simple achievements need no
 * special case.
 */
final readonly class AchievementDefinition
{
    /**
     * @param  array<int, string>  $prerequisites  keys that must be unlocked first
     */
    public function __construct(
        public string $key,
        public AchievementCategory $category,
        public string $icon,
        public int $points,
        public int $target = 1,
        public array $prerequisites = [],
        public bool $isHidden = false,
        public bool $isActive = true,
        public int $sortOrder = 0,
    ) {}

    public function name(): string
    {
        return __('achievements.items.'.$this->key.'.name');
    }

    public function description(): string
    {
        return __('achievements.items.'.$this->key.'.description');
    }

    /**
     * Whether reaching this achievement is a matter of accumulating something, as
     * opposed to doing one thing once. Only the former shows a progress bar.
     */
    public function isCumulative(): bool
    {
        return $this->target > 1;
    }

    public function hasPrerequisites(): bool
    {
        return $this->prerequisites !== [];
    }
}
