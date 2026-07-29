<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Enums\PollInvitationStatus;
use App\Models\PollInvitation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RevokePollInvitation
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Revoking blocks all future participation. A ballot that already exists is
     * deliberately preserved: removing it would silently change a published or
     * pending result and destroy the audit trail.
     */
    public function handle(PollInvitation $invitation, User $actor): PollInvitation
    {
        return DB::transaction(function () use ($invitation, $actor): PollInvitation {
            if ($invitation->status === PollInvitationStatus::Revoked) {
                return $invitation;
            }

            $invitation->update([
                'status' => PollInvitationStatus::Revoked,
                'revoked_at' => CarbonImmutable::now(),
            ]);

            $hadBallot = $invitation->poll
                ->ballots()
                ->whereHas('participant', fn ($query) => $query->where('user_id', $invitation->user_id))
                ->exists();

            $this->log->handle($invitation->poll, PollActivityEvent::InvitationRevoked, $actor, metadata: [
                'user_id' => (int) $invitation->user_id,
                'ballot_preserved' => $hadBallot,
            ]);

            return $invitation;
        });
    }
}
