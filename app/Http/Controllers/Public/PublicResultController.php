<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\Poll;
use App\Queries\Polls\PollResultsQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicResultController
{
    /**
     * Reachable only once the poll has reached ResultsPublished: the policy
     * refuses otherwise, and the query refuses again behind it.
     */
    public function show(Poll $poll, PollResultsQuery $results): View
    {
        Gate::authorize('viewResults', $poll);

        return view('polls.results', [
            'poll' => $poll,
            'results' => $results->for($poll),
            'detailed' => Gate::allows('exportResults', $poll),
            'canExport' => Gate::allows('exportResults', $poll),
        ]);
    }
}
