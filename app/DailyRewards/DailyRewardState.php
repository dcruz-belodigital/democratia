<?php

declare(strict_types=1);

namespace App\DailyRewards;

use App\Models\DailyRewardClaim;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Where an account stands on its daily reward: whether today is claimable, what the
 * streak is, and what the next claim would pay.
 *
 * **Timezone.** Democratia has no per-account timezone — polls carry one, accounts do
 * not — so eligibility uses the application timezone, `Europe/Lisbon` by default. This
 * is the honest simple choice: inventing a per-account timezone purely to decide when
 * a day rolls over would add a setting nobody asked for and an anti-abuse problem
 * (somebody changing it to claim twice) that would then need solving. It is documented
 * as a limitation, and the day boundary is stated in the interface.
 *
 * Timestamps are stored in UTC throughout; only the *calendar date* is computed in the
 * application zone. That is what makes a claim at 00:30 Lisbon count as the new day
 * rather than the previous one, and it survives daylight saving because a calendar date
 * has no time component to shift.
 */
final class DailyRewardState
{
    public function __construct(private readonly RewardSchedule $schedule) {}

    /**
     * The timezone that decides when a day rolls over.
     */
    public function timezone(): string
    {
        return (string) config('democratia.default_timezone', 'Europe/Lisbon');
    }

    public function today(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now())->setTimezone($this->timezone())->startOfDay();
    }

    public function lastClaim(User $user): ?DailyRewardClaim
    {
        return DailyRewardClaim::query()
            ->whereBelongsTo($user)
            ->orderByDesc('claim_date')
            ->first();
    }

    public function hasClaimedToday(User $user, ?CarbonImmutable $now = null): bool
    {
        return DailyRewardClaim::query()
            ->whereBelongsTo($user)
            ->whereDate('claim_date', $this->today($now)->toDateString())
            ->exists();
    }

    /**
     * The streak the *next* claim would be, which is the number the reader is offered.
     *
     * A streak continues when the previous claim was yesterday, and restarts at one
     * otherwise. Calendar days, not rolling windows: claiming at 23:50 and again at
     * 00:10 is two days, which is the behaviour a calendar implies and a 24-hour window
     * would refuse.
     */
    public function nextStreakDay(User $user, ?CarbonImmutable $now = null): int
    {
        $last = $this->lastClaim($user);

        if ($last === null) {
            return 1;
        }

        $today = $this->today($now);
        $lastDate = CarbonImmutable::parse($last->claim_date)->startOfDay();

        return $lastDate->isSameDay($today->subDay()) ? $last->streak_day + 1 : 1;
    }

    /**
     * The streak as it currently stands — what a claim today would make it, or what it
     * already is if today is claimed.
     */
    public function currentStreak(User $user, ?CarbonImmutable $now = null): int
    {
        if ($this->hasClaimedToday($user, $now)) {
            return (int) ($this->lastClaim($user)?->streak_day ?? 0);
        }

        // Not claimed today: the streak is live only while yesterday was claimed.
        $last = $this->lastClaim($user);

        if ($last === null) {
            return 0;
        }

        $lastDate = CarbonImmutable::parse($last->claim_date)->startOfDay();

        return $lastDate->isSameDay($this->today($now)->subDay()) ? $last->streak_day : 0;
    }

    /**
     * Everything the claim panel needs, so the view asks one question rather than six.
     *
     * @return array{
     *     claimable: bool,
     *     streak: int,
     *     next_streak_day: int,
     *     points: int,
     *     cycle_day: int,
     *     next_milestone: array{day: int, points: int}|null,
     *     available_at: CarbonImmutable,
     * }
     */
    public function summarise(User $user, ?CarbonImmutable $now = null): array
    {
        $claimedToday = $this->hasClaimedToday($user, $now);
        $nextStreakDay = $this->nextStreakDay($user, $now);

        return [
            'claimable' => ! $claimedToday,
            'streak' => $this->currentStreak($user, $now),
            'next_streak_day' => $nextStreakDay,
            'points' => $this->schedule->pointsFor($nextStreakDay),
            'cycle_day' => $this->schedule->cycleDay($nextStreakDay),
            'next_milestone' => $this->schedule->nextMilestone($nextStreakDay),
            // When the next claim becomes possible: the start of tomorrow, locally.
            'available_at' => $this->today($now)->addDay(),
        ];
    }
}
