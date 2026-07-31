<?php

declare(strict_types=1);

use App\Models\Poll;

/**
 * The home page belongs to everybody. It used to redirect signed-in visitors to
 * their dashboard, which made "what is this?" unanswerable without signing out and
 * meant the page could not be linked to. These tests keep that from coming back.
 */
it('serves the home page to a visitor with no account', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.landing.hero_title'));
});

it('serves the home page to a signed-in user without redirecting', function () {
    $this->actingAs(verifiedUser())
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.landing.hero_title'));
});

it('adapts the calls to action to whether somebody is signed in', function () {
    // A visitor is asked to register and to look around.
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.landing.cta_primary'))
        ->assertSee(__('app.landing.cta_secondary'))
        ->assertDontSee(__('app.landing.cta_dashboard'));

    // Somebody with an account is pointed at their own next steps instead.
    $this->actingAs(verifiedUser())
        ->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('app.landing.cta_dashboard'))
        ->assertSee(__('app.nav.create_poll'))
        ->assertDontSee(__('app.landing.cta_primary'));
});

it('names Home in the navigation for a visitor', function () {
    // A visitor has no dashboard, so home is a destination worth naming.
    $this->get(route('home'))->assertSuccessful()->assertSee(__('app.nav.home'));
});

it('drops the Home link once signed in, leaving the wordmark as the way back', function () {
    /*
     * The nav is not the place for two links to the same page. Signed in, the dashboard
     * is the place to return to, and the wordmark already goes home — so naming Home
     * again only widens the bar.
     */
    $this->actingAs(verifiedUser())->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee(__('app.nav.home'))
        // Still reachable, and still a link.
        ->assertSee('href="'.route('home').'"', false);
});

it('links the wordmark to the home page on every shell', function () {
    $owner = verifiedUser();
    $poll = Poll::factory()->forOwner($owner)->collectingOptions()->create();

    foreach ([route('dashboard'), route('polls.show', $poll), route('profile.edit')] as $route) {
        $html = $this->actingAs($owner)->get($route)->assertSuccessful()->getContent();

        expect($html)->toContain('href="'.route('home').'"');
    }
});

it('keeps the dashboard a separate destination from home', function () {
    $user = verifiedUser();

    $this->actingAs($user)->get(route('home'))->assertSuccessful()->assertSee(__('app.nav.dashboard'));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee(__('dashboard.heading', ['name' => $user->name]));
});

it('reaches home from the mobile navigation too', function () {
    // One markup pass serves both navigations, so a visitor's mobile panel carries the
    // same links rather than a reduced set.
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect(substr_count($html, 'href="'.route('home').'"'))->toBeGreaterThan(1);
});
