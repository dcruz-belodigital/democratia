{{-- Inside an x-form.field, the name and aria wiring come from that field. --}}
@aware(['name' => null, 'help' => null])

@props([])

@inject('controlAttributes', App\Support\FormControlAttributes::class)

@php
    $field = $attributes->has('name')
        ? []
        : $controlAttributes->for($name ?? null, $help ?? null, $errors);
@endphp

<select
    {{ $attributes->merge($field)->merge([
        'class' => 'block w-full rounded-md border border-line bg-raised px-3 py-2 text-sm text-ink '
            .'aria-invalid:border-danger disabled:cursor-not-allowed disabled:bg-sunken disabled:text-subtle',
    ]) }}
>
    {{ $slot }}
</select>
