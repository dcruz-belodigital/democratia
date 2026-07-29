<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Models\Poll;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReorderPollOptionsRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manageOptions', $this->poll());
    }

    /**
     * Positions arrive as option id => desired place. Duplicates and gaps are
     * tolerated: the action renumbers from the resulting order, so a half-filled
     * form cannot corrupt the list.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'positions' => ['required', 'array', 'min:1'],
            'positions.*' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, int>
     */
    public function orderedIds(): array
    {
        $positions = $this->validated()['positions'];

        asort($positions, SORT_NUMERIC);

        return array_map('intval', array_keys($positions));
    }

    private function poll(): Poll
    {
        return $this->route('poll');
    }
}
