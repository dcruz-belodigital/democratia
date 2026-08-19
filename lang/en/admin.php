<?php

declare(strict_types=1);

return [

    'title' => 'Administration',
    'heading' => 'Administration',
    'subheading' => 'Accounts and polls across the whole platform.',

    'overview' => [
        'users_title' => 'Accounts',
        'polls_title' => 'Polls by phase',
        'polls_archived' => '(:count archived)',
        'participation_title' => 'Participation',
        'secrecy_note' => 'These are counts only. Option totals stay unreachable until a poll publishes its results — that rule applies to administrators exactly as it applies to a poll owner.',
    ],

    'stats' => [
        'users' => 'Accounts',
        'admins' => 'Administrators',
        'unverified' => 'Unconfirmed addresses',
        'polls' => 'Polls',
        'participants' => 'Participants',
        'legacy_guests' => 'of which pre-account guests',
        'ballots' => 'Votes cast',
    ],

    'users' => [
        'title' => 'Accounts',
        'heading' => 'Accounts',
        'subheading' => 'Every registered account, what it owns, and what it takes part in.',
        'empty' => 'No account matches these filters.',
        'detail_heading' => 'Account',
        'joined' => 'Joined :date',
        'never_verified' => 'Address not confirmed',
        'verified_at' => 'Address confirmed :date',
        'owned_polls' => 'Polls created',
        'participations' => 'Polls taken part in',
        'invitations' => 'Invitations received',
        'recent_polls' => 'Most recently updated polls',
        'no_polls' => 'This account has not created a poll.',
        'you' => 'This is you',

        'filters' => [
            'heading' => 'Filter accounts',
            'role' => 'Role',
            'role_any' => 'Any role',
            'verified' => 'Address',
            'verified_any' => 'Confirmed or not',
            'verified_yes' => 'Confirmed',
            'verified_no' => 'Not confirmed',
            'search' => 'Search by name or email',
            'results_count' => ':count account found|:count accounts found',
        ],

        'role_section' => 'Role',
        'role_help' => 'An administrator manages every account and reaches every poll. Promote sparingly.',
        'role_submit' => 'Change role',
        'role_updated' => ':name\'s role was changed.',

        'verify_section' => 'Confirm address',
        'verify_help' => 'Confirm this address on the account holder\'s behalf, for when they cannot receive the email. The action is recorded in the application log.',
        'verify_submit' => 'Mark as confirmed',
        'email_verified' => ':name\'s address is now confirmed.',

        'danger_section' => 'Delete account',
        'delete_help' => 'Only an account that owns no polls and has taken part in none can be deleted. Anything else would orphan a poll or destroy a vote, and the database refuses it.',
        'delete_submit' => 'Delete account',
        'delete_confirm' => 'This account will be deleted permanently. Continue?',
        'deleted' => ':name\'s account was deleted.',
    ],

    'polls' => [
        'title' => 'All polls',
        'heading' => 'All polls',
        'subheading' => 'Every poll on this platform, whoever owns it.',
        'search_placeholder' => 'Search by title',
        'empty' => 'There are no polls on this platform yet.',
        'empty_archived' => 'No polls on this platform are archived.',
        'all_scope' => 'Everything on this platform',
        'admin_notice' => 'You are seeing this poll as an administrator, not as its owner.',
    ],

    'nav' => [
        'overview' => 'Overview',
        'users' => 'Accounts',
        'all_polls' => 'All polls',
    ],

    'errors' => [
        'admin_only' => 'This area is limited to administrators.',
        'cannot_change_own_role' => 'You cannot change your own role. Ask another administrator.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'user_has_records' => 'This account owns polls or has taken part in one, so it cannot be deleted.',
        'already_verified' => 'This address is already confirmed.',
    ],

];
