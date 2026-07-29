<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Models\Poll;
use App\Queries\Polls\PollResultsQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollResultController
{
    /**
     * The owner's view of a published result, with the tie-break breakdown and
     * the export. Both checks matter: ownership, and publication.
     */
    public function show(Poll $poll, PollResultsQuery $results): View
    {
        Gate::authorize('viewParticipation', $poll);
        Gate::authorize('viewResults', $poll);

        return view('polls.results', [
            'poll' => $poll,
            'results' => $results->for($poll),
            'detailed' => true,
            'canExport' => Gate::allows('exportResults', $poll),
        ]);
    }
}
