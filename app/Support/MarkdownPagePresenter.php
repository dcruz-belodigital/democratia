<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\MarkdownCollection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Assembles everything the shared markdown view needs: the page itself, the
 * sidebar, and the pages either side of it.
 *
 * Both the documentation and the changelog go through here, which is what keeps
 * the two identical in structure — there is one view and one set of view data.
 */
final class MarkdownPagePresenter
{
    public function __construct(private readonly MarkdownLibrary $library) {}

    /**
     * @return array<string, mixed>
     */
    public function present(MarkdownCollection $collection, string $slug): array
    {
        $page = $this->library->page($collection, $slug);

        if ($page === null) {
            throw new NotFoundHttpException;
        }

        return [
            'collection' => $collection,
            'page' => $page,
            'pages' => $this->library->pages($collection),
            'sections' => $collection->hasSections() ? $this->library->sections($collection) : null,
            ...$this->library->neighbours($collection, $page),
        ];
    }
}
