<x-layouts.app :title="__('polls.create.title')">
    <x-page-header :heading="__('polls.create.heading')" :subheading="__('polls.create.subheading')" />

    <x-validation-errors />

    <x-poll-form
        :action="route('polls.store')"
        method="POST"
        :submit-label="__('polls.create.submit')"
        :chosen-invitees="$chosenInvitees"
    />
</x-layouts.app>
