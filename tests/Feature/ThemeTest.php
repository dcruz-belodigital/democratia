<?php

declare(strict_types=1);

use App\Enums\ThemePreference;

it('offers light, dark and system modes', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('themes.light'))
        ->assertSee(__('themes.dark'))
        ->assertSee(__('themes.system'));
});

it('defaults to following the operating system', function () {
    // System mode renders no data-theme attribute at all, which leaves the
    // stylesheet's prefers-color-scheme rules in charge.
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertDontSee('data-theme=', escape: false);

    expect(ThemePreference::System->documentAttribute())->toBeNull();
});

it('applies an explicit theme in the first byte of HTML, before any script runs', function (string $theme) {
    $response = $this->withCookie(config('democratia.theme_cookie.name'), $theme)->get(route('home'));

    $response->assertSuccessful()->assertSee('data-theme="'.$theme.'"', escape: false);

    // The attribute must precede the stylesheet and script tags so there is no
    // moment at which the wrong palette could paint.
    $html = $response->getContent();

    expect(strpos($html, 'data-theme'))->toBeLessThan(strpos($html, '<script'));
})->with([['light'], ['dark']]);

it('persists a guest choice in a cookie', function () {
    $this->from(route('home'))
        ->post(route('theme.update'), ['theme' => 'dark'])
        ->assertRedirect(route('home'))
        ->assertCookie(config('democratia.theme_cookie.name'), 'dark')
        ->assertSessionHas('status', __('app.theme.updated'));
});

it('persists the choice on the account for an authenticated user', function () {
    $user = verifiedUser();

    $this->actingAs($user)->post(route('theme.update'), ['theme' => 'dark']);

    expect($user->fresh()->themePreference())->toBe(ThemePreference::Dark);
});

it('prefers the account preference over the cookie', function () {
    $user = verifiedUser(['theme' => ThemePreference::Dark]);

    $this->actingAs($user)
        ->withCookie(config('democratia.theme_cookie.name'), 'light')
        ->get(route('dashboard'))
        ->assertSee('data-theme="dark"', escape: false);
});

it('rejects an unknown theme', function () {
    $this->post(route('theme.update'), ['theme' => 'neon'])->assertSessionHasErrors('theme');
});

it('keeps theme and language independent', function () {
    $user = verifiedUser(['locale' => 'pt-PT', 'theme' => ThemePreference::Dark]);

    $this->actingAs($user)->post(route('theme.update'), ['theme' => 'light']);

    expect($user->fresh()->locale)->toBe('pt-PT')
        ->and($user->fresh()->themePreference())->toBe(ThemePreference::Light);
});

it('drives every colour from a shared token layer rather than duplicated views', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('--surface')
        ->toContain('prefers-color-scheme: dark')
        ->toContain(":root[data-theme='dark']")
        ->toContain('@theme inline')
        // A single focus treatment shared by both themes.
        ->toContain(':focus-visible');
});
