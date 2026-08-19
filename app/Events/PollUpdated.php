<?php

declare(strict_types=1);

namespace App\Events;

use App\Enums\PollUpdateNotice;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An owner changed a poll that other people are already taking part in.
 *
 * Dispatched only for polls that have been published — a draft concerns nobody
 * but its owner — and only when the change is worth telling somebody about.
 */
class PollUpdated
{
    use Dispatchable;

    public function __construct(
        public readonly Poll $poll,
        public readonly PollUpdateNotice $notice,
        public readonly ?User $actor = null,
    ) {}
}
