<?php

declare(strict_types=1);

use App\Models\Poll;
use App\Notifications\PollInvitationNotification;
use App\Support\LocaleResolver;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Support\Facades\Notification;

it('defaults to English', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('Decide together, without the noise.', escape: false);

    expect(app()->getLocale())->toBe('en');
});

it('falls back to English for anything missing', function () {
    expect(config('app.fallback_locale'))->toBe('en');
});

it('lets a guest switch to European Portuguese from the interface', function () {
    $this->from(route('home'))
        ->post(route('locale.update'), ['locale' => 'pt-PT'])
        ->assertRedirect(route('home'))
        ->assertSessionHas('status', 'Idioma atualizado.');

    // Asserted through the translator rather than against a literal, so editing
    // the copy does not break the test that proves the locale switched.
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.landing.hero_title', [], 'pt-PT'), escape: false)
        ->assertDontSee(__('app.landing.hero_title', [], 'en'), escape: false);
});

it('persists a guest choice in the session and a cookie', function () {
    $response = $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $response->assertCookie(config('democratia.locale_cookie.name'), 'pt-PT');

    expect(session(LocaleResolver::SESSION_KEY))->toBe('pt-PT');
});

it('persists the choice on the account for an authenticated user', function () {
    $user = verifiedUser();

    $this->actingAs($user)->post(route('locale.update'), ['locale' => 'pt-PT']);

    expect($user->fresh()->locale)->toBe('pt-PT');
});

it('prefers the account preference over a stale cookie', function () {
    $user = verifiedUser(['locale' => 'pt-PT']);

    $this->actingAs($user)
        ->withCookie(config('democratia.locale_cookie.name'), 'en')
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('Painel', escape: false);
});

it('rejects an unsupported locale', function () {
    $this->post(route('locale.update'), ['locale' => 'de'])->assertSessionHasErrors('locale');
});

it('returns the visitor to a safe application page', function () {
    $this->get(route('login'));

    $this->post(route('locale.update'), ['locale' => 'pt-PT'])
        ->assertRedirect(route('login'));
});

it('ignores an off-site referer when redirecting back', function () {
    $this->from('https://evil.example/phishing')
        ->post(route('locale.update'), ['locale' => 'pt-PT'])
        ->assertRedirect(url('/'));
});

it('renders every important page in both locales', function (string $locale) {
    $owner = verifiedUser(['locale' => $locale]);
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();
    optionsFor($poll, ['First option', 'Second option']);

    // The landing page is a guest page: an authenticated visitor is redirected
    // to their dashboard, so it is checked separately.
    $this->get(route('home'))->assertSuccessful();

    $pages = [
        route('dashboard'),
        route('polls.public.index'),
        route('polls.create'),
        route('polls.show', $poll),
        route('polls.edit', $poll),
        route('polls.options.index', $poll),
        route('notifications.index'),
        route('profile.edit'),
        route('poll.show', $poll),
    ];

    foreach ($pages as $page) {
        $this->actingAs($owner)->get($page)->assertSuccessful();
    }
})->with([['en'], ['pt-PT']]);

it('renders authentication screens in both locales', function (string $locale) {
    $this->post(route('locale.update'), ['locale' => $locale]);

    foreach ([route('login'), route('register'), route('password.request')] as $page) {
        $this->get($page)->assertSuccessful();
    }
})->with([['en'], ['pt-PT']]);

it('translates validation messages', function () {
    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $this->post(route('register'), [])->assertSessionHasErrors([
        'name' => 'O campo nome é obrigatório.',
    ]);
});

it('translates authentication failures', function () {
    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $this->post(route('login'), ['email' => 'nobody@example.test', 'password' => 'wrong'])
        ->assertSessionHasErrors([
            'email' => 'Estas credenciais não correspondem aos nossos registos.',
        ]);
});

it('exposes the account language so Laravel localises notifications', function () {
    $invitee = verifiedUser(['locale' => 'pt-PT']);

    expect($invitee)->toBeInstanceOf(HasLocalePreference::class)
        ->and($invitee->preferredLocale())->toBe('pt-PT');
});

it('renders notification content in the active language', function () {
    $owner = verifiedUser(['name' => 'Rui']);
    $invitee = verifiedUser(['locale' => 'pt-PT']);
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->create(['title' => 'Jantar de equipa']);

    $notification = new PollInvitationNotification($poll, $owner);

    $english = $notification->toMail($invitee);

    app()->setLocale('pt-PT');
    $portuguese = $notification->toMail($invitee);
    app()->setLocale('en');

    expect($english->subject)->toContain('You were invited')
        ->and($portuguese->subject)->toContain('Foi convidado')
        ->and($portuguese->subject)->toContain('Jantar de equipa');
});

it('queues poll notifications so a slow mail server cannot block a request', function () {
    Notification::fake();

    $owner = verifiedUser();
    $invitee = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->privateVisibility()->create();

    $notification = new PollInvitationNotification($poll, $owner);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->via($invitee))->toBe(['database', 'mail']);
});

it('translates pagination controls', function () {
    expect(__('pagination.next', [], 'pt-PT'))->toBe('Seguinte &raquo;');
});
