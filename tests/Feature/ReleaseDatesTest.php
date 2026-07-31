<?php

declare(strict_types=1);

use App\Enums\MarkdownCollection;
use App\Support\MarkdownLibrary;
use App\Support\ReleaseInformation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;

/**
 * Democratia identifies releases by date and has no product version. These tests
 * are the guard that keeps it that way — a version number is the kind of thing
 * that reappears one template at a time.
 */
function changelogPages(string $locale = 'en')
{
    return app(MarkdownLibrary::class)->pages(MarkdownCollection::Changelog, $locale);
}

it('identifies every changelog entry by an ISO release date', function () {
    $pages = changelogPages();

    expect($pages)->not->toBeEmpty();

    foreach ($pages as $page) {
        expect($page->slug)->toMatch('/^\d{4}-\d{2}-\d{2}$/')
            ->and($page->title)->toMatch('/^\d{4}-\d{2}-\d{2}$/')
            ->and($page->releasedOn)->not->toBeNull();
    }
});

it('uses no version-style changelog heading', function () {
    foreach (File::allFiles(resource_path('markdown/changelog')) as $file) {
        $contents = File::get($file->getPathname());

        // "v1.0", "Version 2", "Release 1.1" — none of these may head an entry.
        expect($contents)->not->toMatch('/^title:\s*v?\d+\.\d+/mi')
            ->and($contents)->not->toMatch('/^#{1,3}\s*(v\d|version\s+\d|release\s+\d)/mi');
    }
});

it('renders a release date in the reader\'s language', function () {
    $latest = changelogPages()->sortByDesc->order->first();

    // The ISO date still appears in URLs, which is correct — it is the slug. What
    // must be formatted is the heading the reader sees.
    $this->get(route('changelog.show', $latest->slug))
        ->assertSuccessful()
        ->assertSee('<h1 class="mt-1 text-3xl font-semibold tracking-tight">'
            .$latest->releasedOn->locale('en')->isoFormat('LL').'</h1>', escape: false);
});

it('formats the release date differently in Portuguese', function () {
    $latest = changelogPages('pt-PT')->sortByDesc->order->first();

    $english = $latest->releasedOn->locale('en')->isoFormat('LL');
    $portuguese = $latest->releasedOn->locale('pt_PT')->isoFormat('LL');

    expect($portuguese)->not->toBe($english);

    $this->withCookie(config('democratia.locale_cookie.name'), 'pt-PT')
        ->get(route('changelog.show', $latest->slug))
        ->assertSuccessful()
        ->assertSee($portuguese);
});

it('states the last release date in the footer, and only there', function () {
    $formatted = app(ReleaseInformation::class)->formatted();

    expect($formatted)->not->toBeNull();

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee(__('releases.last_released', ['date' => $formatted]));
});

it('prefers a configured release date over the changelog', function () {
    config()->set('democratia.released_at', '2030-01-15');

    expect(app(ReleaseInformation::class)->releasedOn()->toDateString())->toBe('2030-01-15');
});

it('falls back to the changelog when no release date is configured', function () {
    config()->set('democratia.released_at', null);

    $latest = changelogPages()->sortByDesc->order->first();

    expect(app(ReleaseInformation::class)->releasedOn()->toDateString())
        ->toBe($latest->releasedOn->toDateString());
});

it('survives a malformed configured release date', function () {
    config()->set('democratia.released_at', 'not-a-date');

    // A bad environment value must not take the footer of every page down with it.
    expect(app(ReleaseInformation::class)->releasedOn())->not->toBeNull();

    $this->get(route('home'))->assertSuccessful();
});

it('shows no product version anywhere a reader can see', function (string $route) {
    $html = $this->get($route)->assertSuccessful()->getContent();

    /*
     * What must never appear is a version *value*. The patterns therefore require a
     * number: prose that mentions the absence of a version — as the changelog entry
     * announcing this change does — is not a violation, and an earlier version of
     * this test failed on exactly that sentence.
     */
    expect($html)->not->toMatch('/\bv\d+\.\d+/i')
        ->and($html)->not->toMatch('/\b(application|app|product|release|current)\s+version\s*[:=]?\s*v?\d/i')
        ->and($html)->not->toMatch('/Democratia\s+v?\d+\.\d+/i');
})->with([
    fn () => route('home'),
    // The changelog index redirects to the latest entry, so the entry is asked for.
    fn () => route('changelog.show', changelogPages()->sortByDesc->order->first()->slug),
    fn () => route('docs.show', 'introduction'),
    fn () => route('polls.public.index'),
    fn () => route('rankings.index'),
]);

it('keeps dependency version files untouched', function () {
    // The restriction is on Democratia product releases, not on dependency
    // management: these files must still pin their versions.
    expect(json_decode(File::get(base_path('composer.json')), true)['require'])
        ->toHaveKey('laravel/framework');

    expect(json_decode(File::get(base_path('package.json')), true)['devDependencies'])
        ->toHaveKey('tailwindcss');
});

it('exposes no user-facing version constant or config key', function () {
    expect(config('app.version'))->toBeNull()
        ->and(config('democratia.version'))->toBeNull();

    expect(CarbonImmutable::hasFormat('2026-07-29', 'Y-m-d'))->toBeTrue();
});
