<?php

declare(strict_types=1);

namespace App\Http\Requests\PollOptions;

use App\Data\PollOptionInput;
use App\Models\Poll;
use App\Models\PollOption;
use App\Rules\ContainsMeaningfulText;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

abstract class PollOptionRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:160', new ContainsMeaningfulText],
            'description' => ['required', 'string', 'max:2000', new ContainsMeaningfulText],
            'submitted_by_name' => ['required', 'string', 'max:120', new ContainsMeaningfulText],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject' => Str::of((string) $this->input('subject'))->squish()->toString(),
            'description' => trim((string) $this->input('description')),
            'submitted_by_name' => Str::of((string) $this->input('submitted_by_name'))->squish()->toString(),
        ]);
    }

    /**
     * Reports a near-duplicate subject as a field error rather than letting the
     * action throw, so the person sees it next to the input they typed.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('subject')) {
                    return;
                }

                $normalized = PollOption::normalizeSubject((string) $this->input('subject'));

                $exists = $this->poll()->options()
                    ->where('normalized_subject', $normalized)
                    ->when($this->ignoredOptionId() !== null, fn ($query) => $query->whereKeyNot($this->ignoredOptionId()))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('subject', __('options.errors.duplicate_subject'));
                }
            },
        ];
    }

    public function toInput(): PollOptionInput
    {
        return PollOptionInput::fromValidated($this->validated());
    }

    abstract protected function poll(): Poll;

    protected function ignoredOptionId(): ?int
    {
        return null;
    }
}
