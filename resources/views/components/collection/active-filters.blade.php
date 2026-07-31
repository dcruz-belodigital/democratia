@props([
    'route',
    'filters',
    'mode',
])

@php
    $chips = $filters->chips();
@endphp

{{--
    What is currently narrowing the collection, and a way out of each.

    Worth its own row because the panel above may be collapsed: without this, a
    reader arriving on a filtered link sees a short list and no explanation.
--}}
@if ($chips !== [])
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium tracking-wide text-muted uppercase">
            {{ __('common.filters.active') }}
        </span>

        @foreach ($chips as $chip)
            <a
                href="{{ $route.'?'.http_build_query($chip['without'] + ['view' => $mode->value]) }}"
                class="group inline-flex min-h-8 items-center gap-1.5 rounded-full bg-accent-soft px-3 text-xs font-medium text-accent-soft-ink hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <span>{{ $chip['label'] }}: {{ $chip['value'] }}</span>
                <x-icon name="close" class="size-3.5 opacity-60 group-hover:opacity-100" />
                <span class="sr-only">{{ __('common.filters.remove', ['filter' => $chip['label']]) }}</span>
            </a>
        @endforeach

        <a
            href="{{ $route.'?view='.$mode->value }}"
            class="inline-flex min-h-8 items-center rounded-full px-3 text-xs font-medium text-muted underline-offset-2 hover:text-ink hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
        >
            {{ __('common.actions.clear_filters') }}
        </a>
    </div>
@endif
