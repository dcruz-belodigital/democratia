<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\Polls\PollFilters;
use App\Queries\Polls\RelevantPollsQuery;
use App\Support\CollectionFragment;
use App\Support\CollectionViewPreference;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * One collection of everything that concerns the signed-in reader, filtered and
 * sorted from the query string rather than split into fixed sections.
 */
class DashboardController
{
    public function __invoke(
        Request $request,
        RelevantPollsQuery $polls,
        CollectionViewPreference $viewPreference,
        CollectionFragment $fragment,
    ): View {
        $user = $request->user();
        $filters = PollFilters::fromRequest($request->query());
        $mode = $viewPreference->resolve($request);

        // The refresh control re-requests this exact URL with an AJAX header, so the
        // fragment inherits every filter without either side restating them.
        return $fragment->render($request, 'dashboard', 'polls.fragments.collection', [
            'polls' => $polls->paginate($user, $filters),
            'filters' => $filters,
            'mode' => $mode,
            'needsActionCount' => $polls->countNeedingAction($user),
            'route' => route('dashboard'),
            'searchPlaceholder' => __('dashboard.search_placeholder'),
            'emptyMessage' => $filters->isEmpty() ? __('dashboard.empty') : __('dashboard.empty_filtered'),
        ]);
    }
}
