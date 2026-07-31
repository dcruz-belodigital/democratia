<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Poll;
use App\Queries\Polls\AdminPollQuery;
use App\Queries\Polls\PollFilters;
use App\Support\CollectionFragment;
use App\Support\CollectionViewPreference;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Every poll on the platform.
 *
 * Behind the `admin` middleware, and authorized again here: either gate alone
 * failing closed is the point.
 */
class PollController
{
    public function index(
        Request $request,
        AdminPollQuery $polls,
        CollectionViewPreference $viewPreference,
        CollectionFragment $fragment,
    ): View {
        Gate::authorize('viewAll', Poll::class);

        $filters = PollFilters::fromRequest($request->query());

        return $fragment->render($request, 'admin.polls.index', 'polls.fragments.collection', [
            'polls' => $polls->paginate($filters, $request->user()),
            'filters' => $filters,
            'mode' => $viewPreference->resolve($request),
            'route' => route('admin.polls.index'),
            'searchPlaceholder' => __('admin.polls.search_placeholder'),
            'emptyMessage' => __('admin.polls.empty'),
        ]);
    }
}
