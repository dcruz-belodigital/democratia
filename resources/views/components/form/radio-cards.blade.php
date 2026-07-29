@props([
    'name',
    'legend',
    'options',
    'selected' => null,
    'help' => null,
])

{{-- $options is a list of enum cases exposing label() and description(). --}}
<fieldset class="space-y-2">
    <legend class="text-sm font-medium">{{ $legend }}</legend>

    @if ($help)
        <p class="text-xs text-muted">{{ $help }}</p>
    @endif

    <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($options as $option)
            @php $id = $name.'-'.$option->value; @endphp
            <label
                for="{{ $id }}"
                class="flex cursor-pointer gap-3 rounded-lg border border-line bg-raised p-3 text-sm hover:bg-sunken has-checked:border-accent has-checked:bg-accent-soft"
            >
                <input
                    type="radio"
                    id="{{ $id }}"
                    name="{{ $name }}"
                    value="{{ $option->value }}"
                    @checked((string) $selected === $option->value)
                    {{ $attributes->merge(['class' => 'mt-0.5 size-4 shrink-0 border-line-strong text-accent']) }}
                >
                <span class="space-y-1">
                    <span class="block font-medium">{{ $option->label() }}</span>
                    <span class="block text-xs text-muted">{{ $option->description() }}</span>
                </span>
            </label>
        @endforeach
    </div>

    @error($name)
        <p class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</fieldset>
