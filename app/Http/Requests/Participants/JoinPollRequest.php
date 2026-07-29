<?php

declare(strict_types=1);

namespace App\Http\Requests\Participants;

use App\Models\Poll;
use App\Rules\ContainsMeaningfulText;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class JoinPollRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('participate', $this->poll());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:120', new ContainsMeaningfulText],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'display_name' => Str::of((string) $this->input('display_name'))->squish()->toString(),
        ]);
    }

    public function displayName(): string
    {
        return $this->validated()['display_name'];
    }

    private function poll(): Poll
    {
        return $this->route('poll');
    }
}
