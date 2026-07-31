<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Points\ReversePollPoints;
use App\Events\PollCancelled;

/**
 * Takes back whatever a poll paid out, once it is cancelled.
 *
 * How much there is to reverse depends on how far the poll got. Cancelled while
 * collecting options, only the owner's publication award exists. Cancelled after
 * voting had already closed — which the lifecycle permits — the ballot, completion
 * and winning-option awards exist too, and all of them go.
 *
 * Idempotent, like every other award path: a reversal derives its key from the
 * award it cancels, so a repeated cancellation debits nothing twice.
 */
class ReversePointsForCancelledPoll
{
    public function __construct(private readonly ReversePollPoints $reverse) {}

    public function handle(PollCancelled $event): void
    {
        $this->reverse->handle($event->poll, 'poll_cancelled');
    }
}
