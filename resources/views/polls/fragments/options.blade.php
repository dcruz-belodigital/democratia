{{--
    The options a participant can see, plus the form to add one when the phase and
    the poll's settings allow it.

    Re-rendered wholesale by the refresh control. Because the add-option form lives
    inside the fragment, a refresh while somebody is typing would discard what they
    typed — so the form is deliberately *outside* the refreshed region on the poll
    page, and this partial renders only the list.
--}}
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

                @if ($option->description)
                    <p class="text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>
                @endif

                <x-option-attribution
                    :poll="$poll"
                    :option="$option"
                    :is-own="$option->wasSubmittedBy($participant)"
                />

                @if ($option->wasSubmittedBy($participant) && $poll->allow_participant_option_edits && $poll->acceptsOptionsAt())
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
