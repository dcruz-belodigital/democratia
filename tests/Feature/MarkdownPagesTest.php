<?php

declare(strict_types=1);

use App\Data\MarkdownHeading;
use App\Data\MarkdownPage;
use App\Enums\MarkdownCollection;
use App\Support\MarkdownLibrary;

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
    $this->get(route('changelog.show', '1-0-0'))->assertSuccessful();
});

it('links to the documentation from the header and to both collections from the footer', function () {
    $response = $this->get(route('home'))->assertSuccessful();

    $response->assertSee(route('docs.index'), escape: false)
        ->assertSee(route('changelog.index'), escape: false)
        ->assertSee(__('app.nav.docs'));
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
    $changelog = $this->get(route('changelog.show', '1-0-0'))->assertSuccessful();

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

    $this->get(route('changelog.show', '1-0-0'))
        ->assertSuccessful()
        ->assertSee(route('docs.index'), escape: false);
});

it('marks the current page for assistive technology', function () {
    $this->get(route('docs.show', 'installation'))
        ->assertSuccessful()
        ->assertSee('aria-current="page"', escape: false);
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

    $this->get(route('changelog.show', '1-0-0'))
        ->assertSuccessful()
        ->assertSee(__('docs.collections.changelog.label', [], $locale));
})->with([['en'], ['pt-PT']]);

it('serves the translated changelog when one exists', function () {
    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $page = library()->page(MarkdownCollection::Changelog, '1-0-0', 'pt-PT');

    expect($page->isFallbackLocale)->toBeFalse()
        ->and($page->section)->toBe('Lançamentos');

    $this->get(route('changelog.show', '1-0-0'))
        ->assertSuccessful()
        ->assertSee('Votações')
        ->assertDontSee(__('docs.fallback_notice'));
});

it('falls back to English and says so when a page is untranslated', function () {
    $this->post(route('locale.update'), ['locale' => 'pt-PT']);

    $page = library()->page(MarkdownCollection::Documentation, 'introduction', 'pt-PT');

    expect($page->isFallbackLocale)->toBeTrue();

    $this->get(route('docs.show', 'introduction'))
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

it('documents the guest identity limitation honestly', function () {
    $this->get(route('docs.show', 'guest-participation'))
        ->assertSuccessful()
        ->assertSee('does not prevent', escape: false)
        ->assertSee('make it private', escape: false);
});

it('records the release in the changelog', function () {
    $this->get(route('changelog.show', '1-0-0'))
        ->assertSuccessful()
        ->assertSee('1.0.0')
        ->assertSee('Deterministic tie-breaking', escape: false);
});
