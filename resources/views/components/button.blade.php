@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
    'size' => 'md',
])

@php
    $palette = match ($variant) {
        'primary' => 'bg-accent text-accent-contrast hover:bg-accent-hover',
        'secondary' => 'border border-line-strong bg-raised text-ink hover:bg-sunken',
        'danger' => 'bg-danger text-accent-contrast hover:bg-danger-hover',
        'ghost' => 'text-muted hover:bg-sunken hover:text-ink',
        default => 'bg-accent text-accent-contrast hover:bg-accent-hover',
    };

    /*
     * Sized by minimum height rather than padding alone, so a button is a
     * comfortable target whatever its label happens to be. `sm` is 36px — used
     * only for secondary actions inside dense rows — and every other size clears
     * the 44px that a finger needs.
     */
    $dimensions = match ($size) {
        'sm' => 'min-h-9 gap-1.5 px-3 text-sm',
        'lg' => 'min-h-12 gap-2 px-6 text-base',
        default => 'min-h-11 gap-2 px-4 text-sm',
    };

    /*
     * The focus ring is on every variant including ghost. A tertiary button that
     * shows no focus state is unusable by keyboard, which is the opposite of what
     * making it quieter was for.
     */
    $classes = 'inline-flex items-center justify-center rounded-lg font-semibold transition-colors '
        .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus '
        .'disabled:cursor-not-allowed disabled:opacity-50 '.$palette.' '.$dimensions;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
