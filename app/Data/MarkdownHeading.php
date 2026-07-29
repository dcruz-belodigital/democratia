<?php

declare(strict_types=1);

namespace App\Data;

/**
 * One entry in a page's "on this page" list.
 */
final readonly class MarkdownHeading
{
    public function __construct(
        public int $level,
        public string $title,
        public string $anchor,
    ) {}
}
