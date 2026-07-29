<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Framework Authentication Messages
    |--------------------------------------------------------------------------
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    /*
    |--------------------------------------------------------------------------
    | Authentication Screens
    |--------------------------------------------------------------------------
    */

    'fields' => [
        'name' => 'Name',
        'email' => 'Email address',
        'password' => 'Password',
        'password_confirmation' => 'Confirm password',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'remember_me' => 'Keep me logged in on this device',
    ],

    'login' => [
        'title' => 'Log in',
        'heading' => 'Welcome back',
        'subheading' => 'Log in to manage your polls and cast your votes.',
        'submit' => 'Log in',
        'forgot_password' => 'Forgot your password?',
        'no_account' => 'Do not have an account yet?',
        'register_link' => 'Create one',
    ],

    'register' => [
        'title' => 'Create account',
        'heading' => 'Create your account',
        'subheading' => 'Registration is open to everyone. You will receive an email to confirm your address.',
        'submit' => 'Create account',
        'has_account' => 'Already registered?',
        'login_link' => 'Log in',
    ],

    'logout' => [
        'done' => 'You have been logged out.',
    ],

    'forgot_password' => [
        'title' => 'Reset password',
        'heading' => 'Forgot your password?',
        'subheading' => 'Tell us your email address and we will send you a link to choose a new password.',
        'submit' => 'Email password reset link',
        'back_to_login' => 'Back to log in',
    ],

    'reset_password' => [
        'title' => 'Choose a new password',
        'heading' => 'Choose a new password',
        'subheading' => 'Pick something you have not used elsewhere.',
        'submit' => 'Save new password',
    ],

    'verify_email' => [
        'title' => 'Confirm your email',
        'heading' => 'Confirm your email address',
        'subheading' => 'We sent a confirmation link to :email. Open it to finish setting up your account.',
        'resend' => 'Send the link again',
        'sent' => 'A fresh confirmation link is on its way.',
        'verified' => 'Your email address is confirmed. Welcome to :app.',
        'already_verified' => 'Your email address was already confirmed.',
        'banner' => 'Confirm your email address to create polls and cast votes.',
        'banner_action' => 'Resend the link',
        'required' => 'Please confirm your email address first.',
    ],

    'profile' => [
        'title' => 'Account',
        'heading' => 'Your account',
        'details_title' => 'Profile',
        'details_subtitle' => 'Your name is shown next to options you submit and, when a poll is not anonymous, next to your ballot.',
        'details_saved' => 'Profile updated.',
        'email_changed_notice' => 'Changing your email address means confirming the new one before you can create polls or vote again.',
        'preferences_title' => 'Language and theme',
        'preferences_subtitle' => 'These follow you to every device you log in from.',
        'preferences_saved' => 'Preferences updated.',
        'password_title' => 'Password',
        'password_subtitle' => 'Confirm your current password to choose a new one.',
        'password_saved' => 'Password updated.',
    ],

];
