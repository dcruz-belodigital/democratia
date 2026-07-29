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

    $dimensions = match ($size) {
        'sm' => 'px-2.5 py-1.5 text-xs',
        'lg' => 'px-5 py-2.5 text-base',
        default => 'px-4 py-2 text-sm',
    };

    $classes = 'inline-flex items-center justify-center gap-2 rounded-md font-semibold '
        .'disabled:cursor-not-allowed disabled:opacity-50 '.$palette.' '.$dimensions;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
