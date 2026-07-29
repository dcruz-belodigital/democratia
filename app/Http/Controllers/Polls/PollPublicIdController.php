<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\Polls\RegeneratePollPublicId;
use App\Models\Poll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PollPublicIdController
{
    public function update(Request $request, Poll $poll, RegeneratePollPublicId $regenerate): RedirectResponse
    {
        Gate::authorize('regeneratePublicId', $poll);

        $regenerate->handle($poll, $request->user());

        return back()->with('status', __('polls.show.regenerated'));
    }
}
