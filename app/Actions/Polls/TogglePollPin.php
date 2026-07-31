<?php

declare(strict_types=1);

namespace App\Actions\Polls;

use App\Models\Poll;
use App\Models\PollPin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Pins or unpins a poll for one account.
 *
 * Idempotent in both directions, and it has to be: the pin control is a small button
 * people press twice, and two requests arriving together must not leave two rows or
 * throw. Pinning an already-pinned poll leaves it pinned; unpinning one that is not
 * pinned does nothing. The unique index is what guarantees the first of those, and the
 * violation is caught rather than prevented by a preceding read — a check-then-insert
 * would still race.
 *
 * Whether the reader is *allowed* to pin this poll is not decided here. That is the
 * `view` policy, checked by the controller, because pinning is not a special permission:
 * if you can open a poll you can keep it near the top of your own list.
 */
class TogglePollPin
{
    /**
     * @return bool whether the poll is pinned now
     */
    public function handle(User $user, Poll $poll, ?CarbonImmutable $now = null): bool
    {
        $existing = PollPin::query()
            ->whereBelongsTo($user)
            ->whereBelongsTo($poll)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        try {
            PollPin::create([
                'user_id' => $user->getKey(),
                'poll_id' => $poll->getKey(),
                'pinned_at' => $now ?? CarbonImmutable::now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two requests raced and the other one won. The poll is pinned, which is
            // what this call was asking for.
        }

        return true;
    }
}
