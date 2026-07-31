<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Every way points can be earned, with its value and its daily ceiling.
 *
 * The keys are stored in the ledger, so they are part of the database contract:
 * renaming a case rewrites history and must not be done. Retiring a rule means
 * stopping the award, not deleting the case — old transactions still refer to it
 * and still need a label.
 *
 * The values live here rather than in configuration because they are documented
 * publicly and asserted in tests: a rule whose worth can drift with an
 * environment variable cannot honestly be published on a help page.
 */
enum PointRule: string
{
    case ProfileCompleted = 'profile_completed';
    case PollPublished = 'poll_published';
    case PollCompleted = 'poll_completed';
    case PollOptionAccepted = 'poll_option_accepted';
    case BallotCompleted = 'ballot_completed';
    case EarlyParticipationBonus = 'early_participation_bonus';
    case WinningOption = 'winning_option';
    case TiedWinningOption = 'tied_winning_option';
    case AchievementUnlocked = 'achievement_unlocked';
    case DailyReward = 'daily_reward';

    public function points(): int
    {
        return match ($this) {
            self::ProfileCompleted => 10,
            self::PollPublished => 5,
            self::PollCompleted => 10,
            self::PollOptionAccepted => 2,
            self::BallotCompleted => 3,
            self::EarlyParticipationBonus => 1,
            self::WinningOption => 5,
            self::TiedWinningOption => 3,
            /*
             * These two carry their value on the award rather than on the rule: an
             * achievement is worth whatever its definition says, and a daily reward
             * whatever the cycle day says. `points()` is therefore not the source of
             * truth for them, and AwardPoints takes an explicit amount instead.
             */
            self::AchievementUnlocked, self::DailyReward => 0,
        };
    }

    public function label(): string
    {
        return __('points.rules.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('points.rules.'.$this->value.'.description');
    }

    /**
     * The most points this rule may award one account in a day, or null when it is
     * uncapped.
     *
     * A cap limits the *credit*, never the action: a person who votes in twenty
     * polls in one day has twenty ballots recorded and every one of them counts.
     * Only the points stop.
     *
     * Winning-option awards are uncapped because they cannot be farmed by volume —
     * each one needs another person's poll to reach five ballots and finish with
     * that option ahead. Profile completion is uncapped because it is once-only by
     * construction.
     */
    public function dailyCap(): ?int
    {
        return match ($this) {
            self::BallotCompleted, self::EarlyParticipationBonus => 15,
            self::PollOptionAccepted => 10,
            self::PollPublished => 10,
            self::PollCompleted => null,
            self::WinningOption, self::TiedWinningOption => null,
            self::ProfileCompleted => null,
            /*
             * Uncapped, because neither can be farmed. An achievement is once-only by
             * construction, and the daily reward is once per calendar day with a fixed
             * ceiling — the schedule *is* the cap.
             */
            self::AchievementUnlocked, self::DailyReward => null,
        };
    }

    /**
     * Rules that share one daily allowance. The early-participation bonus is a
     * top-up on a ballot, so it draws from the ballot budget rather than opening a
     * second one that could be spent independently.
     *
     * @return array<int, self>
     */
    public function capGroup(): array
    {
        return match ($this) {
            self::BallotCompleted, self::EarlyParticipationBonus => [self::BallotCompleted, self::EarlyParticipationBonus],
            default => [$this],
        };
    }

    /**
     * Whether an account may ever hold more than one award of this rule. Profile
     * completion is the only once-in-a-lifetime rule; everything else recurs, but
     * only once per poll, option or ballot.
     */
    public function isOnceEver(): bool
    {
        return $this === self::ProfileCompleted;
    }

    /**
     * Whether this rule's value comes from the award rather than from the rule.
     *
     * Most rules are worth a fixed amount. Achievements and daily rewards are worth
     * what their subject says they are, so AwardPoints must be given the amount.
     */
    public function hasVariablePoints(): bool
    {
        return in_array($this, [self::AchievementUnlocked, self::DailyReward], true);
    }
}
