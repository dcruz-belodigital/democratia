<?php

declare(strict_types=1);

namespace App\Listeners;

use App\DailyRewards\DailyRewardState;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Session;

/**
 * Marks the session so the next page offers today's daily reward.
 *
 * **This listener does not award anything.** It sets a flag; the reward is still claimed
 * only by pressing the button in the prompt, which posts to `daily-reward.store`. That
 * distinction is the whole point: a reward granted by signing in would pay somebody for
 * opening a tab, and §7.2 rules it out. What signing in *may* do is remind you that a
 * reward is there to claim.
 *
 * The flag is only set when today is genuinely unclaimed, so somebody who signs in twice
 * in a day is not shown a prompt for something they have already taken. It is read once
 * and removed — see the `daily-reward-prompt` component — so it appears on the page the
 * reader lands on and not on every page afterwards.
 */
class PromptDailyRewardOnSignIn
{
    /**
     * The session key holding the pending prompt.
     */
    public const SESSION_KEY = 'daily_reward.prompt';

    public function __construct(private readonly DailyRewardState $state) {}

    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        if ($this->state->hasClaimedToday($user)) {
            return;
        }

        Session::put(self::SESSION_KEY, true);
    }
}
