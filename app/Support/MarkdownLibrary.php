<?php

declare(strict_types=1);

namespace App\Support;

use App\Data\MarkdownHeading;
use App\Data\MarkdownPage;
use App\Enums\MarkdownCollection;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Loads the markdown files that make up the documentation and the changelog.
 *
 * File naming carries the ordering: `NN-slug.md`, where `NN` sorts the page and
 * `slug` becomes its URL. Three optional front-matter keys are recognised —
 * `title`, `section` and `summary` — parsed with a deliberately small reader so
 * the loader depends on nothing beyond the framework.
 *
 * Each collection may be translated by adding a locale directory beside `en`.
 * A locale with no file for a page falls back to English, and the page records
 * that it did so, which lets the view say as much rather than pretend.
 */
final class MarkdownLibrary
{
    private const FILE_PATTERN = '/^(\d+)-(.+)\.md$/';

    /**
     * @return Collection<int, MarkdownPage>
     */
    public function pages(MarkdownCollection $collection, ?string $locale = null): Collection
    {
        $locale ??= app()->getLocale();

        return $this->cached($collection, $locale, function () use ($collection, $locale): Collection {
            $pages = $this->read($collection, $locale);

            return $collection->isNewestFirst()
                ? $pages->sortByDesc->order
                : $pages->sortBy->order;
        });
    }

    public function page(MarkdownCollection $collection, string $slug, ?string $locale = null): ?MarkdownPage
    {
        return $this->pages($collection, $locale)
            ->firstWhere(fn (MarkdownPage $page): bool => $page->slug === $slug);
    }

    public function first(MarkdownCollection $collection, ?string $locale = null): ?MarkdownPage
    {
        return $this->pages($collection, $locale)->first();
    }

    /**
     * The pages either side of the given one, for the previous / next links.
     *
     * @return array{previous: MarkdownPage|null, next: MarkdownPage|null}
     */
    public function neighbours(MarkdownCollection $collection, MarkdownPage $page, ?string $locale = null): array
    {
        $ordered = $this->pages($collection, $locale)->values();
        $index = $ordered->search(fn (MarkdownPage $candidate): bool => $candidate->slug === $page->slug);

        if ($index === false) {
            return ['previous' => null, 'next' => null];
        }

        return [
            'previous' => $ordered->get($index - 1),
            'next' => $ordered->get($index + 1),
        ];
    }

    /**
     * Pages grouped under their section heading, in page order.
     *
     * @return Collection<string, Collection<int, MarkdownPage>>
     */
    public function sections(MarkdownCollection $collection, ?string $locale = null): Collection
    {
        return $this->pages($collection, $locale)
            ->groupBy(fn (MarkdownPage $page): string => $page->section ?? '');
    }

    /**
     * Every page of a collection in the requested locale, falling back to English
     * **per page** rather than per collection.
     *
     * The distinction matters as soon as a translation is partial, which it always
     * is while one is in progress. Falling back per directory would mean a locale
     * that has translated three of twenty pages shows only those three: the other
     * seventeen would vanish from the sidebar and 404 by URL. Filling the gaps from
     * English instead keeps every page reachable in every locale, and each borrowed
     * page carries `isFallbackLocale` so the view can say so rather than pretend.
     *
     * @return Collection<int, MarkdownPage>
     */
    private function read(MarkdownCollection $collection, string $locale): Collection
    {
        $fallback = (string) config('app.fallback_locale');
        $translated = $this->readDirectory($collection->directory().'/'.$locale, isFallbackLocale: false);

        if ($locale === $fallback) {
            return $translated;
        }

        $translatedSlugs = $translated->map(fn (MarkdownPage $page): string => $page->slug)->all();

        return $translated
            ->concat($this->readDirectory($collection->directory().'/'.$fallback, isFallbackLocale: true)
                ->reject(fn (MarkdownPage $page): bool => in_array($page->slug, $translatedSlugs, true)))
            ->values();
    }

    /**
     * @return Collection<int, MarkdownPage>
     */
    private function readDirectory(string $directory, bool $isFallbackLocale): Collection
    {
        if (! File::isDirectory($directory)) {
            return collect();
        }

        return collect(File::files($directory))
            ->filter(fn ($file): bool => preg_match(self::FILE_PATTERN, $file->getFilename()) === 1)
            ->map(fn ($file): MarkdownPage => $this->parse(
                $file->getFilename(),
                File::get($file->getPathname()),
                $isFallbackLocale,
            ))
            ->values();
    }

    private function parse(string $filename, string $contents, bool $isFallbackLocale): MarkdownPage
    {
        preg_match(self::FILE_PATTERN, $filename, $matches);

        [$frontMatter, $body] = $this->splitFrontMatter($contents);

        $slug = $matches[2];

        return new MarkdownPage(
            slug: $slug,
            title: $frontMatter['title'] ?? Str::headline($slug),
            section: $frontMatter['section'] ?? null,
            summary: $frontMatter['summary'] ?? null,
            html: $this->render($body),
            headings: $this->headings($body),
            order: (int) $matches[1],
            isFallbackLocale: $isFallbackLocale,
            releasedOn: $this->releaseDate($frontMatter['date'] ?? null),
        );
    }

    /**
     * Parses a `date:` front-matter value, which changelog entries carry instead of
     * a version number.
     *
     * Strict about the format on purpose: an unparseable date becomes null and the
     * page falls back to showing its raw title, rather than throwing and taking the
     * whole collection down because one file has a typo.
     */
    private function releaseDate(?string $value): ?CarbonImmutable
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * Reads a leading `---` delimited block of `key: value` lines. Anything more
     * elaborate than that belongs in the page body, not its front matter.
     *
     * @return array{0: array<string, string>, 1: string}
     */
    private function splitFrontMatter(string $contents): array
    {
        $contents = ltrim(str_replace("\r\n", "\n", $contents));

        if (! str_starts_with($contents, "---\n")) {
            return [[], $contents];
        }

        $end = strpos($contents, "\n---", 3);

        if ($end === false) {
            return [[], $contents];
        }

        $block = substr($contents, 4, $end - 3);
        $body = ltrim(substr($contents, $end + 4));
        $frontMatter = [];

        foreach (preg_split('/\n/', $block) ?: [] as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = explode(':', $line, 2);

            $frontMatter[trim($key)] = trim(trim($value), '"\'');
        }

        return [$frontMatter, $body];
    }

    /**
     * Renders the body, then gives every second and third level heading an id
     * that matches the anchor the "on this page" list links to.
     *
     * Raw HTML in a source file is stripped rather than trusted, so a stray tag
     * in a documentation page can never become markup.
     */
    private function render(string $body): string
    {
        $html = Str::markdown($body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return preg_replace_callback(
            '/<h([23])>(.*?)<\/h\1>/s',
            fn (array $match): string => sprintf(
                '<h%1$s id="%2$s">%3$s</h%1$s>',
                $match[1],
                $this->anchor(strip_tags($match[2])),
                $match[2],
            ),
            $html,
        ) ?? $html;
    }

    /**
     * @return array<int, MarkdownHeading>
     */
    private function headings(string $body): array
    {
        $headings = [];
        $inFence = false;

        foreach (preg_split('/\n/', $body) ?: [] as $line) {
            if (str_starts_with(trim($line), '```')) {
                $inFence = ! $inFence;

                continue;
            }

            if ($inFence || preg_match('/^(#{2,3})\s+(.+?)\s*$/', $line, $matches) !== 1) {
                continue;
            }

            $title = trim(preg_replace('/[`*_]/', '', $matches[2]) ?? $matches[2]);

            $headings[] = new MarkdownHeading(
                level: mb_strlen($matches[1]),
                title: $title,
                anchor: $this->anchor($title),
            );
        }

        return $headings;
    }

    private function anchor(string $title): string
    {
        return Str::slug(html_entity_decode(strip_tags($title)));
    }

    /**
     * Parsing and rendering is skipped on repeat requests in production. The key
     * carries the newest file timestamp, so editing a page invalidates the cache
     * on its own — there is no command to remember to run.
     *
     * @param  callable(): Collection<int, MarkdownPage>  $resolve
     * @return Collection<int, MarkdownPage>
     */
    private function cached(MarkdownCollection $collection, string $locale, callable $resolve): Collection
    {
        if (! app()->isProduction()) {
            return $resolve();
        }

        $key = sprintf('markdown:%s:%s:%d', $collection->value, $locale, $this->lastModifiedAt($collection));

        return Cache::remember($key, now()->addDay(), $resolve);
    }

    private function lastModifiedAt(MarkdownCollection $collection): int
    {
        if (! File::isDirectory($collection->directory())) {
            return 0;
        }

        return collect(File::allFiles($collection->directory()))
            ->map(fn ($file): int => $file->getMTime())
            ->max() ?? 0;
    }
}
