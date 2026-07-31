<?php

declare(strict_types=1);

/*
| Manual refresh
|--------------------------------------------------------------------------
| Democratia does not update itself. These labels belong to the explicit
| controls that let a reader ask the server again — see §4 of the brief and
| App\Http\Controllers\Polls\PollFragmentController.
*/

return [

    'poll' => 'Refresh poll information',
    'polls' => 'Refresh polls',
    'options' => 'Refresh options',
    'results' => 'Refresh results',
    'participation' => 'Refresh participation',
    'invitations' => 'Refresh invitations',

    'in_progress' => 'Refreshing…',
    'failed' => 'Could not refresh. The information below may be out of date.',

    'not_live' => 'This page does not update on its own. Refresh to check for changes.',

];
