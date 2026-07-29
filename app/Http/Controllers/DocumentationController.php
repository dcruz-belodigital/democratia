<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\MarkdownCollection;
use App\Support\MarkdownLibrary;
use App\Support\MarkdownPagePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DocumentationController
{
    private const COLLECTION = MarkdownCollection::Documentation;

    public function __construct(
        private readonly MarkdownLibrary $library,
        private readonly MarkdownPagePresenter $presenter,
    ) {}

    public function index(): RedirectResponse
    {
        $first = $this->library->first(self::COLLECTION);

        if ($first === null) {
            throw new NotFoundHttpException;
        }

        return redirect()->route(self::COLLECTION->pageRoute(), $first->slug);
    }

    public function show(string $page): View
    {
        return view('markdown.show', $this->presenter->present(self::COLLECTION, $page));
    }
}
