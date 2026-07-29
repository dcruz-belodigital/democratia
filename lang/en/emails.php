<?php

declare(strict_types=1);

return [

    'greeting' => 'Hello :name,',
    'salutation' => 'Thank you for using :app.',

    'verify_email' => [
        'subject' => 'Confirm your email address for :app',
        'line' => 'Please confirm your email address so you can create polls and cast votes.',
        'action' => 'Confirm email address',
        'footer' => 'If you did not create an account, no further action is required.',
    ],

    'reset_password' => [
        'subject' => 'Reset your :app password',
        'line' => 'You are receiving this email because we received a password reset request for your account.',
        'action' => 'Reset password',
        'expiry' => 'This link expires in :count minutes.',
        'footer' => 'If you did not request a password reset, no further action is required.',
    ],

];
