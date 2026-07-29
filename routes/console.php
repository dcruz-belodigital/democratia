<?php

declare(strict_types=1);

use App\Console\Commands\AdvancePolls;
use Illuminate\Support\Facades\Schedule;

/*
| Poll lifecycle
|--------------------------------------------------------------------------
| Runs every minute so a poll never sits in a phase the clock has left. The
| command is idempotent, but withoutOverlapping and onOneServer keep two
| schedulers from doing the same work at the same moment, and the request-time
| reconciler covers any minute the scheduler misses.
*/

Schedule::command(AdvancePolls::class)
    ->everyMinute()
    ->withoutOverlapping(5)
    ->onOneServer()
    ->runInBackground();
