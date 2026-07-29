<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MarkdownCollection;
use App\Support\MarkdownLibrary;
use App\Support\MarkdownPagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ChangelogController
{
    private const COLLECTION = MarkdownCollection::Changelog;

    public function __construct(
        private readonly MarkdownLibrary $library,
        private readonly MarkdownPagePresenter $presenter,
    ) {}

    /**
     * The changelog is ordered newest first, so its first page is the most
     * recent release.
     */
    public function index(): RedirectResponse
    {
        $latest = $this->library->first(self::COLLECTION);

        if ($latest === null) {
            throw new NotFoundHttpException;
        }

        return redirect()->route(self::COLLECTION->pageRoute(), $latest->slug);
    }

    public function show(string $page): View
    {
        return view('markdown.show', $this->presenter->present(self::COLLECTION, $page));
    }
}
