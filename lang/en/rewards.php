<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Points and rewards
|--------------------------------------------------------------------------
|
| One page covering the balance, where it came from, the daily reward and the
| achievements. The wording avoids the vocabulary of gambling throughout: nothing is
| "won", nothing is a "prize", and no amount is described as lucky or rare.
|
*/

return [

    'title' => 'Points and rewards',
    'heading' => 'Points and rewards',
    'subheading' => 'Everything you have earned, and everything still to earn.',

    'balance' => 'Your points',
    'see_rankings' => 'See the rankings',
    'how_points_work' => 'How points work',

    'sources' => [
        'heading' => 'Where your points came from',
        'rule' => 'Reason',
        'times' => 'Times',
        'points' => 'Points',
        'total' => 'Total',
        'empty' => 'You have not earned any points yet. Take part in a poll and they will appear here.',
    ],

    'schedule' => [
        'heading' => 'The daily reward cycle',
        'days' => 'Day',
        'points' => 'Points',
        'day' => 'Day :day',
        'range' => 'Days :from–:to',
        'you_are_here' => '(you are here)',
    ],

    'history' => [
        'heading' => 'Your streaks',
        'longest' => 'Longest streak',
        'claims' => 'Days claimed',
        'earned' => 'Points earned',
        'days' => ':count day|:count days',
        'between' => ':from to :to',
        'current' => 'Current',
        'older' => 'And :count earlier streak.|And :count earlier streaks.',
        'empty' => 'No streaks yet. Claim today’s reward to start one.',
        'timezone' => 'A day starts and ends at midnight, :timezone.',
    ],

];
