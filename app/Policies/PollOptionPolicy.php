<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PollOptionPolicy
{
    public function __construct(private readonly PollPolicy $polls) {}

    /**
     * The owner may curate options during draft and collection. A participant
     * may change only their own option, only while collection is open, and only
     * when the poll allows it.
     *
     * Changing an option is a participation action, so it requires an account and
     * the `User` here is not nullable.
     *
     * @param  Participant|null  $participant  the resolved participant for this request
     */
    public function modify(User $user, PollOption $option, ?Participant $participant = null): Response
    {
        $poll = $option->poll;

        // An admin curates options through the owner's path, on any poll.
        if ($poll->isOwnedBy($user) || $user->isAdmin()) {
            return $this->polls->manageOptions($user, $poll);
        }

        $participation = $this->polls->participate($user, $poll);

        if ($participation->denied()) {
            return $participation;
        }

        if (! $option->wasSubmittedBy($participant)) {
            return Response::deny(__('options.errors.not_your_option'));
        }

        if (! $poll->allow_participant_option_edits) {
            return Response::deny(__('options.errors.edits_not_allowed'));
        }

        return $this->stillCollecting($poll);
    }

    private function stillCollecting(Poll $poll): Response
    {
        return $poll->acceptsOptionsAt()
            ? Response::allow()
            : Response::deny(__('options.errors.immutable'));
    }
}
