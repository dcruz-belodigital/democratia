<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Poll;
use Illuminate\Foundation\Events\Dispatchable;

class UsersInvitedToPoll
{
    use Dispatchable;

    /**
     * @param  array<int, int>  $userIds
     */
    public function __construct(
        public readonly Poll $poll,
        public readonly array $userIds,
    ) {}
}
