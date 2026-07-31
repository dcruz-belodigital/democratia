<?php

declare(strict_types=1);

namespace App\Actions\DailyRewards;

use App\Actions\Achievements\EvaluateUserAchievements;
use App\Actions\Points\AwardPoints;
use App\DailyRewards\DailyRewardState;
use App\DailyRewards\RewardSchedule;
use App\Enums\PointRule;
use App\Models\DailyRewardClaim;
use App\Models\User;
use App\Notifications\DailyRewardClaimedNotification;
use App\Support\FlashNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Claims today's daily reward.
 *
 * **Concurrency.** The unique index on (user_id, claim_date) is what makes a double
 * claim impossible; everything else is an optimisation on top of it. A double-clicked
 * button sends two requests that both pass the "already claimed?" check, and the second
 * insert then violates the constraint — which is caught here and answered with the
 * claim the first one created. So the caller always gets a claim, exactly one row
 * exists, and exactly one ledger entry is written. A disabled button is not relied on
 * for any of this.
 *
 * **Never trusts the client.** No date, timezone or streak arrives from the request.
 * The local calendar date is computed on the server from the application timezone, so a
 * manipulated browser clock changes nothing.
 *
 * The points, the streak day and the cycle day are all stored on the claim as
 * snapshots. Recalculating them later — after a schedule change, say — must never alter
 * what somebody was actually paid.
 */
class ClaimDailyReward
{
    public function __construct(
        private readonly DailyRewardState $state,
        private readonly RewardSchedule $schedule,
        private readonly AwardPoints $award,
        private readonly EvaluateUserAchievements $achievements,
        private readonly FlashNotifications $flash,
    ) {}

    /**
     * @return array{claim: DailyRewardClaim, already_claimed: bool}
     */
    public function handle(User $user, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $today = $this->state->today($now);

        $existing = DailyRewardClaim::query()
            ->whereBelongsTo($user)
            ->whereDate('claim_date', $today->toDateString())
            ->first();

        if ($existing !== null) {
            return ['claim' => $existing, 'already_claimed' => true];
        }

        $streakDay = $this->state->nextStreakDay($user, $now);

        try {
            $claim = $this->store($user, $streakDay, $today, $now);
        } catch (UniqueConstraintViolationException) {
            // Two requests raced. The database decided; return what exists now, and
            // report it as already claimed so the caller does not announce it twice.
            $claim = DailyRewardClaim::query()
                ->whereBelongsTo($user)
                ->whereDate('claim_date', $today->toDateString())
                ->firstOrFail();

            return ['claim' => $claim, 'already_claimed' => true];
        }

        // Achievements after the claim exists, so the streak they read is this one.
        $this->achievements->handle($user, EvaluateUserAchievements::DAILY_KEYS);

        // A read notification plus an on-screen card: the reader pressed the button.
        $this->flash->send($user, new DailyRewardClaimedNotification($claim));

        return ['claim' => $claim, 'already_claimed' => false];
    }

    private function store(User $user, int $streakDay, CarbonImmutable $today, CarbonImmutable $now): DailyRewardClaim
    {
        return DB::transaction(function () use ($user, $streakDay, $today, $now): DailyRewardClaim {
            $cycleDay = $this->schedule->cycleDay($streakDay);
            $points = $this->schedule->pointsForCycleDay($cycleDay);

            $claim = DailyRewardClaim::create([
                'user_id' => $user->getKey(),
                'claim_date' => $today->toDateString(),
                'streak_day' => $streakDay,
                'cycle_day' => $cycleDay,
                'points' => $points,
                'claimed_at' => $now,
            ]);

            // Through the ledger, like every other award. The claim is the subject, so
            // the idempotency key is unique per account per day by construction.
            $transaction = $this->award->handle(
                $user,
                PointRule::DailyReward,
                $claim,
                ['streak_day' => $streakDay, 'cycle_day' => $cycleDay],
                points: $points,
            );

            if ($transaction !== null) {
                $claim->forceFill(['point_transaction_id' => $transaction->getKey()])->save();
            }

            return $claim;
        });
    }
}
