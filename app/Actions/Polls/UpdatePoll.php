<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Data\PollConfiguration;
use App\Enums\PollActivityEvent;
use App\Exceptions\VotingMethodIsLocked;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdatePoll
{
    public function __construct(
        private readonly LogPollActivity $log,
        private readonly InviteUsersToPoll $invite,
    ) {}

    /**
     * Configuration changes that would invalidate a ballot already cast are
     * refused here as well as in the form request, because a request can be
     * replayed after the first ballot arrives.
     */
    public function handle(Poll $poll, PollConfiguration $configuration, User $actor): Poll
    {
        return DB::transaction(function () use ($poll, $configuration, $actor): Poll {
            $attributes = $configuration->toAttributes();

            if ($poll->ballots()->exists()) {
                if ($configuration->votingMethod !== $poll->voting_method) {
                    throw new VotingMethodIsLocked;
                }

                // The elapsed part of the schedule is history and stays put.
                unset(
                    $attributes['voting_method'],
                    $attributes['options_open_at'],
                    $attributes['options_close_at'],
                    $attributes['voting_open_at'],
                );
            }

            $poll->fill($attributes);
            $changed = array_keys($poll->getDirty());
            $poll->save();

            $this->log->handle($poll, PollActivityEvent::PollUpdated, $actor, metadata: [
                'changed' => $changed,
            ]);

            if ($configuration->inviteeIds !== []) {
                $this->invite->handle($poll, $configuration->inviteeIds, $actor);
            }

            return $poll;
        });
    }
}
