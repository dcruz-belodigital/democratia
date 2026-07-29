<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UpdatePollOptionRequest extends PollOptionRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageOptions', $this->poll());
    }

    protected function poll(): Poll
    {
        return $this->route('poll');
    }

    protected function ignoredOptionId(): ?int
    {
        $option = $this->route('option');

        return $option instanceof PollOption ? (int) $option->getKey() : null;
    }
}
