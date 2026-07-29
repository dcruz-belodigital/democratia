<?php

declare(strict_types=1);

use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('shows the verification notice to an unconfirmed account', function () {
    $this->actingAs(unverifiedUser())
        ->get(route('verification.notice'))
        ->assertSuccessful()
        ->assertSee(__('auth.verify_email.heading'));
});

it('sends a confirmed account straight to the dashboard', function () {
    $this->actingAs(verifiedUser())
        ->get(route('verification.notice'))
        ->assertRedirect(route('dashboard'));
});

it('confirms an email address through a signed link', function () {
    Event::fake([Verified::class]);

    $user = unverifiedUser();

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->getKey(),
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

it('rejects an unsigned verification link', function () {
    $user = unverifiedUser();

    $this->actingAs($user)
        ->get(route('verification.verify', ['id' => $user->getKey(), 'hash' => sha1($user->email)]))
        ->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('resends the confirmation link on request', function () {
    Notification::fake();

    $user = unverifiedUser();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertSessionHas('status', __('auth.verify_email.sent'));

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('blocks poll creation until the email address is confirmed', function () {
    $this->actingAs(unverifiedUser())
        ->get(route('polls.create'))
        ->assertRedirect(route('verification.notice'));
});

it('blocks the dashboard until the email address is confirmed', function () {
    $this->actingAs(unverifiedUser())
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));
});

it('shows a confirmation banner to an unconfirmed account', function () {
    $this->actingAs(unverifiedUser())
        ->get(route('notifications.index'))
        ->assertSuccessful()
        ->assertSee(__('auth.verify_email.banner'));
});
