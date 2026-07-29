@props([
    'title' => null,
    'subtitle' => null,
    'as' => 'div',
])

<{{ $as }} {{ $attributes->merge(['class' => 'rounded-xl border border-line bg-raised p-5 shadow-card sm:p-6']) }}>
    @if ($title || $subtitle)
        <div class="mb-4">
            @if ($title)
                <h2 class="text-base font-semibold tracking-tight">{{ $title }}</h2>
            @endif
            @if ($subtitle)
                <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
            @endif
        </div>
    @endif

    {{ $slot }}
</{{ $as }}>
