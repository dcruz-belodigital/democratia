<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class StoreParticipantOptionRequest extends PollOptionRequest
{
    /**
     * The Gate facade is used rather than `$this->user()->can()` because a
     * public guest has no user and the policy accepts a null one.
     */
    public function authorize(): Response
    {
        return Gate::inspect('submitOption', $this->poll());
    }

    protected function poll(): Poll
    {
        return $this->route('poll');
    }
}
