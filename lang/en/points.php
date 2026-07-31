<?php

declare(strict_types=1);

/*
| The points system
|--------------------------------------------------------------------------
| Every rule's public name and explanation. These are the wording users are
| judged by, so each description states the condition that must be met rather
| than only the reward — a rule nobody can predict is not a transparent one.
*/

return [

    'title' => 'Points',
    'total' => ':count point|:count points',
    'balance' => 'Your points',

    'rules' => [
        'profile_completed' => [
            'label' => 'Complete your profile',
            'description' => 'Once, when your account has a name, a confirmed email address and a chosen language.',
        ],
        'poll_published' => [
            'label' => 'Publish a poll',
            'description' => 'When a poll leaves draft and can reach a vote. Drafts and cancelled polls earn nothing.',
        ],
        'poll_completed' => [
            'label' => 'Run a poll to completion',
            'description' => 'When voting closes normally with real turnout: at least two votes from other people, or three in total. Voting in your own poll alone does not count.',
        ],
        'poll_option_accepted' => [
            'label' => 'Suggest an option that goes to a vote',
            'description' => 'When voting opens on a poll run by somebody else and your suggestion is on it. Options withdrawn or removed before voting earn nothing.',
        ],
        'ballot_completed' => [
            'label' => 'Vote in a poll',
            'description' => 'When a poll you voted in closes normally with real turnout. Changing your vote before it closes does not earn more.',
        ],
        'early_participation_bonus' => [
            'label' => 'Vote early',
            'description' => 'One extra point for being among the first five people to vote in a poll that goes on to receive at least five votes.',
        ],
        'winning_option' => [
            'label' => 'Suggest the winning option',
            'description' => 'When an option you suggested wins outright, in a poll run by somebody else with at least five votes.',
        ],
        'tied_winning_option' => [
            'label' => 'Suggest an option that ties for first',
            'description' => 'When an option you suggested shares first place, under the same conditions as an outright win.',
        ],
        'achievement_unlocked' => [
            'label' => 'Achievement unlocked',
            'description' => 'The value of each achievement, paid once when you reach it.',
        ],
        'daily_reward' => [
            'label' => 'Daily reward',
            'description' => 'Claimed once per day. The amount depends on where you are in the 30-day cycle.',
        ],
    ],

    'caps' => [
        'heading' => 'Daily limits',
        'body' => 'Some rules have a daily ceiling, so a very busy day cannot outweigh months of ordinary use. A limit caps the points, never the action: your vote is always recorded and always counted.',
        'ballots' => 'Voting, including the early bonus: up to 15 points a day.',
        'options' => 'Suggested options: up to 10 points a day.',
        'polls' => 'Publishing polls: up to 10 points a day.',
        'uncapped' => 'Completing a poll and winning-option points have no daily limit — neither can be earned without other people taking part.',
    ],

    'reversals' => [
        'heading' => 'When points are taken back',
        'body' => 'If the thing a reward was for stops being valid — a poll cancelled after publication, for example — the points are reversed. Nothing is deleted: a matching negative entry is recorded, so a balance always adds up and its history can always be explained.',
    ],

];
