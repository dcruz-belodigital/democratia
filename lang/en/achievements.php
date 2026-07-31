<?php

declare(strict_types=1);

/*
| Achievements
|--------------------------------------------------------------------------
| Names and descriptions for every achievement in App\Achievements\
| AchievementCatalogue. Keys here must match the definition keys exactly.
*/

return [

    'title' => 'Achievements',
    'heading' => 'Achievements',
    'subheading' => 'Milestones you reach by taking part. Each one awards points once.',
    'how_they_work' => 'How achievements work',
    'progress' => ':current of :target',
    'unlocked_on' => 'Unlocked :date',
    'requires_previous' => 'Earn the previous one first',
    'after' => 'After “:achievement”',

    'categories' => [
        'getting_started' => [
            'label' => 'Getting started',
            'description' => 'The first few things everybody does.',
        ],
        'voting' => [
            'label' => 'Voting',
            'description' => 'Taking part in other people’s decisions.',
        ],
        'poll_creation' => [
            'label' => 'Organising',
            'description' => 'Running polls that reach a result.',
        ],
        'ideas' => [
            'label' => 'Ideas',
            'description' => 'Suggesting options other people vote for.',
        ],
        'community' => [
            'label' => 'Community',
            'description' => 'Showing up, and showing up early.',
        ],
        'daily_rewards' => [
            'label' => 'Daily rewards',
            'description' => 'Coming back day after day.',
        ],
        'special' => [
            'label' => 'Special',
            'description' => 'A few things nobody sets out to do.',
        ],
    ],

    'states' => [
        'unlocked' => 'Unlocked',
        'in_progress' => 'In progress',
        'available' => 'Not started',
        'locked' => 'Locked',
    ],

    'tree' => [
        'hint' => 'Select an achievement to see what it asks for.',
    ],

    'list' => [
        'heading' => 'Every achievement, described',
    ],

    'summary' => [
        'unlocked' => 'Unlocked',
        'completion' => 'Completion',
        'points' => 'Points from achievements',
    ],

    'hidden' => [
        'name' => 'Hidden achievement',
        'description' => 'Keep taking part and this will reveal itself.',
    ],

    'items' => [
        'welcome' => [
            'name' => 'Welcome to Democratia',
            'description' => 'Confirm your email address and choose a language.',
        ],
        'first_choice' => [
            'name' => 'First choice',
            'description' => 'Cast a vote in a poll that goes on to close normally.',
        ],
        'regular_voter' => [
            'name' => 'Regular voter',
            'description' => 'Complete ten valid votes.',
        ],
        'dedicated_voter' => [
            'name' => 'Dedicated voter',
            'description' => 'Complete fifty valid votes.',
        ],
        'voice_of_the_community' => [
            'name' => 'Voice of the community',
            'description' => 'Complete a hundred valid votes.',
        ],
        'first_poll' => [
            'name' => 'First poll',
            'description' => 'Run a poll of your own that completes with real turnout.',
        ],
        'poll_organizer' => [
            'name' => 'Poll organiser',
            'description' => 'Run five polls that complete successfully.',
        ],
        'community_organizer' => [
            'name' => 'Community organiser',
            'description' => 'Run twenty-five polls that complete successfully, drawing at least five different people between them.',
        ],
        'first_idea' => [
            'name' => 'First idea',
            'description' => 'Suggest an option that goes to a vote in somebody else’s poll.',
        ],
        'popular_idea' => [
            'name' => 'Popular idea',
            'description' => 'Have one of your suggestions win a poll with at least five votes.',
        ],
        'idea_maker' => [
            'name' => 'Idea maker',
            'description' => 'Have five of your suggestions win qualifying polls.',
        ],
        'early_supporter' => [
            'name' => 'Early supporter',
            'description' => 'Be among the first five voters in five well-attended polls.',
        ],
        'active_citizen' => [
            'name' => 'Active citizen',
            'description' => 'Take part meaningfully in four consecutive calendar weeks.',
        ],
        'first_claim' => [
            'name' => 'First claim',
            'description' => 'Claim your first daily reward.',
        ],
        'five_day_streak' => [
            'name' => 'Five-day streak',
            'description' => 'Reach a five-day daily reward streak.',
        ],
        'consistent_citizen' => [
            'name' => 'Consistent citizen',
            'description' => 'Reach a thirty-day daily reward streak.',
        ],
        'kingmaker' => [
            'name' => 'Kingmaker',
            'description' => 'Your suggestion won a poll that drew ten votes or more.',
        ],
    ],

];
