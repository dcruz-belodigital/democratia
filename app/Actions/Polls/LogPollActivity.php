<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\PollActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Appends to a poll's audit trail. Metadata must never contain guest tokens or
 * aggregate results; callers pass only identifiers and counts.
 */
class LogPollActivity
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        Poll $poll,
        PollActivityEvent $event,
        ?User $actor = null,
        ?Participant $participant = null,
        array $metadata = [],
    ): PollActivityLog {
        return PollActivityLog::create([
            'poll_id' => $poll->getKey(),
            'actor_user_id' => $actor?->getKey(),
            'participant_id' => $participant?->getKey(),
            'event' => $event,
            'metadata' => $metadata === [] ? null : $metadata,
            'created_at' => CarbonImmutable::now(),
        ]);
    }
}
