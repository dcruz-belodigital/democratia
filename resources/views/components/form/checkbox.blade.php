@props([
    'name',
    'label',
    'help' => null,
    'checked' => false,
    'value' => '1',
])

@php
    $id = $attributes->get('id', $name);
@endphp

<div class="flex gap-3">
    {{-- The hidden field guarantees an explicit "off" value reaches the server. --}}
    <input type="hidden" name="{{ $name }}" value="0">
    <input
        type="checkbox"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes->except(['id', 'class'])->merge([
            'class' => 'mt-0.5 size-5 shrink-0 rounded border-line-strong text-accent '
                .'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
        ]) }}
    >
    <div class="space-y-1">
        <label for="{{ $id }}" class="block text-sm font-medium">{{ $label }}</label>
        @if ($help)
            <p class="text-xs text-muted">{{ $help }}</p>
        @endif
        @error($name)
            <p class="text-xs font-medium text-danger">{{ $message }}</p>
        @enderror
    </div>
</div>
