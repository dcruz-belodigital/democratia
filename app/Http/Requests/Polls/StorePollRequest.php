<?php

declare(strict_types=1);

namespace App\Http\Requests\Polls;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class StorePollRequest extends PollConfigurationRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('create', Poll::class);
    }
}
