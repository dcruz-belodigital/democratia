@props([
    'label',
    'value',
    'hint' => null,
    'layout' => 'block',
])

{{--
    One labelled number.

    Two layouts, because the same component is used at two very different widths. The
    `block` layout stacks the label above the value and suits a full-width row of stats.
    The `row` layout puts them side by side, which is the only thing that works in a
    narrow sidebar: a label like "Identified participants" cannot be forced into a
    quarter-column without either clipping or wrapping to four lines.

    Neither layout truncates. A number nobody can read is worse than a taller card.
--}}
@if ($layout === 'row')
    <div {{ $attributes->merge(['class' => 'flex items-baseline justify-between gap-3 border-b border-line py-2 last:border-0']) }}>
        <dt class="min-w-0 text-sm text-muted">
            {{ $label }}
            @if ($hint)
                <span class="mt-0.5 block text-xs text-subtle">{{ $hint }}</span>
            @endif
        </dt>
        <dd class="shrink-0 text-lg font-semibold tabular-nums">{{ $value }}</dd>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-sunken px-4 py-3']) }}>
        <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ $label }}</dt>
        <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</dd>
        @if ($hint)
            <p class="mt-1 text-xs text-subtle">{{ $hint }}</p>
        @endif
    </div>
@endif
