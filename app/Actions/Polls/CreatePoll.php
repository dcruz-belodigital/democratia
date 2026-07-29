<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Data\PollConfiguration;
use App\Enums\PollActivityEvent;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreatePoll
{
    public function __construct(
        private readonly LogPollActivity $log,
        private readonly InviteUsersToPoll $invite,
    ) {}

    /**
     * A poll always starts as a draft so the owner can review it before anyone
     * else can reach it.
     */
    public function handle(User $owner, PollConfiguration $configuration): Poll
    {
        return DB::transaction(function () use ($owner, $configuration): Poll {
            $poll = new Poll($configuration->toAttributes());
            $poll->public_id = Poll::generatePublicId();
            $poll->owner()->associate($owner);
            $poll->save();

            $this->log->handle($poll, PollActivityEvent::PollCreated, $owner, metadata: [
                'visibility' => $poll->visibility->value,
                'voting_method' => $poll->voting_method->value,
            ]);

            if ($configuration->inviteeIds !== []) {
                $this->invite->handle($poll, $configuration->inviteeIds, $owner);
            }

            return $poll;
        });
    }
}
