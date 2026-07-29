<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The sets of markdown-authored pages the application publishes.
 *
 * Both collections are rendered by the same loader, the same controller shape and
 * the same view, so the documentation and the changelog stay identical in
 * structure and styling. Adding a third collection means adding a case here.
 */
enum MarkdownCollection: string
{
    case Documentation = 'documentation';
    case Changelog = 'changelog';

    public function label(): string
    {
        return __('docs.collections.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('docs.collections.'.$this->value.'.description');
    }

    /**
     * The directory under resources/markdown that holds this collection.
     */
    public function directory(): string
    {
        return resource_path('markdown/'.$this->value);
    }

    public function indexRoute(): string
    {
        return match ($this) {
            self::Documentation => 'docs.index',
            self::Changelog => 'changelog.index',
        };
    }

    public function pageRoute(): string
    {
        return match ($this) {
            self::Documentation => 'docs.show',
            self::Changelog => 'changelog.show',
        };
    }

    /**
     * The changelog reads newest first; documentation reads front to back.
     */
    public function isNewestFirst(): bool
    {
        return $this === self::Changelog;
    }

    /**
     * Whether the sidebar groups pages under section headings. A changelog is a
     * flat list of releases and needs none.
     */
    public function hasSections(): bool
    {
        return $this === self::Documentation;
    }
}
