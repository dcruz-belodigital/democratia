<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Participants\ResolveParticipant;
use App\Http\Requests\Participants\JoinPollRequest;
use App\Models\Poll;
use App\Support\GuestTokenStore;
use App\Support\ParticipantContext;
use Illuminate\Http\RedirectResponse;

/**
 * Joins a poll as a public guest.
 *
 * A guest is given a fresh random token in an encrypted, HTTP-only cookie; the
 * server stores only its hash. Registered participants never come through here
 * because their account already identifies them.
 */
class ParticipantController
{
    public function store(
        JoinPollRequest $request,
        Poll $poll,
        ResolveParticipant $participants,
        ParticipantContext $context,
        GuestTokenStore $guestTokens,
    ): RedirectResponse {
        $user = $request->user();
        $existingToken = $guestTokens->read($request);
        $token = $user !== null ? null : ($existingToken ?? $guestTokens->issue());

        $existing = $participants->existing($poll, $user, $token);

        $participant = $existing !== null
            ? $participants->rename($existing, $request->displayName())
            : $participants->handle($poll, $user, $token, $request->displayName());

        $context->forget($poll);

        $response = redirect()
            ->route('poll.show', $poll)
            ->with('status', __('ballots.guest.joined', ['name' => $participant->display_name]));

        return $token !== null && $token !== $existingToken
            ? $response->withCookie($guestTokens->cookie($token))
            : $response;
    }
}
