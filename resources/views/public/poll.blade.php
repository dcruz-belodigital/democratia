@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $needsName = $participant === null && $mayParticipate;
    $ownOptions = $participant === null
        ? collect()
        : $options->filter(fn ($option) => $option->wasSubmittedBy($participant));
    $mayEditOwnOptions = $poll->allow_participant_option_edits && $poll->acceptsOptionsAt();
@endphp

<x-layouts.app :title="$poll->title">
    <x-page-header :heading="$poll->title" :subheading="$poll->description">
        <x-slot:actions>
            @if ($canSeeResults)
                <x-button :href="route('poll.results', $poll)" size="sm">{{ __('results.title') }}</x-button>
            @endif
            @if ($ballot !== null)
                <x-button :href="route('poll.receipt', $poll)" variant="secondary" size="sm">
                    {{ __('ballots.receipt.title') }}
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    <div class="space-y-6">
        <x-card>
            <div class="flex flex-wrap items-center gap-2">
                <x-poll-status-badge :status="$poll->status" />
                <x-badge>{{ $poll->voting_method->label() }}</x-badge>
            </div>

            <p class="mt-4 text-sm text-muted">{{ $poll->status->description() }}</p>

            @if ($label = $presenter->scheduleLabel($poll))
                <p class="mt-3 text-sm">{{ $label }}</p>
            @endif

            @if ($deadline = $presenter->nextDeadline($poll))
                <p class="mt-1 text-xs text-subtle">
                    <span class="font-medium">{{ __('polls.card.next_deadline') }}:</span>
                    <x-countdown :deadline="$deadline" />
                </p>
            @endif

            <p class="mt-3 text-xs text-subtle">
                {{ __('polls.schedule.timezone_note', ['timezone' => $poll->timezone]) }}
            </p>

            @if ($canVote)
                <div class="mt-5">
                    <x-button :href="route('poll.ballot.create', $poll)">
                        {{ $ballot === null ? __('ballots.start') : __('ballots.edit') }}
                    </x-button>
                </div>
            @endif
        </x-card>

        @if ($poll->instructions)
            <x-alert>{{ $poll->instructions }}</x-alert>
        @endif

        @if ($needsName)
            <x-card :title="__('ballots.guest.heading')">
                <p class="mb-4 text-sm text-muted">{{ __('ballots.guest.body') }}</p>

                <form method="POST" action="{{ route('poll.participant.store', $poll) }}" class="space-y-4">
                    @csrf
                    <x-form.field name="display_name" :label="__('ballots.guest.name_label')" required>
                        <x-form.input required maxlength="120" :value="old('display_name', auth()->user()?->name)" />
                    </x-form.field>

                    <x-button type="submit">{{ __('ballots.guest.submit') }}</x-button>
                </form>

                <p class="mt-4 text-xs text-subtle">{{ __('ballots.guest.cookie_note') }}</p>
            </x-card>
        @elseif ($participant !== null)
            <p class="text-sm text-muted">
                {{ __('ballots.guest.joined', ['name' => $participant->display_name]) }}
            </p>
        @endif

        <x-card :title="__('options.heading')">
            @if ($options->isEmpty())
                <x-empty-state :message="__('options.empty_participant')" />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($options as $option)
                        <li class="space-y-2 py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <h3 class="font-medium">{{ $option->subject }}</h3>
                                @if ($option->wasSubmittedBy($participant))
                                    <x-badge variant="accent">{{ __('options.your_option') }}</x-badge>
                                @endif
                            </div>

                            <p class="text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>

                            @if ($poll->show_option_submitter_names)
                                <p class="text-xs text-subtle">
                                    {{ $option->wasSubmittedBy($participant)
                                        ? __('options.submitted_by_you')
                                        : __('options.submitted_by', ['name' => $option->submitted_by_name]) }}
                                </p>
                            @else
                                <p class="text-xs text-subtle">{{ __('options.submitted_anonymously') }}</p>
                            @endif

                            @if ($option->wasSubmittedBy($participant) && $mayEditOwnOptions)
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <x-button
                                        :href="route('poll.options.edit', ['poll' => $poll, 'option' => $option])"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        {{ __('app.actions.edit') }}
                                    </x-button>

                                    <x-confirm-form
                                        :action="route('poll.options.destroy', ['poll' => $poll, 'option' => $option])"
                                        method="DELETE"
                                        :label="__('app.actions.withdraw')"
                                        :message="__('options.remove.confirm')"
                                    />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        @if ($canSubmitOption && $participant !== null)
            <x-card :title="__('options.add.heading')">
                <x-option-form
                    :action="route('poll.options.store', $poll)"
                    :submit-label="__('options.add.submit')"
                    :default-name="$participant->display_name"
                    :name-editable="false"
                />
            </x-card>
        @elseif (! $poll->option_mode->isOpenToParticipants() && $poll->status->acceptsOptions())
            <x-alert>{{ __('options.participant.owner_only_notice') }}</x-alert>
        @endif
    </div>
</x-layouts.app>
