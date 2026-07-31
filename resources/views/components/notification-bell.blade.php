@props(['count' => 0])

@php
    $count = (int) $count;

    /*
     * The badge is capped so a long absence cannot stretch the toolbar. The
     * accessible label always carries the *real* number, because "99+" is a layout
     * compromise and should not be what a screen reader is told.
     */
    $badge = match (true) {
        $count > 99 => '99+',
        $count > 9 => '9+',
        default => (string) $count,
    };
@endphp

<a
    href="{{ route('notifications.index') }}"
    @class([
        'relative inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-2.5 text-sm font-medium',
        'hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
        'border-accent text-accent' => $count > 0,
        'border-line text-muted hover:text-ink' => $count === 0,
    ])
    aria-label="{{ $count > 0
        ? trans_choice('notifications.bell.with_unread', $count, ['count' => $count])
        : __('notifications.bell.none') }}"
>
    <x-icon name="bell" class="size-4" />

    {{-- Hidden entirely at zero: an empty badge is noise, not information. --}}
    @if ($count > 0)
        <span
            aria-hidden="true"
            class="min-w-5 rounded-full bg-accent px-1.5 py-0.5 text-center text-xs font-semibold text-accent-contrast tabular-nums"
        >{{ $badge }}</span>
    @endif
</a>
