@props([
    'label',
    'value',
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-sunken px-4 py-3']) }}>
    <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ $label }}</dt>
    <dd class="mt-1 text-xl font-semibold tabular-nums">{{ $value }}</dd>
    @if ($hint)
        <p class="mt-1 text-xs text-subtle">{{ $hint }}</p>
    @endif
</div>
