<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Queries\Polls\PollFilters;
use App\Queries\Polls\PublicPollDirectoryQuery;
use App\Support\CollectionFragment;
use App\Support\CollectionViewPreference;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The public poll directory. No authentication, and none of the state lives in a
 * session: everything that shapes the page is in the query string, so a filtered
 * view can be linked, shared and indexed.
 */
class PublicPollDirectoryController
{
    public function __invoke(
        Request $request,
        PublicPollDirectoryQuery $polls,
        CollectionViewPreference $viewPreference,
        CollectionFragment $fragment,
    ): View {
        $filters = PollFilters::fromRequest($request->query());

        return $fragment->render($request, 'public.polls', 'polls.fragments.collection', [
            'polls' => $polls->paginate($filters, $request->user()),
            'filters' => $filters,
            'mode' => $viewPreference->resolve($request),
            'route' => route('polls.public.index'),
            'searchPlaceholder' => __('polls.public.search_placeholder'),
            'emptyMessage' => $filters->isEmpty() ? __('polls.public.empty') : __('polls.public.empty_filtered'),
        ]);
    }
}
