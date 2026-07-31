<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\DailyRewards\ClaimDailyReward;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Claiming the daily reward.
 *
 * Thin by design: the calendar arithmetic, the schedule, the ledger entry, the
 * achievement re-evaluation and the notification all live in ClaimDailyReward. This
 * decides only where to send somebody afterwards.
 *
 * POST, because it writes. Rate limited on the route, which is belt-and-braces over the
 * unique constraint — the constraint makes a second claim impossible, the limiter stops
 * a replay storm reaching the database at all.
 */
class DailyRewardController
{
    public function store(Request $request, ClaimDailyReward $claim): RedirectResponse
    {
        $result = $claim->handle($request->user());

        // Already claimed is not an error — a double-clicked button lands here — so it
        // is reported plainly rather than as a failure.
        return back()->with(
            $result['already_claimed'] ? 'info' : 'status',
            $result['already_claimed']
                ? __('daily_rewards.already_claimed')
                : __('daily_rewards.claimed', ['points' => $result['claim']->points]),
        );
    }
}
