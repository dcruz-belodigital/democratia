<?php

declare(strict_types=1);

namespace App\Support;

use App\Actions\Participants\ResolveParticipant;
use App\Exceptions\PollAtParticipantCapacity;
use App\Models\Participant;
use App\Models\Poll;
use App\Models\User;

/**
 * Resolves the participant behind the current account, memoised per account and
 * poll so a page that asks several times still runs one query.
 *
 * Only a *found* participant is memoised. "Not found" is deliberately not cached:
 * it is the one answer that changes — the next thing the request does may be to
 * create the record — and caching it once produced a page that redirected away
 * from a ballot it had just accepted. A found participant, by contrast, cannot
 * become un-found within a request.
 *
 * A visitor with no account has no participant record and never can, which is why
 * a null user short-circuits before any query runs.
 */
final class ParticipantContext
{
    /** @var array<string, Participant> */
    private array $resolved = [];

    public function __construct(private readonly ResolveParticipant $participants) {}

    public function current(?User $user, Poll $poll): ?Participant
    {
        if ($user === null) {
            return null;
        }

        $key = $this->key($user, $poll);

        if (isset($this->resolved[$key])) {
            return $this->resolved[$key];
        }

        $participant = $this->participants->existing($poll, $user);

        if ($participant !== null) {
            $this->resolved[$key] = $participant;
        }

        return $participant;
    }

    /**
     * The participant for this account, creating one if this is their first act
     * in the poll. Voting and contributing an option are both ways to join, so
     * neither needs a separate step.
     *
     * @throws PollAtParticipantCapacity
     */
    public function resolve(User $user, Poll $poll): Participant
    {
        return $this->resolved[$this->key($user, $poll)] = $this->current($user, $poll)
            ?? $this->participants->handle($poll, $user);
    }

    /**
     * Drops the memo for a poll. Rarely needed now that `resolve()` keeps it
     * correct, but kept for callers that change a participant behind its back.
     */
    public function forget(Poll $poll): void
    {
        $suffix = ':'.$poll->getKey();

        foreach (array_keys($this->resolved) as $key) {
            if (str_ends_with($key, $suffix)) {
                unset($this->resolved[$key]);
            }
        }
    }

    private function key(User $user, Poll $poll): string
    {
        return $user->getKey().':'.$poll->getKey();
    }
}
