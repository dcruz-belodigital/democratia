@props([
    'polls',
    'mode',
    'emptyMessage',
])

{{--
    One place that turns a paginator of polls into either layout, so the card view
    and the list view can never disagree about emptiness, pagination or ordering.

    Both branches render the same records in the same order; only the row markup
    differs. The empty state is chosen by the caller, because "no polls yet" and
    "no polls match these filters" ask for different next steps.
--}}
@if ($polls->isEmpty())
    <x-empty-state :message="$emptyMessage">
        @isset($emptyAction)
            <x-slot:action>{{ $emptyAction }}</x-slot:action>
        @endisset
    </x-empty-state>
@elseif ($mode->isList())
    <div class="overflow-hidden rounded-xl border border-line bg-raised">
        {{-- Column headings for the wide layout; each row repeats them for narrow. --}}
        <div class="hidden gap-4 border-b border-line px-4 py-2.5 text-xs font-medium tracking-wide text-muted uppercase sm:flex">
            <span class="flex-1">{{ __('polls.list.poll') }}</span>
            <span class="w-40 shrink-0">{{ __('polls.list.stage') }}</span>
            <span class="w-36 shrink-0">{{ __('polls.list.you') }}</span>
            <span class="w-32 shrink-0">{{ __('common.filters.method') }}</span>
            <span class="w-44 shrink-0">{{ __('polls.card.next_deadline') }}</span>
            {{--
                Wide enough for the longest action label in any locale — measured, not
                guessed: "Acrescentar opções" needs 161px including the button's own
                padding. The row's action column carries the same width, and the button
                inside it refuses to wrap, so no label can make one row taller than the
                rest. Adding a longer label than this means widening both together.
            --}}
            <span class="w-44 shrink-0">{{ __('polls.list.action') }}</span>
        </div>

        <div class="divide-y divide-line">
            @foreach ($polls as $poll)
                <x-poll-row :poll="$poll" />
            @endforeach
        </div>
    </div>
@else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($polls as $poll)
            <x-poll-card :poll="$poll" />
        @endforeach
    </div>
@endif

@if ($polls->hasPages())
    <div class="mt-6">{{ $polls->links() }}</div>
@endif
