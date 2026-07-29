<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\Polls\DashboardPollGroups;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, DashboardPollGroups $groups): View
    {
        return view('dashboard', [
            'groups' => $groups->for($request->user()),
        ]);
    }
}
