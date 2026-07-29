<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\InviteUsersToPoll;
use App\Actions\Polls\RevokePollInvitation;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PollInvitationController
{
    public function index(Poll $poll): View
    {
        Gate::authorize('manageInvitations', $poll);

        return view('polls.invitations', [
            'poll' => $poll,
            'invitations' => $poll->invitations()
                ->with('user:id,name,email')
                ->latest('invited_at')
                ->paginate(20),
        ]);
    }

    public function store(Request $request, Poll $poll, InviteUsersToPoll $invite): RedirectResponse
    {
        Gate::authorize('manageInvitations', $poll);

        $validated = $request->validate([
            'invitee_ids' => ['required', 'array', 'max:500'],
            'invitee_ids.*' => ['integer', Rule::exists(User::class, 'id')],
        ]);

        $granted = $invite->handle($poll, $validated['invitee_ids'], $request->user());

        return back()->with('status', trans_choice('polls.invitations.invited', count($granted), [
            'count' => count($granted),
        ]));
    }

    public function destroy(
        Request $request,
        Poll $poll,
        PollInvitation $invitation,
        RevokePollInvitation $revoke,
    ): RedirectResponse {
        Gate::authorize('manageInvitations', $poll);

        $revoke->handle($invitation, $request->user());

        return back()->with('status', __('polls.invitations.revoked'));
    }
}
