<?php

declare(strict_types=1);

namespace App\Queries\Polls;

use App\Models\Poll;

/**
 * Participation counts an owner may see at any phase.
 *
 * This query intentionally never touches ballot_preferences or
 * ballot_selections: how many people voted is not secret, what they chose is.
 */
final class PollParticipationSummary
{
    /**
     * Two option numbers, not one. The owner reads "options" as what people will be
     * voting on, so it counts the approved ones — and reporting only that, on a poll
     * refusing to open voting, is the contradiction that makes an owner think
     * something is broken. The pending count is what explains it.
     *
     * @return array{invited: int|null, participants: int, ballots: int, options: int, pending_options: int}
     */
    public function for(Poll $poll): array
    {
        return [
            'invited' => $poll->isPrivate() ? $poll->invitations()->active()->count() : null,
            'participants' => $poll->participants()->count(),
            'ballots' => $poll->ballots()->count(),
            'options' => $poll->approvedOptions()->count(),
            'pending_options' => $poll->pendingOptions()->count(),
        ];
    }
}
