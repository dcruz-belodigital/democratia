@props(['message'])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-dashed border-line-strong px-4 py-8 text-center']) }}>
    <p class="text-sm text-muted">{{ $message }}</p>

    @isset($action)
        <div class="mt-4 flex justify-center">{{ $action }}</div>
    @endisset
</div>
