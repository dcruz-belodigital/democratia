<?php

declare(strict_types=1);

use App\Data\MarkdownHeading;
use App\Data\MarkdownPage;
use App\Enums\MarkdownCollection;
use App\Enums\PointRule;
use App\Support\MarkdownLibrary;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function library(): MarkdownLibrary
{
    return app(MarkdownLibrary::class);
}

/**
 * @return array<int, array<int, string>>
 */
function documentationSlugs(): array
{
    return collect(glob(dirname(__DIR__, 2).'/resources/markdown/documentation/en/*.md'))
        ->map(fn (string $file): array => [preg_replace('/^\d+-/', '', basename($file, '.md'))])
        ->all();
}

/**
 * The slug of the earliest changelog entry.
 *
 * Releases are identified by date, and the set of dates will grow, so tests ask
 * for one rather than naming it — hardcoding `1-0-0` is exactly what broke when
 * versions became dates.
 */
function firstReleaseSlug(): string
{
    return library()
        ->pages(MarkdownCollection::Changelog)
        ->sortBy->order
        ->first()
        ->slug;
}

/*
|--------------------------------------------------------------------------
| Navigation
|--------------------------------------------------------------------------
*/

it('sends the documentation index to the first page', function () {
    $first = library()->first(MarkdownCollection::Documentation);

    $this->get(route('docs.index'))->assertRedirect(route('docs.show', $first->slug));
});

it('sends the changelog index to the most recent release', function () {
    $latest = library()->first(MarkdownCollection::Changelog);

    $this->get(route('changelog.index'))->assertRedirect(route('changelog.show', $latest->slug));
});

it('reads the changelog newest first', function () {
    expect(MarkdownCollection::Changelog->isNewestFirst())->toBeTrue()
        ->and(MarkdownCollection::Documentation->isNewestFirst())->toBeFalse();
});

it('is readable without an account', function () {
    $this->get(route('docs.index'))->assertRedirect();
    $this->get(route('docs.show', 'introduction'))->assertSuccessful();
    $this->get(route('changelog.show', firstReleaseSlug()))->assertSuccessful();
});

it('links to both collections from the footer and to neither from the header', function () {
    // Not the landing page: that one advertises the documentation in a card of its
    // own, which would satisfy the assertions below without the footer existing.
    $response = $this->get(route('polls.public.index'))->assertSuccessful();

    $response->assertSee(route('docs.index'), escape: false)
        ->assertSee(route('changelog.index'), escape: false);

    // Counted rather than merely seen. The top bar used to carry a documentation link
    // as well, and "the page links to the docs" stays true when it comes back.
    expect(substr_count($response->getContent(), 'href="'.route('docs.index').'"'))->toBe(1);
});

it('returns not found for a page that does not exist', function () {
    $this->get(route('docs.show', 'no-such-page'))->assertNotFound();
    $this->get(route('changelog.show', '9-9-9'))->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| Every page renders
|--------------------------------------------------------------------------
*/

it('renders every documentation page', function (string $slug) {
    $page = library()->page(MarkdownCollection::Documentation, $slug);

    expect($page)->not->toBeNull();

    $this->get(route('docs.show', $slug))
        ->assertSuccessful()
        ->assertSee($page->title)
        ->assertSee($page->summary);
})->with(fn () => documentationSlugs());

it('gives every documentation page a title, a section and a summary', function () {
    library()->pages(MarkdownCollection::Documentation)->each(function (MarkdownPage $page): void {
        expect($page->title)->not->toBeEmpty()
            ->and($page->section)->not->toBeNull()
            ->and($page->summary)->not->toBeEmpty();
    });
});

it('orders documentation pages by their filename prefix', function () {
    $orders = library()->pages(MarkdownCollection::Documentation)
        ->map(fn (MarkdownPage $page): int => $page->order)
        ->values()
        ->all();

    $sorted = $orders;
    sort($sorted);

    expect($orders)->toBe($sorted)
        ->and($orders)->toBe(array_unique($orders));
});

/*
|--------------------------------------------------------------------------
| Structure shared by both collections
|--------------------------------------------------------------------------
*/

it('renders the changelog with the same shell as the documentation', function () {
    $docs = $this->get(route('docs.show', 'introduction'))->assertSuccessful();
    $changelog = $this->get(route('changelog.show', firstReleaseSlug()))->assertSuccessful();

    // Both pages come from one view, so the same structural landmarks appear.
    foreach ([__('docs.nav.on_this_page'), 'class="prose"'] as $landmark) {
        $docs->assertSee($landmark, escape: false);
        $changelog->assertSee($landmark, escape: false);
    }

    $docs->assertSee(__('docs.collections.documentation.label'));
    $changelog->assertSee(__('docs.collections.changelog.label'));
});

it('groups the documentation sidebar into sections but leaves the changelog flat', function () {
    $this->get(route('docs.show', 'introduction'))
        ->assertSuccessful()
        ->assertSee('Getting started')
        ->assertSee('Running a poll')
        ->assertSee('Reference');

    expect(MarkdownCollection::Documentation->hasSections())->toBeTrue()
        ->and(MarkdownCollection::Changelog->hasSections())->toBeFalse();
});

it('lists every sibling page in the sidebar', function () {
    $response = $this->get(route('docs.show', 'introduction'))->assertSuccessful();

    library()->pages(MarkdownCollection::Documentation)->each(
        fn (MarkdownPage $page) => $response
            ->assertSee(route('docs.show', $page->slug), escape: false)
            ->assertSee($page->title),
    );
});

it('offers each collection a link to the other', function () {
    $this->get(route('docs.show', 'introduction'))
        ->assertSuccessful()
        ->assertSee(route('changelog.index'), escape: false);

    $this->get(route('changelog.show', firstReleaseSlug()))
        ->assertSuccessful()
        ->assertSee(route('docs.index'), escape: false);
});

it('marks the current page for assistive technology', function () {
    // Asks the library for a page rather than naming one, so removing or renaming a
    // documentation page cannot fail a test that is not about any particular page.
    $page = library()->pages(MarkdownCollection::Documentation)->get(1);

    $this->get(route('docs.show', $page->slug))
        ->assertSuccessful()
        ->assertSee('aria-current="page"', escape: false);
});

/*
|--------------------------------------------------------------------------
| Caching
|--------------------------------------------------------------------------
|
| Parsing is skipped on repeat requests in production and nowhere else, so the
| cached path is the one branch that cannot be exercised while developing. These
| tests run as production against a store that genuinely serialises, because the
| failure they guard against — a value that does not survive the round trip —
| appears on the *second* request after a deploy and on every page thereafter.
|
*/

/**
 * Production, plus a cache store that serialises rather than holding references.
 *
 * Two details make this honest. The array store the rest of the suite uses hands
 * back the very object it was given, so it would agree with every assertion below
 * while proving nothing — `serialize` turns it into a real round trip through
 * `serialize()`/`unserialize()`, which is where the allowlist applies.
 *
 * And the test database is prepared *before* the environment changes: the lazy
 * refresh runs `migrate:fresh`, which refuses to run unconfirmed in production and
 * would leave this and every later test in the process without its tables.
 */
function asProductionWithASerialisingCache(): void
{
    DB::table('users')->count();

    app()->detectEnvironment(fn (): string => 'production');

    config(['cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
}

it('reads back from the cache what it put in', function (MarkdownCollection $collection) {
    asProductionWithASerialisingCache();

    $miss = library()->pages($collection, 'en');
    $hit = library()->pages($collection, 'en');

    expect($hit->first())->toBeInstanceOf(MarkdownPage::class)
        ->and($hit->pluck('slug')->all())->toBe($miss->pluck('slug')->all())
        ->and($hit->pluck('title')->all())->toBe($miss->pluck('title')->all())
        // Release dates are Carbon instances nested inside the pages, and headings
        // are objects nested inside them again. Both have to come back as themselves.
        ->and($hit->pluck('releasedOn')->all())->toEqual($miss->pluck('releasedOn')->all())
        ->and($hit->flatMap->headings)->each->toBeInstanceOf(MarkdownHeading::class);
})->with([
    'documentation' => MarkdownCollection::Documentation,
    'changelog' => MarkdownCollection::Changelog,
]);

it('serves a page on the request after the one that filled the cache', function () {
    asProductionWithASerialisingCache();

    foreach ([route('docs.show', 'introduction'), route('changelog.show', firstReleaseSlug())] as $url) {
        $this->get($url)->assertSuccessful();
        $this->get($url)->assertSuccessful();
    }
});

/*
|--------------------------------------------------------------------------
| Previous and next
|--------------------------------------------------------------------------
*/

it('links forward and back through the documentation', function () {
    $pages = library()->pages(MarkdownCollection::Documentation)->values();
    $second = $pages->get(1);

    $response = $this->get(route('docs.show', $second->slug))->assertSuccessful();

    $response->assertSee(__('docs.nav.previous'))
        ->assertSee(__('docs.nav.next'))
        ->assertSee(route('docs.show', $pages->first()->slug), escape: false)
        ->assertSee(route('docs.show', $pages->get(2)->slug), escape: false);
});

it('has no previous link on the first page and no next link on the last', function () {
    $pages = library()->pages(MarkdownCollection::Documentation)->values();

    $first = library()->neighbours(MarkdownCollection::Documentation, $pages->first());
    $last = library()->neighbours(MarkdownCollection::Documentation, $pages->last());

    expect($first['previous'])->toBeNull()
        ->and($first['next'])->not->toBeNull()
        ->and($last['next'])->toBeNull()
        ->and($last['previous'])->not->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Markdown rendering
|--------------------------------------------------------------------------
*/

it('converts markdown to HTML', function () {
    $page = library()->page(MarkdownCollection::Documentation, 'voting-methods');

    expect($page->html)->toContain('<h2 id=')
        ->toContain('<table>')
        ->toContain('<code>')
        ->toContain('<li>')
        ->not->toContain('## ');
});

it('gives every heading an id that its contents entry links to', function () {
    library()->pages(MarkdownCollection::Documentation)->each(function (MarkdownPage $page): void {
        foreach ($page->headings as $heading) {
            expect($heading->anchor)->not->toBeEmpty()
                ->and($page->html)->toContain('id="'.$heading->anchor.'"');
        }
    });
});

it('renders the contents list with working anchors', function () {
    $page = library()->page(MarkdownCollection::Documentation, 'voting-methods');
    $response = $this->get(route('docs.show', 'voting-methods'))->assertSuccessful();

    $response->assertSee(__('docs.nav.on_this_page'));

    foreach ($page->headings as $heading) {
        $response->assertSee('#'.$heading->anchor, escape: false)
            ->assertSee($heading->title);
    }
});

it('ignores headings inside fenced code blocks', function () {
    $page = library()->page(MarkdownCollection::Documentation, 'poll-lifecycle');

    $titles = array_map(fn (MarkdownHeading $heading): string => $heading->title, $page->headings);

    // The lifecycle diagram is fenced and contains no headings, but a `#` line
    // inside a fence must never become a contents entry.
    expect($titles)->not->toContain('')
        ->and($titles)->toContain('Automatic transitions');
});

it('strips raw HTML rather than trusting a source file', function () {
    $directory = resource_path('markdown/documentation/en');
    $path = $directory.'/99-html-probe.md';

    file_put_contents($path, "---\ntitle: Probe\n---\n\n<script>alert(1)</script>\n\nPlain text.\n");

    try {
        $page = library()->page(MarkdownCollection::Documentation, 'html-probe');

        expect($page->html)->not->toContain('<script>')
            ->toContain('Plain text');
    } finally {
        unlink($path);
    }
});

it('falls back to a headline title when front matter omits one', function () {
    $directory = resource_path('markdown/documentation/en');
    $path = $directory.'/98-no-front-matter.md';

    file_put_contents($path, "Just a body.\n");

    try {
        $page = library()->page(MarkdownCollection::Documentation, 'no-front-matter');

        expect($page->title)->toBe('No Front Matter')
            ->and($page->section)->toBeNull()
            ->and($page->summary)->toBeNull();
    } finally {
        unlink($path);
    }
});

/*
|--------------------------------------------------------------------------
| Language and theme
|--------------------------------------------------------------------------
*/

it('renders both collections in both locales', function (string $locale) {
    $this->post(route('locale.update'), ['locale' => $locale]);

    $this->get(route('docs.show', 'introduction'))
        ->assertSuccessful()
        ->assertSee(__('docs.nav.on_this_page', [], $locale));

    $this->get(route('changelog.show', firstReleaseSlug()))
        ->assertSuccessful()
        ->assertSee(__('docs.collections.changelog.label', [], $locale));
})->with([['en'], ['pt-PT']]);

it('serves the translated changelog when one exists', function () {
    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $page = library()->page(MarkdownCollection::Changelog, firstReleaseSlug(), 'pt-PT');

    expect($page->isFallbackLocale)->toBeFalse()
        ->and($page->section)->toBe('Lançamentos');

    $this->get(route('changelog.show', firstReleaseSlug()))
        ->assertSuccessful()
        ->assertSee('Votações')
        ->assertDontSee(__('docs.fallback_notice'));
});

it('falls back to English and says so when a page is untranslated', function () {
    /*
     * The page is chosen dynamically rather than named. Naming one made this test
     * fail the moment that page was translated, which is backwards: translating a
     * page is progress, not a regression.
     */
    $borrowed = library()
        ->pages(MarkdownCollection::Documentation, 'pt-PT')
        ->first(fn ($page): bool => $page->isFallbackLocale);

    expect($borrowed)->not->toBeNull('every documentation page is translated — retire this test');

    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $this->get(route('docs.show', $borrowed->slug))
        ->assertSuccessful()
        ->assertSee(__('docs.fallback_notice'));
});

it('honours the theme like every other page', function (string $theme) {
    $this->withCookie(config('democratia.theme_cookie.name'), $theme)
        ->get(route('docs.show', 'introduction'))
        ->assertSuccessful()
        ->assertSee('data-theme="'.$theme.'"', escape: false);
})->with([['light'], ['dark']]);

/*
|--------------------------------------------------------------------------
| Content promises
|--------------------------------------------------------------------------
*/

it('falls back to English one page at a time', function () {
    $english = library()->pages(MarkdownCollection::Documentation, 'en');
    $portuguese = library()->pages(MarkdownCollection::Documentation, 'pt-PT');

    // A partial translation must not shorten the collection. Every page stays
    // reachable in every locale; the untranslated ones are borrowed from English.
    expect($portuguese->pluck('slug')->sort()->values()->all())
        ->toBe($english->pluck('slug')->sort()->values()->all());

    $translated = $portuguese->reject(fn ($page): bool => $page->isFallbackLocale);
    $borrowed = $portuguese->filter(fn ($page): bool => $page->isFallbackLocale);

    expect($translated)->not->toBeEmpty()
        ->and($borrowed)->not->toBeEmpty();
});

it('shows no fallback notice on a translated page', function () {
    $this->withCookie(config('democratia.locale_cookie.name'), 'pt-PT')
        ->get(route('docs.show', 'points'))
        ->assertSuccessful()
        ->assertDontSee(__('docs.fallback_notice', [], 'pt-PT'))
        ->assertSee('Limites diários', escape: false);
});

it('serves every documentation page in Portuguese', function (string $slug) {
    $this->withCookie(config('democratia.locale_cookie.name'), 'pt-PT')
        ->get(route('docs.show', $slug))
        ->assertSuccessful();
})->with(documentationSlugs());

it('documents the limits of the account requirement honestly', function () {
    $this->get(route('docs.show', 'accounts-and-participation'))
        ->assertSuccessful()
        ->assertSee('does not prevent', escape: false)
        ->assertSee('make it private', escape: false);
});

it('publishes every points rule with its exact value', function () {
    $response = $this->get(route('docs.show', 'points'))->assertSuccessful();

    // A scoring system nobody can predict is not a fair one, so each rule's
    // value has to be on the page and has to match the code.
    foreach (PointRule::cases() as $rule) {
        $response->assertSee((string) $rule->points());
    }

    $response->assertSee('15 points a day', escape: false)
        ->assertSee('10 points a day', escape: false);
});

it('documents how ties and the leaderboard opt-out work', function () {
    $this->get(route('docs.show', 'rankings'))
        ->assertSuccessful()
        ->assertSee('same rank', escape: false)
        ->assertSee('keep every point', escape: false);
});

it('documents the difference between a public poll and a listed one', function () {
    $this->get(route('docs.show', 'browsing-polls'))
        ->assertSuccessful()
        ->assertSee('Public is not the same as advertised', escape: false)
        ->assertSee('unlisted', escape: false);
});

it('records the release in the changelog', function () {
    $this->get(route('changelog.show', firstReleaseSlug()))
        ->assertSuccessful()
        // Identified by date, formatted for the reader's language.
        ->assertSee(CarbonImmutable::parse(firstReleaseSlug())->isoFormat('LL'))
        ->assertSee('Deterministic tie-breaking', escape: false);
});
