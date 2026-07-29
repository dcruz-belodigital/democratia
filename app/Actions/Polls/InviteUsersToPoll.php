<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Enums\PollActivityEvent;
use App\Enums\PollInvitationStatus;
use App\Events\UsersInvitedToPoll;
use App\Models\Poll;
use App\Models\PollInvitation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class InviteUsersToPoll
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Idempotent: inviting somebody who already has an invitation does nothing,
     * and re-inviting a revoked person restores their access. The unique index
     * on (poll_id, user_id) is the backstop.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, int> the ids that gained access
     */
    public function handle(Poll $poll, array $userIds, User $actor): array
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        if ($userIds === []) {
            return [];
        }

        $granted = DB::transaction(function () use ($poll, $userIds, $actor): array {
            // Only real accounts can be invited.
            $validIds = User::whereKey($userIds)->pluck('id')->all();

            if ($validIds === []) {
                return [];
            }

            $existing = $poll->invitations()
                ->whereIn('user_id', $validIds)
                ->get()
                ->keyBy('user_id');

            $now = CarbonImmutable::now();
            $granted = [];

            foreach ($validIds as $userId) {
                $invitation = $existing->get($userId);

                if ($invitation === null) {
                    PollInvitation::create([
                        'poll_id' => $poll->getKey(),
                        'user_id' => $userId,
                        'status' => PollInvitationStatus::Pending,
                        'invited_at' => $now,
                    ]);

                    $granted[] = (int) $userId;

                    continue;
                }

                if ($invitation->status === PollInvitationStatus::Revoked) {
                    $invitation->update([
                        'status' => PollInvitationStatus::Pending,
                        'invited_at' => $now,
                        'revoked_at' => null,
                    ]);

                    $granted[] = (int) $userId;
                }
            }

            if ($granted !== []) {
                $this->log->handle($poll, PollActivityEvent::UsersInvited, $actor, metadata: [
                    'user_ids' => $granted,
                ]);
            }

            return $granted;
        });

        if ($granted !== []) {
            UsersInvitedToPoll::dispatch($poll, $granted);
        }

        return $granted;
    }
}
