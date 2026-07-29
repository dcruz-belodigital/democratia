@props([
    'name',
    'label',
    'help' => null,
    'required' => false,
])

@inject('controlAttributes', App\Support\FormControlAttributes::class)

@php
    $id = $controlAttributes->id($name);
    $hasError = $errors->has($controlAttributes->errorKey($name));
@endphp

{{--
    This component owns the label, help text and error message. The control itself
    arrives as a slot and takes its own `name`, `id` and aria attributes from this
    component's props via `@aware` — a slot cannot be given attributes from here.
--}}
<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }}>
    <label for="{{ $id }}" class="block text-sm font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
            <span class="sr-only">({{ __('app.misc.required') }})</span>
        @else
            <span class="ml-1 text-xs font-normal text-subtle">({{ __('app.misc.optional') }})</span>
        @endif
    </label>

    {{ $slot }}

    @if ($help)
        <p id="{{ $id }}-help" class="text-xs text-muted">{{ $help }}</p>
    @endif

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-xs font-medium text-danger">
            {{ $errors->first($controlAttributes->errorKey($name)) }}
        </p>
    @endif
</div>
