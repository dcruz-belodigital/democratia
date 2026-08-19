<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Approving or refusing a suggestion.
 *
 * Authorized by `manageOptions`, which is not a shortcut: it already allows exactly
 * the window this needs. Submissions stop at `options_close_at`, but a poll stays at
 * `CollectingOptions` until voting opens — so an owner who let collection close with
 * suggestions still in the queue can still deal with them, right up to the moment
 * voting starts, and not a moment after.
 */
class ReviewPollOptionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageOptions', $this->poll());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $reason = trim((string) $this->input('reason', ''));

        $this->merge(['reason' => $reason === '' ? null : $reason]);
    }

    public function reason(): ?string
    {
        return $this->validated('reason');
    }

    private function poll(): Poll
    {
        return $this->route('poll');
    }
}
