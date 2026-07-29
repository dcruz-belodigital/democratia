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
 * The one place a Participant is looked up or created, so authenticated users
 * and public guests reach the identical voting domain.
 */
class ResolveParticipant
{
    public function __construct(private readonly LogPollActivity $log) {}

    /**
     * Finds the participant for this identity without creating one.
     */
    public function existing(Poll $poll, ?User $user, ?string $guestToken): ?Participant
    {
        if ($user !== null) {
            return $poll->participants()->whereBelongsTo($user)->first();
        }

        if ($guestToken === null) {
            return null;
        }

        return $poll->participants()
            ->where('guest_token_hash', Participant::hashGuestToken($guestToken))
            ->first();
    }

    /**
     * Finds or creates the participant. A registered user needs no display name
     * because their account provides one; a guest must supply one.
     *
     * @throws PollAtParticipantCapacity
     */
    public function handle(Poll $poll, ?User $user, ?string $guestToken, ?string $displayName = null): Participant
    {
        $existing = $this->existing($poll, $user, $guestToken);

        if ($existing !== null) {
            return $existing;
        }

        if ($poll->isAtParticipantCapacity()) {
            throw new PollAtParticipantCapacity;
        }

        $attributes = [
            'poll_id' => $poll->getKey(),
            'user_id' => $user?->getKey(),
            'guest_token_hash' => $user === null && $guestToken !== null
                ? Participant::hashGuestToken($guestToken)
                : null,
            'display_name' => $displayName ?? $user?->name ?? '',
            'first_seen_at' => CarbonImmutable::now(),
        ];

        try {
            return DB::transaction(function () use ($poll, $user, $attributes): Participant {
                $participant = Participant::create($attributes);

                $this->log->handle($poll, PollActivityEvent::ParticipantJoined, $user, $participant);

                return $participant;
            });
        } catch (UniqueConstraintViolationException) {
            // Two concurrent requests raced to join; the database decided which
            // one won, so return the record that exists now.
            return $this->existing($poll, $user, $guestToken)
                ?? throw new PollAtParticipantCapacity;
        }
    }

    public function rename(Participant $participant, string $displayName): Participant
    {
        $participant->update(['display_name' => $displayName]);

        return $participant;
    }
}
