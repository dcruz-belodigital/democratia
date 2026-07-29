<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Participants\ResolveParticipant;
use App\Actions\PollOptions\AddPollOption;
use App\Actions\PollOptions\RemovePollOption;
use App\Actions\PollOptions\UpdatePollOption;
use App\Http\Requests\PollOptions\StoreParticipantOptionRequest;
use App\Http\Requests\PollOptions\UpdateParticipantOptionRequest;
use App\Models\Poll;
use App\Models\PollOption;
use App\Support\GuestTokenStore;
use App\Support\ParticipantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ParticipantOptionController
{
    public function store(
        StoreParticipantOptionRequest $request,
        Poll $poll,
        AddPollOption $add,
        ResolveParticipant $participants,
        ParticipantContext $context,
        GuestTokenStore $guestTokens,
    ): RedirectResponse {
        $participant = $context->current($request, $poll);

        if ($participant === null) {
            // A registered person is joined on demand; a guest must give a name
            // first so their submission can be attributed and returned to.
            if ($request->user() === null) {
                return back()->with('error', __('ballots.errors.no_participant'));
            }

            $participant = $participants->handle($poll, $request->user(), $guestTokens->read($request));
            $context->forget($poll);
        }

        $add->handle($poll, $request->toInput(), $request->user(), $participant);

        return redirect()
            ->route('poll.show', $poll)
            ->with('status', __('options.add.added'));
    }

    public function edit(Request $request, Poll $poll, PollOption $option, ParticipantContext $context): View
    {
        Gate::authorize('modify', [$option, $context->current($request, $poll)]);

        return view('public.option-edit', [
            'poll' => $poll,
            'option' => $option,
        ]);
    }

    public function update(
        UpdateParticipantOptionRequest $request,
        Poll $poll,
        PollOption $option,
        UpdatePollOption $update,
        ParticipantContext $context,
    ): RedirectResponse {
        $update->handle($option, $request->toInput(), $request->user(), $context->current($request, $poll));

        return redirect()
            ->route('poll.show', $poll)
            ->with('status', __('options.edit.updated'));
    }

    public function destroy(
        Request $request,
        Poll $poll,
        PollOption $option,
        RemovePollOption $remove,
        ParticipantContext $context,
    ): RedirectResponse {
        $participant = $context->current($request, $poll);

        Gate::authorize('modify', [$option, $participant]);

        $remove->handle($option, $request->user(), $participant);

        return redirect()
            ->route('poll.show', $poll)
            ->with('status', __('options.remove.removed'));
    }
}
