<?php

declare(strict_types=1);

namespace App\Data;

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
    ) {}
}
