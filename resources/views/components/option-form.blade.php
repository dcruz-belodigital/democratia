@props([
    'action',
    'method' => 'POST',
    'option' => null,
    'submitLabel',
    'attribution' => null,
])

{{--
    The submitter is the signed-in account, so this form has no name field and no
    hidden identity input either. Where the poll credits contributors, the name is
    rendered as a sentence: it states what will be recorded rather than inviting
    anyone to choose it.
--}}
<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="subject" :label="__('options.fields.subject')" :help="__('options.fields.subject_help')" required>
        <x-form.input required maxlength="160" autocomplete="off" :value="old('subject', $option?->subject)" />
    </x-form.field>

    <x-form.field
        name="description"
        :label="__('options.fields.description')"
        :help="__('options.fields.description_help')"
    >
        <x-form.textarea rows="4" maxlength="2000">{{ old('description', $option?->description) }}</x-form.textarea>
    </x-form.field>

    @if ($attribution !== null)
        <p class="text-sm text-muted">{{ __('options.fields.attribution_note', ['name' => $attribution]) }}</p>
    @endif

    <x-button type="submit" size="lg">{{ $submitLabel }}</x-button>
</form>
