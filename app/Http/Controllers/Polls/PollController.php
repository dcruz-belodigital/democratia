<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\CreatePoll;
use App\Actions\Polls\UpdatePoll;
use App\Http\Requests\Polls\StorePollRequest;
use App\Http\Requests\Polls\UpdatePollRequest;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use App\Queries\Polls\PollIndexQuery;
use App\Queries\Polls\PollParticipationSummary;
use App\Support\PollTransitionOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollController
{
    public function index(Request $request, PollIndexQuery $polls): View
    {
        Gate::authorize('viewAny', Poll::class);

        return view('polls.index', [
            'polls' => $polls->paginate($request->user(), [
                'scope' => $request->query('scope'),
                'status' => $request->query('status'),
                'method' => $request->query('method'),
                'visibility' => $request->query('visibility'),
                'term' => $request->query('term'),
            ]),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Poll::class);

        return view('polls.create', [
            'chosenInvitees' => $this->rememberedInvitees($request),
        ]);
    }

    public function store(StorePollRequest $request, CreatePoll $create): RedirectResponse
    {
        $poll = $create->handle($request->user(), $request->toConfiguration());

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', __('polls.create.created'));
    }

    /**
     * The owner's management view. Participants reach a poll through its public
     * link instead, so this requires ownership rather than mere visibility.
     */
    public function show(Poll $poll, PollParticipationSummary $summary, PollTransitionOptions $transitions): View
    {
        Gate::authorize('viewParticipation', $poll);

        $poll->loadCount('options');
        $poll->load([
            'owner:id,name',
            'invitations' => fn ($query) => $query->with('user:id,name,email')->latest('invited_at'),
            'activityLogs' => fn ($query) => $query->with('actor:id,name')->latest('created_at')->limit(25),
        ]);

        return view('polls.show', [
            'poll' => $poll,
            'summary' => $summary->for($poll),
            'transitions' => Gate::allows('transition', $poll) ? $transitions->for($poll) : [],
            'canManage' => Gate::allows('update', $poll),
            'canManageOptions' => Gate::allows('manageOptions', $poll),
            'canManageInvitations' => Gate::allows('manageInvitations', $poll),
            'canDelete' => Gate::allows('delete', $poll),
            'canRegenerateLink' => Gate::allows('regeneratePublicId', $poll),
            'canSeeResults' => Gate::allows('viewResults', $poll),
        ]);
    }

    public function edit(Request $request, Poll $poll): View
    {
        Gate::authorize('update', $poll);

        $invitees = $poll->invitations()->active()->with('user:id,name,email')->get();

        return view('polls.edit', [
            'poll' => $poll,
            'hasBallots' => $poll->ballots()->exists(),
            'chosenInvitees' => $this->rememberedInvitees($request, $invitees),
        ]);
    }

    public function update(UpdatePollRequest $request, Poll $poll, UpdatePoll $update): RedirectResponse
    {
        $update->handle($poll, $request->toConfiguration(), $request->user());

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', __('polls.edit.updated'));
    }

    /**
     * Only a draft can be deleted, so no ballot can ever be destroyed here. The
     * RESTRICT foreign keys from ballot rows to options are the safety net.
     */
    public function destroy(Poll $poll): RedirectResponse
    {
        Gate::authorize('delete', $poll);

        DB::transaction(function () use ($poll): void {
            $poll->options()->delete();
            $poll->invitations()->delete();
            $poll->participants()->delete();
            $poll->activityLogs()->delete();
            $poll->delete();
        });

        return redirect()
            ->route('polls.index')
            ->with('status', __('polls.show.deleted'));
    }

    /**
     * The people shown as selected in the invitation picker: whatever the form
     * last submitted, falling back to the poll's current invitees.
     *
     * @param  Collection<int, PollInvitation>|null  $invitations
     * @return array<int, array{id: int, name: string, email: string}>
     */
    private function rememberedInvitees(Request $request, $invitations = null): array
    {
        $submitted = $request->old('invitee_ids');

        if (is_array($submitted) && $submitted !== []) {
            return User::whereKey($submitted)
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => [
                    'id' => (int) $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                ])
                ->all();
        }

        return $invitations === null ? [] : $invitations
            ->map(fn (PollInvitation $invitation): array => [
                'id' => (int) $invitation->user_id,
                'name' => $invitation->user->name,
                'email' => $invitation->user->email,
            ])
            ->all();
    }
}
