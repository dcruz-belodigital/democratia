<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\PollOptions\AddPollOption;
use App\Actions\PollOptions\RemovePollOption;
use App\Actions\PollOptions\UpdatePollOption;
use App\Http\Requests\PollOptions\StoreParticipantOptionRequest;
use App\Http\Requests\PollOptions\UpdateParticipantOptionRequest;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use App\Support\ParticipantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Options contributed by participants rather than by the poll's owner. Every
 * route here sits behind `auth`, so the submitter is always a known account and
 * attribution never comes from the form.
 */
class ParticipantOptionController
{
    public function store(
        StoreParticipantOptionRequest $request,
        Poll $poll,
        AddPollOption $add,
        ParticipantContext $context,
    ): RedirectResponse {
        $user = $this->user($request);

        // Contributing an option is one of the ways to join a poll.
        $add->handle($poll, $request->toInput(), $user, $context->resolve($user, $poll));

        return redirect()
            ->route('poll.show', $poll)
            ->with('status', __('options.add.added'));
    }

    public function edit(Request $request, Poll $poll, PollOption $option, ParticipantContext $context): View
    {
        Gate::authorize('modify', [$option, $context->current($this->user($request), $poll)]);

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
        $user = $this->user($request);

        $update->handle($option, $request->toInput(), $user, $context->current($user, $poll));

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
        $user = $this->user($request);
        $participant = $context->current($user, $poll);

        Gate::authorize('modify', [$option, $participant]);

        $remove->handle($option, $user, $participant);

        return redirect()
            ->route('poll.show', $poll)
            ->with('status', __('options.remove.removed'));
    }

    /**
     * The signed-in account, guaranteed by the `auth` middleware on every route
     * that reaches this controller.
     */
    private function user(Request $request): User
    {
        return $request->user() ?? abort(401);
    }
}
