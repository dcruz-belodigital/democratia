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

/**
 * Shared validation for every way an option reaches the application.
 *
 * A subject is required and must survive normalisation. A description is
 * optional and normalises to null when it is blank, so "no description" has one
 * representation rather than three.
 *
 * Attribution is not a field. It is read from the authenticated account, and the
 * rule set below has no key for it, so a client that posts one is not merely
 * ignored by the form — the value never reaches validated data and therefore
 * never reaches the model.
 */
abstract class PollOptionRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:160', new ContainsMeaningfulText],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $description = trim((string) $this->input('description'));

        $this->merge([
            'subject' => Str::of((string) $this->input('subject'))->squish()->toString(),
            'description' => $description === '' ? null : $description,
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
                    ->notRejected()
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
