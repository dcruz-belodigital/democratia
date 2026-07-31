<?php

declare(strict_types=1);

/*
| The account menu and account settings
|--------------------------------------------------------------------------
| Everything in the profile dropdown and on the account page. Sign-in, sign-up
| and password copy stays in auth.php; this file is about a person managing
| their own account once they have one.
*/

return [

    'menu' => [
        'label' => 'Account menu',
        'profile' => 'My profile',
        'rewards' => 'Points and rewards',
        'settings' => 'Settings',
        'theme' => 'Appearance',
        'language' => 'Language',
        'selected' => 'Selected',
        'sign_out' => 'Sign out',
    ],

    'preferences' => [
        'heading' => 'Preferences',
        'subheading' => 'Language, appearance and how your polls are listed. These apply everywhere you are signed in.',
        'saved' => 'Preferences saved.',
    ],

    'privacy' => [
        'heading' => 'Privacy',
        'subheading' => 'What other people can see about you.',
        'show_in_rankings' => 'Show me on the public leaderboard',
        'show_in_rankings_help' => 'Your display name and points total appear on the public rankings page. Your email address is never shown. Turning this off hides you from everyone else; you keep your points and can still see your own standing.',
        'saved' => 'Privacy settings saved.',
    ],

    'view' => [
        'label' => 'Default layout for polls',
        'help' => 'Whether poll lists open as cards or as a compact list. You can still switch on any page.',
    ],

];
