<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class StorePollOptionRequest extends PollOptionRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageOptions', $this->poll());
    }

    protected function poll(): Poll
    {
        return $this->route('poll');
    }
}
