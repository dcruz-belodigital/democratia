<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegeneratePollPublicId
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Issues a new participant link. The previous URL stops resolving at once,
     * which is the point: it is how an owner revokes a leaked public link.
     */
    public function handle(Poll $poll, User $actor): Poll
    {
        return DB::transaction(function () use ($poll, $actor): Poll {
            $poll->public_id = Poll::generatePublicId();
            $poll->save();

            $this->log->handle($poll, PollActivityEvent::PublicIdRegenerated, $actor);

            return $poll;
        });
    }
}
