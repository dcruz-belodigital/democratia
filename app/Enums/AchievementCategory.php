<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The groups the achievements page is organised into.
 *
 * Stored nowhere — an achievement's category comes from its definition in code, so
 * these values may be reordered or renamed freely. Only achievement *keys* are part
 * of the database contract.
 */
enum AchievementCategory: string
{
    case GettingStarted = 'getting_started';
    case Voting = 'voting';
    case PollCreation = 'poll_creation';
    case Ideas = 'ideas';
    case Community = 'community';
    case DailyRewards = 'daily_rewards';
    case Special = 'special';

    public function label(): string
    {
        return __('achievements.categories.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('achievements.categories.'.$this->value.'.description');
    }

    public function icon(): string
    {
        return match ($this) {
            self::GettingStarted => 'lock-open',
            self::Voting => 'vote',
            self::PollCreation => 'plus',
            self::Ideas => 'book',
            self::Community => 'user',
            self::DailyRewards => 'flame',
            self::Special => 'trophy',
        };
    }

    /**
     * Categories in the order the page presents them, which runs roughly from what a
     * newcomer meets first to what takes longest to reach.
     *
     * @return array<int, self>
     */
    public static function ordered(): array
    {
        return [
            self::GettingStarted,
            self::Voting,
            self::PollCreation,
            self::Ideas,
            self::Community,
            self::DailyRewards,
            self::Special,
        ];
    }
}
