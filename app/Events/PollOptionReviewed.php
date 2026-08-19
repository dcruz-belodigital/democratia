<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\PollOption;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The owner decided what to do with a suggestion somebody made.
 *
 * Carries the option rather than a verdict: its `status` is the verdict, already
 * persisted, and a listener that read it from anywhere else could disagree with
 * the record.
 */
class PollOptionReviewed
{
    use Dispatchable;

    public function __construct(
        public readonly PollOption $option,
        public readonly User $actor,
    ) {}
}
