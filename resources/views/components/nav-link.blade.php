@props(['active' => false])

<a
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge([
        'class' => 'rounded-md px-3 py-1.5 text-sm font-medium '.($active
            ? 'bg-accent-soft text-accent-soft-ink'
            : 'text-muted hover:bg-sunken hover:text-ink'),
    ]) }}
>
    {{ $slot }}
</a>
