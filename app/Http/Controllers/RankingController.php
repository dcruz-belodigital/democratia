<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\Rankings\RankingFilters;
use App\Queries\Rankings\RankingQuery;
use App\Support\CollectionViewPreference;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public leaderboard. No authentication; a signed-in reader additionally gets
 * their own standing, including when they have opted out of appearing to others.
 */
class RankingController
{
    public function __invoke(
        Request $request,
        RankingQuery $rankings,
        CollectionViewPreference $viewPreference,
    ): View {
        $filters = RankingFilters::fromRequest($request->query());
        $viewer = $request->user();

        return view('rankings.index', [
            'filters' => $filters,
            'period' => $filters->period,
            'term' => $filters->term,
            'entries' => $rankings->paginate($filters->period, $filters->term, $viewer),
            'standing' => $viewer !== null ? $rankings->standingFor($viewer, $filters->period) : null,
            'viewerIsHidden' => $viewer !== null && ! $viewer->appearsInRankings(),
            'mode' => $viewPreference->resolve($request),
        ]);
    }
}
