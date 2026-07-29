<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\PollOptions\AddPollOption;
use App\Actions\PollOptions\RemovePollOption;
use App\Actions\PollOptions\ReorderPollOptions;
use App\Actions\PollOptions\UpdatePollOption;
use App\Http\Requests\PollOptions\ReorderPollOptionsRequest;
use App\Http\Requests\PollOptions\StorePollOptionRequest;
use App\Http\Requests\PollOptions\UpdatePollOptionRequest;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollOptionController
{
    /**
     * The owner's option workbench. Participants never come here: they see the
     * options on the poll's own page.
     */
    public function index(Poll $poll): View
    {
        Gate::authorize('viewParticipation', $poll);

        return view('polls.options', [
            'poll' => $poll,
            'options' => $poll->options()->with('submittedByUser:id,name')->get(),
            'canManage' => Gate::allows('manageOptions', $poll),
        ]);
    }

    public function store(StorePollOptionRequest $request, Poll $poll, AddPollOption $add): RedirectResponse
    {
        $add->handle($poll, $request->toInput(), $request->user(), asOwner: true);

        return back()->with('status', __('options.add.added'));
    }

    public function update(
        UpdatePollOptionRequest $request,
        Poll $poll,
        PollOption $option,
        UpdatePollOption $update,
    ): RedirectResponse {
        $update->handle($option, $request->toInput(), $request->user(), asOwner: true);

        return redirect()
            ->route('polls.options.index', $poll)
            ->with('status', __('options.edit.updated'));
    }

    public function destroy(Request $request, Poll $poll, PollOption $option, RemovePollOption $remove): RedirectResponse
    {
        Gate::authorize('manageOptions', $poll);

        $remove->handle($option, $request->user(), asOwner: true);

        return back()->with('status', __('options.remove.removed'));
    }

    public function reorder(ReorderPollOptionsRequest $request, Poll $poll, ReorderPollOptions $reorder): RedirectResponse
    {
        $reorder->handle($poll, $request->orderedIds(), $request->user());

        return back()->with('status', __('options.reorder.saved'));
    }
}
