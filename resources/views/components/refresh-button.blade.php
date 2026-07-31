@props([
    'label',
    'showLabel' => false,
])

{{--
    The control that refreshes the region it sits in.

    It talks to the enclosing `x-refresh-region` through Alpine's scope chain rather
    than through props, so a region has one refresh implementation however many
    places choose to trigger it.

    Deliberately quiet: bordered rather than filled, because refresh is never the
    action a reader came to perform. It still clears a 40px target, and the turn the
    icon takes is `motion-safe` so a reduced-motion preference gets a static icon.

    **The icon turns once per press, not for as long as the request takes.** Whether the
    work is still going is already said by the button being disabled and by its accessible
    name changing to "Refreshing…" — both of which a screen reader can report and neither
    of which depends on watching an icon. See `--animate-refresh-turn` in app.css.

    **A refresh says nothing when it succeeds.** This used to leave "Updated just now"
    beside the button, which is a message about the mechanism rather than about the poll:
    the reader pressed refresh, so they already know they refreshed. The spinner reports
    the work while it happens and the fresh markup is the result. Only a *failure* still
    speaks, because that is the case the reader cannot see for themselves.
--}}
<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <button
        type="button"
        x-on:click="refresh()"
        x-bind:disabled="busy"
        x-bind:aria-label="busy ? @js(__('refresh.in_progress')) : @js($label)"
        title="{{ $label }}"
        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-line px-2.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:cursor-not-allowed disabled:opacity-60"
    >
        {{-- The turn is added by `turn()` in app.js. It is named here so the class lives
             in the template Tailwind scans, and so the two cannot drift apart. --}}
        <x-icon
            name="refresh"
            class="size-4"
            data-refresh-icon
            data-turn-class="motion-safe:animate-refresh-turn"
        />

        @if ($showLabel)
            <span>{{ $label }}</span>
        @else
            <span class="sr-only">{{ $label }}</span>
        @endif
    </button>
</div>
