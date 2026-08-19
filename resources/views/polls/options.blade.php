<x-layouts.app :title="__('options.manage_heading')" wide>
    <x-page-header :heading="__('options.manage_heading')" :subheading="__('options.manage_subheading')">
        <x-slot:actions>
            <x-button :href="route('polls.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card :title="__('options.heading')">
                @if ($options->isEmpty())
                    <x-empty-state
                        :message="__('options.empty_owner', ['count' => config('democratia.polls.minimum_options')])"
                    />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($options as $index => $option)
                            <li class="space-y-3 py-5 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-baseline gap-2">
                                    <span class="text-xs font-semibold text-muted">{{ $index + 1 }}</span>
                                    <h3 class="font-medium">{{ $option->subject }}</h3>

                                    {{--
                                        Shown only on a poll that moderates suggestions. On every
                                        other poll every option is approved, and a badge saying so
                                        on every row would be noise that means nothing.
                                    --}}
                                    @if ($poll->moderatesParticipantOptions() || ! $option->isApproved())
                                        <x-badge :variant="$option->status->badgeVariant()">
                                            {{ $option->status->label() }}
                                        </x-badge>
                                    @endif
                                </div>

                                {{--
                                    The decision, offered where the suggestion is — with its
                                    description and its author visible above — rather than as a
                                    row of buttons in a separate queue. Approving is the quiet
                                    action; refusing carries an optional word to the person who
                                    suggested it, so it needs a field and cannot be a bare dialog.
                                --}}
                                @if ($canManage && $option->status->isPending())
                                    <div class="rounded-lg border border-line bg-sunken p-4">
                                        <div class="flex flex-wrap items-start gap-3">
                                            <form method="POST" action="{{ route('polls.options.approve', ['poll' => $poll, 'option' => $option]) }}">
                                                @csrf
                                                <x-button type="submit" size="sm">
                                                    {{ __('options.moderation.approve') }}
                                                </x-button>
                                            </form>

                                            <form
                                                method="POST"
                                                action="{{ route('polls.options.reject', ['poll' => $poll, 'option' => $option]) }}"
                                                class="flex flex-1 flex-wrap items-start gap-2"
                                            >
                                                @csrf
                                                <div class="min-w-48 flex-1">
                                                    <label for="reason-{{ $option->id }}" class="sr-only">
                                                        {{ __('options.moderation.reason') }}
                                                    </label>
                                                    <x-form.input
                                                        id="reason-{{ $option->id }}"
                                                        name="reason"
                                                        maxlength="500"
                                                        :placeholder="__('options.moderation.reason_placeholder')"
                                                    />
                                                </div>

                                                <x-button type="submit" variant="secondary" size="sm">
                                                    {{ __('options.moderation.reject') }}
                                                </x-button>
                                            </form>
                                        </div>

                                        <p class="mt-2 text-xs text-muted">{{ __('options.moderation.reason_help') }}</p>
                                    </div>
                                @endif

                                @if ($option->status === App\Enums\PollOptionStatus::Rejected && $option->rejection_reason)
                                    <p class="text-xs text-muted">
                                        {{ __('options.moderation.rejected_because', ['reason' => $option->rejection_reason]) }}
                                    </p>
                                @endif

                                @if ($canManage)
                                    <x-option-form
                                        :action="route('polls.options.update', ['poll' => $poll, 'option' => $option])"
                                        method="PUT"
                                        :option="$option"
                                        :submit-label="__('options.edit.submit')"
                                    />

                                    <x-confirm-form
                                        :action="route('polls.options.destroy', ['poll' => $poll, 'option' => $option])"
                                        method="DELETE"
                                        :label="__('app.actions.remove')"
                                        :message="__('options.remove.confirm')"
                                    />
                                @else
                                    @if ($option->description)
                                        <p class="text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>
                                    @endif
                                    <x-option-attribution :poll="$poll" :option="$option" />
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            @if ($canManage && $options->count() > 1)
                <x-card :title="__('options.reorder.heading')" :subtitle="__('options.reorder.help')">
                    <form method="POST" action="{{ route('polls.options.reorder', $poll) }}" class="space-y-3">
                        @csrf

                        <ul class="space-y-2">
                            @foreach ($options as $index => $option)
                                <li class="flex items-center gap-3">
                                    <label for="position-{{ $option->id }}" class="min-w-0 flex-1 truncate text-sm">
                                        {{ $option->subject }}
                                    </label>
                                    <select
                                        id="position-{{ $option->id }}"
                                        name="positions[{{ $option->id }}]"
                                        class="w-20 rounded-md border border-line bg-raised px-2 py-1.5 text-sm"
                                    >
                                        @for ($position = 1; $position <= $options->count(); $position++)
                                            <option value="{{ $position }}" @selected($position === $index + 1)>
                                                {{ $position }}
                                            </option>
                                        @endfor
                                    </select>
                                </li>
                            @endforeach
                        </ul>

                        <x-button type="submit" size="sm" variant="secondary">{{ __('app.actions.save') }}</x-button>
                    </form>
                </x-card>
            @endif
        </div>

        <div>
            @if ($canManage)
                <x-card :title="__('options.add.heading')">
                    <x-option-form
                        :action="route('polls.options.store', $poll)"
                        :submit-label="__('options.add.submit')"
                    />
                </x-card>
            @else
                <x-alert variant="warning">{{ __('options.errors.immutable') }}</x-alert>
            @endif
        </div>
    </div>
</x-layouts.app>
