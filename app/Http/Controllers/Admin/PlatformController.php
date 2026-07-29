<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Queries\Platform\PlatformOverview;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlatformController
{
    public function __invoke(PlatformOverview $overview): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.index', [
            'summary' => $overview->summary(),
        ]);
    }
}
