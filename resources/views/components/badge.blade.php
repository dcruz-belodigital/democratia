@props(['variant' => 'neutral'])

@php
    $palette = match ($variant) {
        'accent' => 'bg-accent-soft text-accent-soft-ink',
        'success' => 'bg-success-soft text-success-soft-ink',
        'warning' => 'bg-warning-soft text-warning-soft-ink',
        'danger' => 'bg-danger-soft text-danger-soft-ink',
        default => 'bg-sunken text-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium '.$palette]) }}>
    {{ $slot }}
</span>
