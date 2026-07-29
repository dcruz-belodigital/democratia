<?php

declare(strict_types=1);

namespace App\Http\Requests\Polls;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Gate;

class UpdatePollRequest extends PollConfigurationRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->poll());
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return array_merge(parent::after(), [
            function (Validator $validator): void {
                if ($validator->errors()->has('voting_method')) {
                    return;
                }

                $poll = $this->poll();

                if ($this->input('voting_method') !== $poll->voting_method->value && $poll->ballots()->exists()) {
                    $validator->errors()->add('voting_method', __('polls.errors.voting_method_locked'));
                }
            },
        ]);
    }

    private function poll(): Poll
    {
        return $this->route('poll');
    }
}
