<?php

declare(strict_types=1);

namespace App\Http\Controllers\Polls;

use App\Actions\PollOptions\ReviewPollOption;
use App\Http\Requests\PollOptions\ReviewPollOptionRequest;
use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's queue of suggestions, and the two answers they can give.
 *
 * Its own controller rather than two more methods on PollOptionController, which
 * already carries five: adding, editing, removing and reordering options are the
 * owner curating a list, and deciding whether somebody else's suggestion joins it
 * is a different job with a different window.
 */
class PollOptionReviewController
{
    public function approve(ReviewPollOptionRequest $request, Poll $poll, PollOption $option, ReviewPollOption $review): RedirectResponse
    {
        $review->approve($option, $request->user());

        return back()->with('status', __('options.moderation.approved'));
    }

    public function reject(ReviewPollOptionRequest $request, Poll $poll, PollOption $option, ReviewPollOption $review): RedirectResponse
    {
        $review->reject($option, $request->user(), $request->reason());

        return back()->with('status', __('options.moderation.rejected'));
    }
}
