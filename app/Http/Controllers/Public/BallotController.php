<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Ballots\SubmitApprovalBallot;
use App\Actions\Ballots\SubmitRankingBallot;
use App\Actions\Participants\ResolveParticipant;
use App\Http\Requests\Ballots\StoreBallotRequest;
use App\Models\Poll;
use App\Support\GuestTokenStore;
use App\Support\ParticipantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BallotController
{
    public function create(
        Request $request,
        Poll $poll,
        ParticipantContext $context,
        ResolveParticipant $participants,
        GuestTokenStore $guestTokens,
    ): View|RedirectResponse {
        Gate::authorize('submitBallot', $poll);

        $participant = $context->current($request, $poll);

        if ($participant === null) {
            if ($request->user() === null) {
                return redirect()
                    ->route('poll.show', $poll)
                    ->with('error', __('ballots.errors.no_participant'));
            }

            $participant = $participants->handle($poll, $request->user(), $guestTokens->read($request));
            $context->forget($poll);
        }

        $ballot = $participant->ballot()->with(['preferences', 'selections'])->first();

        if ($ballot !== null && ! $poll->allow_ballot_edits) {
            return redirect()->route('poll.receipt', $poll);
        }

        return view('public.vote', [
            'poll' => $poll,
            'participant' => $participant,
            'options' => $poll->options()->get(),
            'existingRanks' => $ballot?->preferences
                ->mapWithKeys(fn ($preference): array => [(int) $preference->poll_option_id => (int) $preference->rank])
                ->all() ?? [],
            'existingSelections' => $ballot?->selections
                ->map(fn ($selection): int => (int) $selection->poll_option_id)
                ->all() ?? [],
            'isEdit' => $ballot !== null,
        ]);
    }

    public function store(
        StoreBallotRequest $request,
        Poll $poll,
        SubmitRankingBallot $submitRanking,
        SubmitApprovalBallot $submitApproval,
        ParticipantContext $context,
        ResolveParticipant $participants,
        GuestTokenStore $guestTokens,
    ): RedirectResponse {
        $participant = $context->current($request, $poll);

        if ($participant === null) {
            if ($request->user() === null) {
                return back()->with('error', __('ballots.errors.no_participant'));
            }

            $participant = $participants->handle($poll, $request->user(), $guestTokens->read($request));
        }

        $wasEdit = $participant->ballot()->exists();

        $poll->voting_method->isRanking()
            ? $submitRanking->handle($poll, $participant, $request->toRankingInput(), $request->user())
            : $submitApproval->handle($poll, $participant, $request->toApprovalInput(), $request->user());

        return redirect()
            ->route('poll.receipt', $poll)
            ->with('status', $wasEdit ? __('ballots.updated') : __('ballots.submitted'));
    }

    /**
     * The receipt confirms a ballot was recorded and shows it back to its owner.
     * It deliberately contains no aggregate data of any kind.
     */
    public function receipt(Request $request, Poll $poll, ParticipantContext $context): View|RedirectResponse
    {
        Gate::authorize('participate', $poll);

        $participant = $context->current($request, $poll);
        $ballot = $participant?->ballot()->with(['preferences.pollOption', 'selections.pollOption'])->first();

        if ($ballot === null) {
            return redirect()->route('poll.show', $poll);
        }

        return view('public.receipt', [
            'poll' => $poll,
            'participant' => $participant,
            'ballot' => $ballot,
            'canSeeResults' => Gate::allows('viewResults', $poll),
        ]);
    }
}
