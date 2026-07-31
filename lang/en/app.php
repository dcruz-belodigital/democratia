<?php

declare(strict_types=1);

return [

    'tagline' => 'Decide together.',

    'meta' => [
        'description' => 'Create ranked or approval polls, invite the people who matter, and publish results everyone can trust.',
        'title_separator' => ' · ',
    ],

    'nav' => [
        'skip_to_content' => 'Skip to main content',
        'primary' => 'Main navigation',
        'dashboard' => 'Dashboard',
        'home' => 'Home',
        'preferences' => 'Language and appearance',
        'polls' => 'Polls',
        'public_polls' => 'Public polls',
        'rankings' => 'Rankings',
        'rewards' => 'Rewards',
        'create_poll' => 'New poll',
        'notifications' => 'Notifications',
        'account' => 'Account',
        'admin' => 'Admin',
        'docs' => 'Docs',
        'login' => 'Log in',
        'register' => 'Create account',
        'logout' => 'Log out',
        'open_menu' => 'Open navigation menu',
        'close_menu' => 'Close navigation menu',
        'user_menu' => 'Account menu',
    ],

    'footer' => [
        'summary' => ':app — a small, open way to decide together.',
        'privacy' => 'Privacy',
        'privacy_note' => 'Submitted votes are retained for audit integrity. Guest participants are identified by a browser cookie only.',
    ],

    'actions' => [
        'save' => 'Save',
        'save_changes' => 'Save changes',
        'cancel' => 'Cancel',
        'create' => 'Create',
        'delete' => 'Delete',
        'remove' => 'Remove',
        'withdraw' => 'Withdraw',
        'edit' => 'Edit',
        'confirm' => 'Confirm',
        'back' => 'Back',
        'continue' => 'Continue',
        'submit' => 'Submit',
        'copy_link' => 'Copy link',
        'copied' => 'Link copied',
        'open_link' => 'Open',
        'opens_in_new_tab' => 'opens in a new tab',
        'search' => 'Search',
        'filter' => 'Filter',
        'clear' => 'Clear',
        'view' => 'View',
        'manage' => 'Manage',
        'close' => 'Close',
        'export_csv' => 'Download CSV',
        'move_up' => 'Move up',
        'move_down' => 'Move down',
    ],

    'language' => [
        'label' => 'Language',
        'choose' => 'Choose a language',
        'updated' => 'Language updated.',
    ],

    'theme' => [
        'label' => 'Theme',
        'choose' => 'Choose a theme',
        'updated' => 'Theme updated.',
    ],

    'flash' => [
        'success' => 'Success',
        'error' => 'Something went wrong',
        'warning' => 'Please note',
        'info' => 'Notice',
        'dismiss' => 'Dismiss this message',
    ],

    'validation_summary' => [
        'title' => 'Please correct the following:',
    ],

    'confirm_dialog' => [
        'title' => 'Are you sure?',
    ],

    'countdown' => [
        'label' => 'Time remaining',
        'day' => 'd',
        'hour' => 'h',
        'minute' => 'm',
        'second' => 's',
        'elapsed' => 'Deadline reached',
    ],

    'landing' => [
        'eyebrow' => 'Decide together',
        'hero_title' => 'Decide together, without the noise.',
        'hero_body' => 'Democratia collects the options, gathers the votes, and publishes the result only once the poll is over — to everyone at the same time. Ranked choice or approval, open to the public or by invitation.',
        'cta_primary' => 'Create an account',
        'cta_secondary' => 'Browse public polls',
        'cta_dashboard' => 'Go to your dashboard',
        'back_home' => 'Back to the home page',
        'already_have_account' => 'Already have an account?',

        'features_title' => 'What it does',
        'features' => [
            'collect_title' => 'Collects the options',
            'collect_body' => 'Write the list yourself, or open a window and let participants propose their own.',
            'vote_title' => 'Gathers the votes',
            'vote_body' => 'One vote per person, editable until voting closes if the organiser allows it.',
            'publish_title' => 'Publishes once',
            'publish_body' => 'Nobody sees totals before publication — not participants, and not the organiser.',
        ],

        'methods_title' => 'Two ways to vote',
        'methods_body' => 'Chosen once, when the poll is created, and locked as soon as the first vote arrives.',

        'how_title' => 'How taking part works',
        'how' => [
            'create_title' => 'Someone creates a poll',
            'create_body' => 'It starts as a draft, so it can be reviewed before anyone else can reach it.',
            'gather_title' => 'Options are gathered',
            'gather_body' => 'From the organiser, or from participants during a collection window.',
            'cast_title' => 'Votes are cast',
            'cast_body' => 'Signing in takes a moment and is what makes one vote per person mean something.',
            'publish_title' => 'The result is published',
            'publish_body' => 'Everyone sees the same numbers at the same moment, with the arithmetic shown.',
        ],

        'visibility_title' => 'Open to the public, or by invitation',
        'visibility_body' => 'Chosen per poll. Reading a public poll needs no account; taking part in any poll does.',
        'visibility_public' => 'Readable by anyone holding the link, and listed in the public directory if the organiser asks for that. Anyone with an account can take part.',
        'visibility_private' => 'Visible only to the people invited by name. To anyone else it reports as missing, so its existence is never disclosed.',

        'links' => [
            'polls' => 'No polls listed publicly just now.|:count poll open to browse.|:count polls open to browse.',
            'rankings' => 'See who has earned the most points, and how points work.',
            'docs' => 'Voting methods, phases, points and privacy, explained in full.',
        ],
    ],

    'misc' => [
        'required' => 'Required',
        'optional' => 'Optional',
        'yes' => 'Yes',
        'no' => 'No',
        'none' => 'None',
        'unlimited' => 'Unlimited',
        'anonymous' => 'Anonymous',
        'you' => 'You',
        'loading' => 'Loading…',
        'no_results' => 'No matches found',
    ],

    'errors' => [
        'unauthorized_title' => 'You cannot access this page',
        'unauthorized_body' => 'Either this poll does not exist or you have not been given access to it.',
        'not_found_title' => 'Page not found',
        'not_found_body' => 'The page you asked for is not here.',
    ],

];
