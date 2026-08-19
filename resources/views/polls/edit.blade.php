<x-layouts.app :title="__('polls.edit.title')">
    <x-page-header :heading="__('polls.edit.heading')" :subheading="__('polls.edit.subheading')">
        <x-slot:actions>
            <x-button :href="route('polls.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    @if ($pendingImpact)
        <x-poll-update-confirmation
            :sentences="$pendingImpact['sentences']"
            :destructive="$pendingImpact['destructive']"
            form="poll-settings"
        />
    @endif

    @if ($isLive)
        <x-alert variant="warning" class="mb-6">
            {{ $hasBallots ? __('polls.edit.locked_notice') : __('polls.edit.live_notice') }}
        </x-alert>
    @endif

    <x-poll-form
        id="poll-settings"
        :poll="$poll"
        :action="route('polls.update', $poll)"
        method="PUT"
        :submit-label="__('polls.edit.submit')"
        :has-ballots="$hasBallots"
        :chosen-invitees="$chosenInvitees"
    />
</x-layouts.app>
