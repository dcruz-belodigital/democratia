<?php

declare(strict_types=1);

return [

    'title' => 'Dashboard',
    'heading' => 'Hello, :name',
    'subheading' => 'Everything that needs you, and everything you are part of.',

    'groups' => [
        'needs_action' => [
            'heading' => 'Needs your attention',
            'empty' => 'Nothing needs you right now.',
        ],
        'awaiting_options' => [
            'heading' => 'Collecting options',
            'empty' => 'No poll is collecting options.',
        ],
        'awaiting_vote' => [
            'heading' => 'Awaiting your vote',
            'empty' => 'You have voted everywhere you can.',
        ],
        'active' => [
            'heading' => 'Active now',
            'empty' => 'No active polls.',
        ],
        'owned' => [
            'heading' => 'Polls you created',
            'empty' => 'You have not created a poll yet.',
        ],
        'invited' => [
            'heading' => 'Polls you were invited to',
            'empty' => 'You have no invitations.',
        ],
        'participated' => [
            'heading' => 'Polls you took part in',
            'empty' => 'You have not taken part in a poll yet.',
        ],
        'completed' => [
            'heading' => 'Published results',
            'empty' => 'No results have been published yet.',
        ],
        'drafts' => [
            'heading' => 'Your drafts',
            'empty' => 'No drafts.',
        ],
    ],

    'filters' => [
        'heading' => 'Filter polls',
        'scope' => 'Show',
        'scope_all' => 'Everything',
        'scope_owned' => 'Created by me',
        'scope_invited' => 'Invited to me',
        'scope_participated' => 'I took part',
        'status' => 'Phase',
        'status_any' => 'Any phase',
        'method' => 'Method',
        'method_any' => 'Any method',
        'visibility' => 'Access',
        'visibility_any' => 'Any access',
        'search' => 'Search by title',
        'results_count' => ':count poll found|:count polls found',
    ],

    'notifications' => [
        'title' => 'Notifications',
        'heading' => 'Notifications',
        'empty' => 'You have no notifications.',
        'mark_all_read' => 'Mark all as read',
        'marked_read' => 'Notifications marked as read.',
        'unread_count' => ':count unread notification|:count unread notifications',
        'unread' => 'Unread',
    ],

    'search_placeholder' => 'Search by title',
    'needs_action' => 'One poll is waiting for your vote.|:count polls are waiting for your vote.',
    'show_needs_action' => 'Show those',
    'empty' => 'Nothing here yet. Create a poll, or find one to take part in.',
    'empty_filtered' => 'No polls match these filters.',
    'empty_archived' => 'You have not archived any polls.',

    'quick_actions' => [
        'heading' => 'Quick actions',
        'create_poll' => 'Create a poll',
    ],

];
