<?php

declare(strict_types=1);

/*
| Daily rewards
|--------------------------------------------------------------------------
| The schedule itself lives in App\DailyRewards\RewardSchedule, which is the one
| place the numbers are defined. These are the words around it.
*/

return [

    'heading' => 'Daily reward',
    'claim' => 'Claim reward',

    'prompt' => [
        'title' => 'Your daily reward is waiting',
        'later' => 'Not now',
        'see_all' => 'Points and rewards',
    ],
    'available' => 'Today’s reward is :count point — day :day of your streak.|Today’s reward is :count points — day :day of your streak.',
    'claimed_today' => 'You have claimed today. Come back tomorrow.',
    'claimed' => 'Reward claimed. You earned :points points.',
    'already_claimed' => 'You have already claimed today’s reward.',
    'next_claim' => 'Next claim available after :time',
    'streak' => 'No streak yet|:count day streak|:count day streak',
    'next_milestone' => 'Day :day pays :points points',
    'cycle_note' => 'Rewards follow a 30-day cycle and then repeat, so they never grow beyond the day-30 amount. Miss a day and the streak restarts.',

    'schedule' => [
        'heading' => 'Reward schedule',
        'day' => 'Streak day',
        'points' => 'Reward',
        'range' => 'Days :from–:to',
        'single' => 'Day :day',
    ],

];
