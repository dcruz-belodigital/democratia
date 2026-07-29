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
        'polls' => 'Polls',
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
        'privacy_note' => 'Submitted ballots are retained for audit integrity. Guest participants are identified by a browser cookie only.',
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
        'hero_title' => 'Decide together, without the noise.',
        'hero_body' => 'Democratia collects the options, gathers the votes and publishes results only when the poll is over. Ranked choice or approval, public link or private invitation.',
        'cta_primary' => 'Create your first poll',
        'cta_secondary' => 'Log in',
        'features_title' => 'How it works',
        'features' => [
            'collect_title' => 'Collect the options',
            'collect_body' => 'Add the options yourself, or let participants propose their own during a collection window.',
            'vote_title' => 'Gather the votes',
            'vote_body' => 'Rank every option from best to worst, or approve the ones you can live with. Ballots stay editable until voting closes if you allow it.',
            'publish_title' => 'Publish the result',
            'publish_body' => 'Nobody — not even you — can see totals before results are published. Ranked polls use a Borda count with deterministic tie-breaks.',
        ],
        'visibility_title' => 'Public link or private invitation',
        'visibility_public' => 'Public polls live behind an unguessable link. Anyone holding it can take part without creating an account.',
        'visibility_private' => 'Private polls are visible only to the people you invite by name, and each invitation is checked on every request.',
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
