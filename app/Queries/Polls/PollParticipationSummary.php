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
     * @return array{invited: int|null, participants: int, ballots: int, options: int}
     */
    public function for(Poll $poll): array
    {
        return [
            'invited' => $poll->isPrivate() ? $poll->invitations()->active()->count() : null,
            'participants' => $poll->participants()->count(),
            'ballots' => $poll->ballots()->count(),
            'options' => $poll->options()->count(),
        ];
    }
}
