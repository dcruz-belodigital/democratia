@props([
    'route',
    'filters',
    'mode',
])

{{--
    Two links, not a form: switching layout is a different view of the same URL, so it
    belongs in the address bar and in the back button's history.

    Icon-only, because it sits beside the refresh control in a single row and the two
    layouts are the most recognisable pair of icons in the set. Each still carries its
    label as an accessible name and as a tooltip — the label is hidden, not removed.

    `aria-pressed` rather than `aria-current`: these are toggle buttons for one setting,
    not navigation between pages. The active one is marked by fill *and* by
    `aria-pressed`, so the state never rests on colour alone.
--}}
<div
    {{ $attributes->merge(['class' => 'inline-flex shrink-0 rounded-lg border border-line bg-raised p-1']) }}
    role="group"
    aria-label="{{ __('common.view.label') }}"
>
    @foreach (App\Enums\CollectionViewMode::cases() as $candidate)
        @php $isActive = $mode === $candidate; @endphp

        <a
            href="{{ $route.'?'.http_build_query($filters->toQuery(['view' => $candidate->value])) }}"
            aria-pressed="{{ $isActive ? 'true' : 'false' }}"
            title="{{ $candidate->label() }}"
            @class([
                'inline-flex size-8 items-center justify-center rounded-md transition-colors',
                'bg-accent-soft text-accent-soft-ink' => $isActive,
                'text-muted hover:bg-sunken hover:text-ink' => ! $isActive,
            ])
        >
            <x-icon :name="$candidate->isCard() ? 'grid' : 'list'" class="size-4" />
            <span class="sr-only">{{ $candidate->label() }}</span>
        </a>
    @endforeach
</div>
