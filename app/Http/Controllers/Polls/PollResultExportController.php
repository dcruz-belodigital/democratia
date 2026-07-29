<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Models\Poll;
use App\Queries\Polls\PollResultsQuery;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams the final result as CSV. Written by hand with fputcsv rather than
 * adding a spreadsheet dependency for eight columns.
 */
class PollResultExportController
{
    public function __invoke(Poll $poll, PollResultsQuery $query): StreamedResponse
    {
        Gate::authorize('exportResults', $poll);

        $results = $query->for($poll);
        $isRanking = $poll->voting_method->isRanking();
        $filename = __('results.export.filename', ['id' => $poll->public_id]);

        return response()->streamDownload(function () use ($results, $isRanking): void {
            $handle = fopen('php://output', 'wb');

            fputcsv($handle, [
                __('results.export.meta.poll'),
                __('results.export.meta.method'),
                __('results.export.meta.ballots'),
                __('results.export.meta.participants'),
                __('results.export.meta.invited'),
                __('results.export.meta.published_at'),
            ]);

            fputcsv($handle, [
                $results->poll->title,
                $results->poll->voting_method->value,
                $results->ballotCount(),
                $results->participantCount,
                $results->invitedCount ?? '',
                $results->poll->results_published_at?->toIso8601String() ?? '',
            ]);

            fputcsv($handle, []);

            fputcsv($handle, array_values(array_filter([
                __('results.export.columns.position'),
                __('results.export.columns.option'),
                __('results.export.columns.description'),
                $isRanking ? __('results.export.columns.score') : __('results.export.columns.approvals'),
                $isRanking ? __('results.export.columns.first_places') : __('results.export.columns.percentage'),
                __('results.export.columns.tied'),
            ])));

            foreach ($results->scoreboard->entries as $entry) {
                $option = $results->optionFor($entry);

                fputcsv($handle, [
                    $entry->position,
                    $option?->subject ?? '',
                    $option?->description ?? '',
                    $entry->score,
                    $isRanking ? $entry->firstPlaces() : $entry->shareOfBallots($results->ballotCount()),
                    $entry->tied ? '1' : '0',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
