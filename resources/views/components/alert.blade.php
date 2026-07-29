@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $palette = match ($variant) {
        'success' => 'border-success/40 bg-success-soft text-success-soft-ink',
        'warning' => 'border-warning/40 bg-warning-soft text-warning-soft-ink',
        'danger' => 'border-danger/40 bg-danger-soft text-danger-soft-ink',
        default => 'border-accent/40 bg-accent-soft text-accent-soft-ink',
    };

    $role = in_array($variant, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.$palette]) }}>
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif

    <div @class(['mt-1' => $title])>{{ $slot }}</div>
</div>
