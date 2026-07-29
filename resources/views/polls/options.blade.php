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
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xs font-semibold text-muted">{{ $index + 1 }}</span>
                                    <h3 class="font-medium">{{ $option->subject }}</h3>
                                </div>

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
                                    <p class="text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>
                                    @if ($poll->show_option_submitter_names)
                                        <p class="text-xs text-subtle">
                                            {{ __('options.submitted_by', ['name' => $option->submitted_by_name]) }}
                                        </p>
                                    @endif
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
                        :default-name="auth()->user()->name"
                    />
                </x-card>
            @else
                <x-alert variant="warning">{{ __('options.errors.immutable') }}</x-alert>
            @endif
        </div>
    </div>
</x-layouts.app>
