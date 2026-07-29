<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

it('shows the login screen', function () {
    $this->get(route('login'))
        ->assertSuccessful()
        ->assertSee(__('auth.login.heading'))
        ->assertSee(config('app.name'));
});

it('logs a user in with valid credentials', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'correct-horse-battery',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('regenerates the session on login to prevent fixation', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    $this->get(route('login'));
    $before = session()->getId();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'correct-horse-battery',
    ]);

    expect(session()->getId())->not->toBe($before);
});

it('rejects a wrong password with a translated message', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong',
    ])->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('remembers a user who asks to stay logged in', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'correct-horse-battery',
        'remember' => '1',
    ]);

    expect($user->fresh()->remember_token)->not->toBeNull();
});

it('throttles repeated failed logins with a translated message', function () {
    $user = verifiedUser(['password' => Hash::make('correct-horse-battery')]);

    foreach (range(1, 5) as $ignored) {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
    }

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'correct-horse-battery',
    ]);

    $response->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))
        ->toContain(mb_substr(__('auth.throttle', ['seconds' => '']), 0, 20));

    $this->assertGuest();

    RateLimiter::clear(Str::transliterate(Str::lower($user->email).'|127.0.0.1'));
});

it('logs a user out and invalidates the session', function () {
    $user = verifiedUser();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('status', __('auth.logout.done'));

    $this->assertGuest();
});

it('keeps guests out of the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('keeps authenticated users away from the login screen', function () {
    $this->actingAs(verifiedUser())->get(route('login'))->assertRedirect();
});
