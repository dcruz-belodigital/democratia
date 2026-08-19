@props([
    'poll' => null,
    'id' => null,
    'action',
    'method' => 'POST',
    'submitLabel',
    'hasBallots' => false,
    'chosenInvitees' => [],
])

@inject('presenter', App\Support\PollCardPresenter::class)

@php
    use App\Enums\PollOptionMode;
    use App\Enums\PollVisibility;
    use App\Enums\VotingMethod;
    use Carbon\CarbonImmutable;

    $now = CarbonImmutable::now()->startOfHour();
    $timezone = old('timezone', $poll?->timezone ?? config('democratia.default_timezone'));

    $scheduleDefaults = [
        'options_open_at' => $poll?->options_open_at ?? $now,
        'options_close_at' => $poll?->options_close_at ?? $now->addDays(3),
        'voting_open_at' => $poll?->voting_open_at ?? $now->addDays(3),
        'voting_close_at' => $poll?->voting_close_at ?? $now->addDays(7),
    ];

    $scheduleValue = fn (string $field): string => old(
        $field,
        $presenter->forDateTimeInput($timezone, CarbonImmutable::instance($scheduleDefaults[$field])),
    );

    $votingMethod = old('voting_method', $poll?->voting_method->value ?? VotingMethod::Ranking->value);
    $optionMode = old('option_mode', $poll?->option_mode->value ?? PollOptionMode::OwnerOnly->value);
    $visibility = old('visibility', $poll?->visibility->value ?? PollVisibility::Public->value);
@endphp

<form
    @if ($id) id="{{ $id }}" @endif
    method="POST"
    action="{{ $action }}"
    x-data="pollForm"
    data-voting-method="{{ $votingMethod }}"
    data-option-mode="{{ $optionMode }}"
    data-visibility="{{ $visibility }}"
    class="space-y-8"
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-card :title="__('polls.sections.basics')" :subtitle="__('polls.sections.basics_help')">
        <div class="space-y-5">
            <x-form.field name="title" :label="__('polls.fields.title')" :help="__('polls.fields.title_help')" required>
                <x-form.input required maxlength="160" :value="old('title', $poll?->title)" autofocus />
            </x-form.field>

            <x-form.field name="description" :label="__('polls.fields.description')" :help="__('polls.fields.description_help')">
                <x-form.textarea maxlength="2000">{{ old('description', $poll?->description) }}</x-form.textarea>
            </x-form.field>

            <x-form.field name="instructions" :label="__('polls.fields.instructions')" :help="__('polls.fields.instructions_help')">
                <x-form.textarea rows="3" maxlength="2000">{{ old('instructions', $poll?->instructions) }}</x-form.textarea>
            </x-form.field>
        </div>
    </x-card>

    <x-card :title="__('polls.sections.method')" :subtitle="__('polls.sections.method_help')">
        <div class="space-y-6">
            @if ($hasBallots)
                <div class="space-y-1.5">
                    <p class="text-sm font-medium">{{ __('polls.fields.voting_method') }}</p>
                    <p class="text-sm text-muted">{{ $poll->voting_method->label() }}</p>
                    <p class="text-xs text-warning-soft-ink">{{ __('polls.errors.voting_method_locked') }}</p>
                    <input type="hidden" name="voting_method" value="{{ $poll->voting_method->value }}">
                </div>
            @else
                <x-form.radio-cards
                    name="voting_method"
                    :legend="__('polls.fields.voting_method')"
                    :options="VotingMethod::cases()"
                    :selected="$votingMethod"
                    x-model="votingMethod"
                />
            @endif

            <div x-show="needsApprovalLimit" x-cloak>
                <x-form.field
                    name="approval_selection_limit"
                    :label="__('polls.fields.approval_selection_limit')"
                    :help="__('polls.fields.approval_selection_limit_help')"
                    required
                >
                    <x-form.input
                        type="number"
                        min="1"
                        :max="config('democratia.polls.maximum_options')"
                        :value="old('approval_selection_limit', $poll?->approval_selection_limit ?? 2)"
                    />
                </x-form.field>
            </div>

            <x-form.radio-cards
                name="option_mode"
                :legend="__('polls.fields.option_mode')"
                :options="PollOptionMode::cases()"
                :selected="$optionMode"
                x-model="optionMode"
            />

            {{--
                A narrower second question, and only one answer above can ask it —
                so it appears with the choice it qualifies and disappears when it
                cannot apply, exactly as discoverability does under visibility. The
                configuration forces it off server-side, so a poll only its owner
                adds options to cannot be left carrying it.
            --}}
            <div x-show="needsOptionApproval" x-cloak class="rounded-lg border border-line bg-sunken p-4">
                <x-form.checkbox
                    name="require_option_approval"
                    :label="__('polls.fields.require_option_approval')"
                    :help="__('polls.fields.require_option_approval_help')"
                    :checked="(bool) old('require_option_approval', $poll?->require_option_approval ?? false)"
                />
            </div>
        </div>
    </x-card>

    <x-card :title="__('polls.sections.access')" :subtitle="__('polls.sections.access_help')">
        <div class="space-y-6">
            <x-form.radio-cards
                name="visibility"
                :legend="__('polls.fields.visibility')"
                :options="PollVisibility::cases()"
                :selected="$visibility"
                x-model="visibility"
            />

            {{--
                Discoverability is a second, narrower question than visibility, and
                only public polls can answer it — so it appears with the choice it
                qualifies and disappears when it cannot apply. The server enforces
                the same rule, so a private poll cannot be listed by posting the
                flag directly.
            --}}
            <div x-show="! needsInvitations" x-cloak class="rounded-lg border border-line bg-sunken p-4">
                <x-form.checkbox
                    name="is_discoverable"
                    :label="__('polls.fields.is_discoverable')"
                    :help="__('polls.fields.is_discoverable_help')"
                    :checked="(bool) old('is_discoverable', $poll?->is_discoverable ?? false)"
                />
            </div>

            <div x-show="needsInvitations" x-cloak>
                <x-invitee-picker :chosen="$chosenInvitees" />
            </div>

            <x-form.field
                name="max_participants"
                :label="__('polls.fields.max_participants')"
                :help="__('polls.fields.max_participants_help')"
            >
                <x-form.input type="number" min="1" max="100000" :value="old('max_participants', $poll?->max_participants)" />
            </x-form.field>
        </div>
    </x-card>

    <x-card :title="__('polls.sections.schedule')" :subtitle="__('polls.sections.schedule_help')">
        <div class="space-y-5">
            <x-form.field name="timezone" :label="__('polls.fields.timezone')" :help="__('polls.fields.timezone_help')" required>
                <x-form.select required>
                    @foreach (timezone_identifiers_list() as $identifier)
                        <option value="{{ $identifier }}" @selected($timezone === $identifier)>{{ $identifier }}</option>
                    @endforeach
                </x-form.select>
            </x-form.field>

            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (['options_open_at', 'options_close_at', 'voting_open_at', 'voting_close_at'] as $field)
                    <x-form.field :name="$field" :label="__('polls.fields.'.$field)" required>
                        <x-form.input type="datetime-local" required :value="$scheduleValue($field)" />
                    </x-form.field>
                @endforeach
            </div>
        </div>
    </x-card>

    <x-card :title="__('polls.sections.behaviour')" :subtitle="__('polls.sections.behaviour_help')">
        <div class="space-y-4">
            <x-form.checkbox
                name="publish_results_automatically"
                :label="__('polls.fields.publish_results_automatically')"
                :help="__('polls.fields.publish_results_automatically_help')"
                :checked="(bool) old('publish_results_automatically', $poll?->publish_results_automatically ?? true)"
            />
            <x-form.checkbox
                name="allow_ballot_edits"
                :label="__('polls.fields.allow_ballot_edits')"
                :checked="(bool) old('allow_ballot_edits', $poll?->allow_ballot_edits ?? true)"
            />
            <x-form.checkbox
                name="allow_participant_option_edits"
                :label="__('polls.fields.allow_participant_option_edits')"
                :checked="(bool) old('allow_participant_option_edits', $poll?->allow_participant_option_edits ?? true)"
            />
            <x-form.checkbox
                name="show_option_submitter_names"
                :label="__('polls.fields.show_option_submitter_names')"
                :checked="(bool) old('show_option_submitter_names', $poll?->show_option_submitter_names ?? true)"
            />
            <x-form.checkbox
                name="anonymous_results"
                :label="__('polls.fields.anonymous_results')"
                :help="__('polls.fields.anonymous_results_help')"
                :checked="(bool) old('anonymous_results', $poll?->anonymous_results ?? true)"
            />
        </div>
    </x-card>

    <div class="flex flex-wrap gap-3">
        <x-button type="submit">{{ $submitLabel }}</x-button>
        <x-button :href="$poll ? route('polls.show', $poll) : route('dashboard')" variant="secondary">
            {{ __('app.actions.cancel') }}
        </x-button>
    </div>
</form>
