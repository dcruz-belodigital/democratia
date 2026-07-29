<?php

declare(strict_types=1);

namespace App\Support;

use App\Actions\Participants\ResolveParticipant;
use App\Models\Participant;
use App\Models\Poll;
use Illuminate\Http\Request;

/**
 * Resolves the participant behind a request, memoised per request and poll so a
 * page that asks several times still runs one query.
 *
 * The cache is keyed by the request object as well as the poll, so a long-lived
 * instance can never answer one request with another request's identity.
 */
final class ParticipantContext
{
    /** @var array<string, Participant|null> */
    private array $resolved = [];

    public function __construct(
        private readonly ResolveParticipant $participants,
        private readonly GuestTokenStore $guestTokens,
    ) {}

    public function current(Request $request, Poll $poll): ?Participant
    {
        $key = $this->key($request, $poll);

        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $this->participants->existing(
                $poll,
                $request->user(),
                $this->guestTokens->read($request),
            );
        }

        return $this->resolved[$key];
    }

    /**
     * Drops the memo for a poll, after joining it for example.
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

    private function key(Request $request, Poll $poll): string
    {
        return spl_object_id($request).':'.$poll->getKey();
    }
}
