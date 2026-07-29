<x-layouts.app :title="__('options.edit.heading')">
    <x-page-header :heading="__('options.edit.heading')" :subheading="$poll->title">
        <x-slot:actions>
            <x-button :href="route('poll.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    <x-card>
        <x-option-form
            :action="route('poll.options.update', ['poll' => $poll, 'option' => $option])"
            method="PUT"
            :option="$option"
            :submit-label="__('options.edit.submit')"
            :name-editable="false"
        />
    </x-card>
</x-layouts.app>
