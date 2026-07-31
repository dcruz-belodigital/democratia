<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Poll;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A poll was cancelled. Terminal: a cancelled poll never advances again.
 *
 * Cancellation is the one lifecycle move that can invalidate points already
 * credited, which is why it needs an event of its own. Most rules pay out only
 * once the thing they reward is final — so a poll cancelled mid-flight has nothing
 * to take back — but a poll that was published, credited its owner, and was then
 * cancelled does.
 */
class PollCancelled
{
    use Dispatchable;

    public function __construct(public readonly Poll $poll) {}
}
