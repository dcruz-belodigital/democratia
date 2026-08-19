<?php

declare(strict_types=1);

namespace App\Http\Requests\Polls;

use App\Data\PollConfiguration;
use App\Enums\PollOptionMode;
use App\Enums\PollVisibility;
use App\Enums\VotingMethod;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared validation for creating and editing a poll. Domain invariants are
 * checked again in the actions, because a form can be replayed after the state
 * it was rendered against has changed.
 */
abstract class PollConfigurationRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:2000'],

            'visibility' => ['required', Rule::enum(PollVisibility::class)],
            'is_discoverable' => ['required', 'boolean'],
            'voting_method' => ['required', Rule::enum(VotingMethod::class)],
            'option_mode' => ['required', Rule::enum(PollOptionMode::class)],
            'require_option_approval' => ['required', 'boolean'],

            'approval_selection_limit' => [
                Rule::requiredIf(fn (): bool => $this->input('voting_method') === VotingMethod::Approval->value),
                'nullable',
                'integer',
                'min:1',
                'max:'.config('democratia.polls.maximum_options'),
            ],

            'max_participants' => ['nullable', 'integer', 'min:1', 'max:100000'],

            'timezone' => ['required', 'string', 'timezone:all'],

            'options_open_at' => ['required', 'date'],
            'options_close_at' => ['required', 'date'],
            'voting_open_at' => ['required', 'date'],
            'voting_close_at' => ['required', 'date'],

            'publish_results_automatically' => ['required', 'boolean'],
            'allow_ballot_edits' => ['required', 'boolean'],
            'allow_participant_option_edits' => ['required', 'boolean'],
            'show_option_submitter_names' => ['required', 'boolean'],
            'anonymous_results' => ['required', 'boolean'],

            'invitee_ids' => ['nullable', 'array', 'max:500'],
            'invitee_ids.*' => ['integer', Rule::exists(User::class, 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_discoverable' => $this->boolean('is_discoverable'),
            'require_option_approval' => $this->boolean('require_option_approval'),
            'publish_results_automatically' => $this->boolean('publish_results_automatically'),
            'allow_ballot_edits' => $this->boolean('allow_ballot_edits'),
            'allow_participant_option_edits' => $this->boolean('allow_participant_option_edits'),
            'show_option_submitter_names' => $this->boolean('show_option_submitter_names'),
            'anonymous_results' => $this->boolean('anonymous_results'),
            'invitee_ids' => array_values(array_filter((array) $this->input('invitee_ids', []), fn ($id): bool => $id !== null && $id !== '')),
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! PollConfiguration::fromValidated($validator->validated())->schedule->isChronological()) {
                    $validator->errors()->add('voting_close_at', __('polls.errors.schedule_not_chronological'));
                }
            },
        ];
    }

    public function toConfiguration(): PollConfiguration
    {
        return PollConfiguration::fromValidated($this->validated());
    }
}
