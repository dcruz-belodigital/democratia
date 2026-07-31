<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFactory;

/**
 * Chooses between a full page and just its collection, for the refresh controls.
 *
 * The trick worth explaining is what the refresh URL is: **the page's own full URL,
 * unchanged**. Filters, sorting, layout and page number are already in it, so
 * "preserve the current filters" is not a rule this has to remember to follow — it
 * is the same request, asked again, with one header set.
 *
 * That header is `X-Requested-With`, which the Alpine component sends and which
 * `Request::ajax()` reads. A reader who bookmarks or shares the URL gets the whole
 * page, because a browser does not send it. Nothing about the response varies on
 * anything else, so the page stays cacheable and indexable.
 */
final class CollectionFragment
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function render(Request $request, string $page, string $fragment, array $data): View
    {
        return ViewFactory::make($request->ajax() ? $fragment : $page, $data);
    }
}
