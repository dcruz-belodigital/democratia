@props(['poll'])

@php
    /*
     * Only drawn where the collection query has told us the pin state. Elsewhere —
     * the public directory, the admin list — the attribute is absent, and rendering a
     * toggle there would mean either a wrong initial state or a query per row.
     */
    $pinned = $poll->getAttribute('is_pinned');
@endphp

@if ($pinned !== null && auth()->check())
    {{--
        Pin a poll and it stays at the top of your collection.

        A form rather than a link, because it writes. `relative z-10` because a poll card
        stretches its own link across the whole card with a pseudo-element — without a
        stacking context the pin would be underneath it and unclickable.

        The state is carried by `aria-pressed` and by the accessible name, not only by the
        fill: "Pinned" and "Pin to the top" are different words for a screen reader, and
        the filled icon is the same shape either way.
    --}}
    <form
        method="POST"
        action="{{ route('polls.pin', $poll) }}"
        {{ $attributes->merge(['class' => 'relative z-10 shrink-0']) }}
    >
        @csrf

        <button
            type="submit"
            aria-pressed="{{ $pinned ? 'true' : 'false' }}"
            title="{{ $pinned ? __('polls.pin.unpin') : __('polls.pin.pin') }}"
            @class([
                'inline-flex size-9 items-center justify-center rounded-lg border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
                'border-accent bg-accent-soft text-accent-soft-ink' => $pinned,
                'border-transparent text-subtle hover:border-line hover:bg-sunken hover:text-ink' => ! $pinned,
            ])
        >
            <x-icon name="pin" class="size-4" />
            <span class="sr-only">{{ $pinned ? __('polls.pin.unpin') : __('polls.pin.pin') }}</span>
        </button>
    </form>
@endif
