<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

it('shows the registration screen', function () {
    $this->get(route('register'))
        ->assertSuccessful()
        ->assertSee(__('auth.register.heading'));
});

it('registers a new account and asks for email confirmation', function () {
    Notification::fake();
    Event::fake([Registered::class]);

    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'ana@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect(route('verification.notice'));

    $user = User::whereEmail('ana@example.test')->sole();

    expect($user->name)->toBe('Ana Ferreira')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->password)->not->toBe('correct-horse-battery');

    $this->assertAuthenticatedAs($user);
    Event::assertDispatched(Registered::class);
});

it('stores the visitor\'s chosen language on the new account', function () {
    Notification::fake();

    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'ana@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ]);

    expect(User::whereEmail('ana@example.test')->sole()->locale)->toBe('pt-PT');
});

it('lowercases and trims the email address', function () {
    Notification::fake();

    $this->post(route('register'), [
        'name' => '  Ana Ferreira ',
        'email' => '  ANA@Example.test ',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ]);

    expect(User::whereEmail('ana@example.test')->exists())->toBeTrue();
});

it('rejects a duplicate email address', function () {
    verifiedUser(['email' => 'ana@example.test']);

    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'ana@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertSessionHasErrors('email');
});

it('requires a matching password confirmation', function () {
    $this->post(route('register'), [
        'name' => 'Ana Ferreira',
        'email' => 'ana@example.test',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');

    expect(User::whereEmail('ana@example.test')->exists())->toBeFalse();
});

it('validates required registration fields', function (array $payload, string $field) {
    $this->post(route('register'), $payload)->assertSessionHasErrors($field);
})->with([
    'missing name' => [['email' => 'a@example.test', 'password' => 'secret-secret', 'password_confirmation' => 'secret-secret'], 'name'],
    'missing email' => [['name' => 'Ana', 'password' => 'secret-secret', 'password_confirmation' => 'secret-secret'], 'email'],
    'invalid email' => [['name' => 'Ana', 'email' => 'not-an-email', 'password' => 'secret-secret', 'password_confirmation' => 'secret-secret'], 'email'],
    'missing password' => [['name' => 'Ana', 'email' => 'a@example.test'], 'password'],
]);
