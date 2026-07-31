<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Achievements\AchievementRegistry;
use App\DailyRewards\DailyRewardState;
use App\DailyRewards\RewardSchedule;
use App\Queries\Achievements\AchievementProgressQuery;
use App\Queries\DailyRewards\ClaimHistory;
use App\Queries\Points\PointsBySource;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One page for everything an account has earned: points, where they came from, the daily
 * reward and its history, and the achievement tree.
 *
 * These were three separate ideas and are now one page, because they are three views of a
 * single subject. A reader wondering "how am I doing?" should not have to visit a points
 * page, a rewards page and an achievements page and add the numbers up themselves — and
 * three pages sourcing the same totals independently is three chances for them to
 * disagree.
 *
 * Authenticated and unscoped by design: there is no public profile in Democratia, so
 * there is nobody else's page to look at. The route takes no user parameter, which means
 * there is no identifier to tamper with.
 */
class RewardsController
{
    public function __construct(
        private readonly AchievementRegistry $registry,
        private readonly AchievementProgressQuery $achievements,
        private readonly DailyRewardState $rewards,
        private readonly RewardSchedule $schedule,
        private readonly ClaimHistory $history,
        private readonly PointsBySource $sources,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $progress = $this->achievements->for($user);

        return view('rewards.index', [
            'balance' => $user->points(),
            'sources' => $this->sources->for($user),
            'dailyReward' => $this->rewards->summarise($user),
            'history' => $this->history->for($user),
            'schedule' => $this->schedule->summary(),
            'timezone' => $this->rewards->timezone(),
            'summary' => $this->achievements->summarise($progress),
            'progress' => $progress,
            'roots' => $this->registry->roots(),
            'registry' => $this->registry,
        ]);
    }
}
