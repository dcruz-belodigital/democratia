<x-layouts.app :title="__('polls.edit.title')">
    <x-page-header :heading="__('polls.edit.heading')" :subheading="__('polls.edit.subheading')">
        <x-slot:actions>
            <x-button :href="route('polls.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    @if ($hasBallots)
        <x-alert variant="warning" class="mb-6">{{ __('polls.edit.locked_notice') }}</x-alert>
    @endif

    <x-poll-form
        :poll="$poll"
        :action="route('polls.update', $poll)"
        method="PUT"
        :submit-label="__('polls.edit.submit')"
        :has-ballots="$hasBallots"
        :chosen-invitees="$chosenInvitees"
    />
</x-layouts.app>
