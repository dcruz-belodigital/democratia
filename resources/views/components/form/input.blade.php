{{-- Inside an x-form.field, the name and aria wiring come from that field. --}}
@aware(['name' => null, 'help' => null])

@props(['type' => 'text'])

@inject('controlAttributes', App\Support\FormControlAttributes::class)

@php
    // A control given its own name — a filter input, say — has no owning field, so
    // nothing is derived and the attributes it was passed stand as written.
    $field = $attributes->has('name')
        ? []
        : $controlAttributes->for($name ?? null, $help ?? null, $errors);
@endphp

<input
    type="{{ $type }}"
    {{ $attributes->merge($field)->merge([
        'class' => 'block w-full rounded-md border border-line bg-raised px-3 py-2 text-sm text-ink '
            .'placeholder:text-subtle aria-invalid:border-danger disabled:cursor-not-allowed disabled:bg-sunken disabled:text-subtle',
    ]) }}
>
