@props(['active' => false])

<a
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge([
        'class' => 'inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-medium '
            .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus '.($active
            ? 'bg-accent-soft text-accent-soft-ink'
            : 'text-muted hover:bg-sunken hover:text-ink'),
    ]) }}
>
    {{ $slot }}
</a>
