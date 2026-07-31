{{-- Inside an x-form.field, the name and aria wiring come from that field. --}}
@aware(['name' => null, 'help' => null])

@props(['rows' => 4])

@inject('controlAttributes', App\Support\FormControlAttributes::class)

@php
    $field = $attributes->has('name')
        ? []
        : $controlAttributes->for($name ?? null, $help ?? null, $errors);
@endphp

<textarea
    rows="{{ $rows }}"
    {{ $attributes->merge($field)->merge([
        'class' => 'block w-full rounded-lg border border-line bg-raised px-3 py-2.5 text-sm text-ink '
            .'placeholder:text-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus '
            .'aria-invalid:border-danger disabled:cursor-not-allowed disabled:bg-sunken disabled:text-subtle',
    ]) }}
>{{ $slot }}</textarea>
