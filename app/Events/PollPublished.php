<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Poll;
use Illuminate\Foundation\Events\Dispatchable;

class PollPublished
{
    use Dispatchable;

    public function __construct(public readonly Poll $poll) {}
}
