<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\ArchivePoll;
use App\Actions\Polls\CreatePoll;
use App\Actions\Polls\PurgePoll;
use App\Actions\Polls\RestorePoll;
use App\Actions\Polls\UpdatePoll;
use App\Enums\PollStatus;
use App\Http\Requests\Polls\StorePollRequest;
use App\Http\Requests\Polls\UpdatePollRequest;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use App\Queries\Polls\PollParticipationSummary;
use App\Support\PollTransitionOptions;
use App\Support\PollUpdateAnalyser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PollController
{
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
     *
     * Bound with `withTrashed()`, because this is also the only page an archived
     * poll has. Without it every card in the archived list would link to a 404, and
     * an admin would be asked to destroy a poll's ballots without being shown what
     * they are — the policy refuses every write, so serving it is safe.
     */
    public function show(Poll $poll, PollParticipationSummary $summary, PollTransitionOptions $transitions): View
    {
        Gate::authorize('viewParticipation', $poll);

        $poll->loadCount('options');
        $poll->ensureApprovedOptionsCount();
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
            'canArchive' => Gate::allows('archive', $poll),
            'canRestore' => Gate::allows('restore', $poll),
            'canPurge' => Gate::allows('forceDelete', $poll),
            'canRegenerateLink' => Gate::allows('regeneratePublicId', $poll),
            // The results screen binds the poll through the default scope, so offering
            // the link on an archived poll would be offering a 404. Reading an
            // archived poll happens here, on the one page that resolves it.
            'canSeeResults' => ! $poll->trashed() && Gate::allows('viewResults', $poll),
        ]);
    }

    public function edit(Request $request, Poll $poll): View
    {
        Gate::authorize('update', $poll);

        $invitees = $poll->invitations()->active()->with('user:id,name,email')->get();

        return view('polls.edit', [
            'poll' => $poll,
            'hasBallots' => $poll->ballots()->exists(),
            'isLive' => $poll->status !== PollStatus::Draft,
            'chosenInvitees' => $this->rememberedInvitees($request, $invitees),
            'pendingImpact' => $this->pendingImpact($request),
        ]);
    }

    /**
     * Saves the settings, interrupting once if the change would move the poll to a
     * different phase or destroy votes.
     *
     * The interruption is a second request rather than a promise made in the
     * browser, because only the server knows what the poll is doing right now. The
     * owner is sent back to the form they submitted, with their input intact and
     * the consequences spelled out; pressing the button again carries `confirmed`
     * and the save goes through.
     *
     * The consequences are recomputed inside UpdatePoll, so an owner who sat on the
     * confirmation until the clock moved past a deadline gets what the poll's state
     * warrants, not what the message predicted.
     */
    public function update(
        UpdatePollRequest $request,
        Poll $poll,
        UpdatePoll $update,
        PollUpdateAnalyser $analyser,
    ): RedirectResponse {
        $configuration = $request->toConfiguration();
        $impact = $analyser->analyse($poll, $configuration);

        if ($impact->requiresConfirmation() && ! $request->boolean('confirmed')) {
            return redirect()
                ->route('polls.edit', $poll)
                ->withInput()
                ->with('pollUpdateImpact', [
                    'sentences' => $impact->sentences(),
                    'destructive' => $impact->discardsBallots(),
                ]);
        }

        $update->handle($poll, $configuration, $request->user());

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', __('polls.edit.updated'));
    }

    /**
     * Puts the poll away. Recoverable, and nothing about the poll's own record
     * changes — see ArchivePoll.
     */
    public function archive(Poll $poll, ArchivePoll $archive): RedirectResponse
    {
        Gate::authorize('archive', $poll);

        $archive->handle($poll, request()->user());

        return redirect()
            ->route('dashboard')
            ->with('status', __('polls.show.archived'));
    }

    public function restore(Poll $poll, RestorePoll $restore): RedirectResponse
    {
        Gate::authorize('restore', $poll);

        $restore->handle($poll, request()->user());

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', __('polls.show.restored'));
    }

    /**
     * Destroys the poll for good, with its ballots and its audit trail. Admins
     * only — the policy refuses the owner, deliberately.
     */
    public function purge(Poll $poll, PurgePoll $purge): RedirectResponse
    {
        Gate::authorize('forceDelete', $poll);

        $purge->handle($poll, request()->user());

        return redirect()
            ->route('dashboard')
            ->with('status', __('polls.show.purged'));
    }

    /**
     * The consequences a previous submission was interrupted for, if this request
     * is the one that follows it.
     *
     * Flashed as plain sentences rather than as the impact object: it crosses the
     * session, and a rendered list of strings is the whole of what the page needs.
     *
     * @return array{sentences: array<int, string>, destructive: bool}|null
     */
    private function pendingImpact(Request $request): ?array
    {
        $impact = $request->session()->get('pollUpdateImpact');

        return is_array($impact) && ($impact['sentences'] ?? []) !== [] ? $impact : null;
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
