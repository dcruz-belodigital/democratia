<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * A single markdown-authored page, already parsed and rendered.
 *
 * `html` is trusted output: it comes from a file in the repository, and the
 * converter is configured to strip any raw HTML the file might contain.
 */
final readonly class MarkdownPage
{
    /**
     * @param  array<int, MarkdownHeading>  $headings
     * @param  CarbonImmutable|null  $releasedOn  set for changelog entries, which are
     *                                            identified by release date rather than
     *                                            by a product version
     */
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $section,
        public ?string $summary,
        public string $html,
        public array $headings,
        public int $order,
        public bool $isFallbackLocale,
        public ?CarbonImmutable $releasedOn = null,
    ) {}

    /**
     * The heading and sidebar label for this page.
     *
     * A release is written in the source file as an ISO date, because that sorts,
     * greps and diffs predictably. It is *read* in the reader's own language, so
     * `2026-07-30` becomes "July 30, 2026" or "30 de julho de 2026" — decided here
     * rather than in each of the three templates that render a page title.
     */
    public function displayTitle(): string
    {
        return $this->releasedOn?->isoFormat('LL') ?? $this->title;
    }
}
