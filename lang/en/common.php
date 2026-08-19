<?php

declare(strict_types=1);

/*
| Shared interface vocabulary
|--------------------------------------------------------------------------
| Copy that belongs to no single feature: the collection toolbar, the filter
| panel, sorting, layout switching and the handful of verbs every screen uses.
| Anything specific to polls, voting, results or points lives in its own file.
*/

return [

    'actions' => [
        'apply' => 'Apply',
        'clear_filters' => 'Clear filters',
        'show' => 'Show',
        'hide' => 'Hide',
        'more' => 'More',
        'close' => 'Close',
        'search' => 'Search',
    ],

    'view' => [
        'label' => 'Layout',
        'card' => 'Cards',
        'list' => 'List',
    ],

    'sort' => [
        'label' => 'Sort by',
        // Names the control and its current value, because an icon alone is not a name.
        'current' => 'Sort by: :sort',
        'recent' => 'Recently updated',
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'deadline' => 'Deadline soonest',
        'deadline_last' => 'Deadline latest',
        'title' => 'Title A–Z',
        'title_desc' => 'Title Z–A',
        'status' => 'Stage',
    ],

    'filters' => [
        'heading' => 'Filters',
        'applied' => ':count filter applied|:count filters applied',
        'active' => 'Filtered by',
        'any' => 'Any',
        'search' => 'Search',
        'status' => 'Stage',
        'visibility' => 'Visibility',
        'method' => 'Voting method',
        'role' => 'Your role',
        'participation' => 'Your participation',
        'archive' => 'Archive',
        'remove' => 'Remove the :filter filter',
    ],

    'results' => [
        'count' => ':count result|:count results',
    ],

];
