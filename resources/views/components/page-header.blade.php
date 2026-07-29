@props([
    'heading',
    'subheading' => null,
])

<div {{ $attributes->merge(['class' => 'mb-8 flex flex-wrap items-start justify-between gap-4']) }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $heading }}</h1>
        @if ($subheading)
            <p class="mt-2 max-w-2xl text-sm text-muted">{{ $subheading }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
