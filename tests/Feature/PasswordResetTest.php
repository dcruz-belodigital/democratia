<?php

declare(strict_types=1);

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('shows the forgot password screen', function () {
    $this->get(route('password.request'))
        ->assertSuccessful()
        ->assertSee(__('auth.forgot_password.heading'));
});

it('emails a reset link', function () {
    Notification::fake();

    $user = verifiedUser();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPassword::class);
});

it('gives the same answer for an unknown address so accounts cannot be probed', function () {
    Notification::fake();

    $this->post(route('password.email'), ['email' => 'nobody@example.test'])
        ->assertSessionHas('status', __('passwords.sent'))
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('resets the password with a valid token', function () {
    Notification::fake();

    $user = verifiedUser();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->post(route('password.store'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'a-brand-new-secret',
            'password_confirmation' => 'a-brand-new-secret',
        ])->assertRedirect(route('login'));

        return true;
    });

    expect(Hash::check('a-brand-new-secret', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token', function () {
    $user = verifiedUser();

    $this->post(route('password.store'), [
        'token' => 'not-a-real-token',
        'email' => $user->email,
        'password' => 'a-brand-new-secret',
        'password_confirmation' => 'a-brand-new-secret',
    ])->assertSessionHasErrors('email');
});

it('shows the reset form for a token', function () {
    $this->get(route('password.reset', ['token' => 'some-token', 'email' => 'ana@example.test']))
        ->assertSuccessful()
        ->assertSee(__('auth.reset_password.heading'));
});
