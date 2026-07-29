@props([
    'action',
    'method' => 'POST',
    'option' => null,
    'submitLabel',
    'defaultName' => '',
    'nameEditable' => true,
])

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="subject" :label="__('options.fields.subject')" :help="__('options.fields.subject_help')" required>
        <x-form.input required maxlength="160" :value="old('subject', $option?->subject)" />
    </x-form.field>

    <x-form.field
        name="description"
        :label="__('options.fields.description')"
        :help="__('options.fields.description_help')"
        required
    >
        <x-form.textarea required maxlength="2000">{{ old('description', $option?->description) }}</x-form.textarea>
    </x-form.field>

    <x-form.field
        name="submitted_by_name"
        :label="__('options.fields.submitted_by_name')"
        :help="__('options.fields.submitted_by_name_help')"
        required
    >
        <x-form.input
            required
            maxlength="120"
            :value="old('submitted_by_name', $option?->submitted_by_name ?? $defaultName)"
            :readonly="! $nameEditable"
        />
    </x-form.field>

    <x-button type="submit">{{ $submitLabel }}</x-button>
</form>
