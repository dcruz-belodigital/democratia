<?php

declare(strict_types=1);

namespace App\Actions\Participants;

use App\Actions\Polls\LogPollActivity;
use App\Enums\PollActivityEvent;
use App\Exceptions\PollAtParticipantCapacity;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The one place a Participant is looked up or created.
 *
 * Taking part in a poll requires an account, so the authoritative participant
 * identity is a User. The `User` type on both methods is what makes anonymous
 * participation unrepresentable rather than merely unrouted.
 *
 * Participant rows written before that rule existed are identified by a hashed
 * browser token and have no `user_id`. They are still read — their ballots still
 * count and still carry a name — but nothing here can create another one. See
 * docs/architecture.md.
 */
class ResolveParticipant
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Finds this account's participant record without creating one.
     */
    public function existing(Poll $poll, User $user): ?Participant
    {
        return $poll->participants()->whereBelongsTo($user)->first();
    }

    /**
     * Finds or creates this account's participant record. No display name is
     * accepted: the account provides it, so a participant can never present a
     * name its owner has not set on their own profile.
     *
     * @throws PollAtParticipantCapacity
     */
    public function handle(Poll $poll, User $user): Participant
    {
        $existing = $this->existing($poll, $user);

        if ($existing !== null) {
            return $existing;
        }

        if ($poll->isAtParticipantCapacity()) {
            throw new PollAtParticipantCapacity;
        }

        $attributes = [
            'poll_id' => $poll->getKey(),
            'user_id' => $user->getKey(),
            'guest_token_hash' => null,
            'display_name' => $user->name,
            'first_seen_at' => CarbonImmutable::now(),
        ];

        try {
            return DB::transaction(function () use ($poll, $user, $attributes): Participant {
                $participant = Participant::create($attributes);

                $this->log->handle($poll, PollActivityEvent::ParticipantJoined, $user, $participant);

                return $participant;
            });
        } catch (UniqueConstraintViolationException) {
            // Two concurrent requests raced to join; the unique index on
            // (poll_id, user_id) decided which one won, so return the row that
            // exists now rather than reporting a failure to either.
            return $this->existing($poll, $user)
                ?? throw new PollAtParticipantCapacity;
        }
    }
}
