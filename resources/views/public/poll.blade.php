@inject('presenter', App\Support\PollCardPresenter::class)

@php
    // A visitor with no account may read everything on this page. The sign-in
    // prompt appears only while there is something here for them to do.
    $isVisitor = auth()->guest();
    $invitesSignIn = $isVisitor && ($poll->acceptsVotesAt() || $poll->acceptsParticipantOptionsAt());
    $mayEditOwnOptions = $poll->allow_participant_option_edits && $poll->acceptsOptionsAt();
@endphp

<x-layouts.app :title="$poll->title">
    <x-page-header :heading="$poll->title" :subheading="$poll->description">
        <x-slot:actions>
            @if ($canSeeResults)
                <x-button :href="route('poll.results', $poll)" size="sm">{{ __('results.title') }}</x-button>
            @endif
            @if ($ballot !== null)
                <x-button :href="route('poll.receipt', $poll)" variant="secondary" size="sm">
                    {{ __('ballots.receipt.title') }}
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    <div class="space-y-6">
        {{--
            Status, deadline and the action they imply, refreshed together. Splitting
            them would let a stale button outlive the state that allowed it.

            The heading is not decoration. A refresh region reserves a row for its own
            controls, so without one the card opened with an empty band and a button
            floating in it — and this is the first thing under the page title, where that
            gap read as a rendering fault. Every other region on the page fills that row,
            either with a heading of its own or with a toolbar.
        --}}
        <x-card>
            <x-refresh-region
                :url="route('poll.fragments.status', $poll)"
                :label="__('refresh.poll')"
                :heading="__('polls.show.status_title')"
            >
                @include('polls.fragments.status', [
                    'poll' => $poll,
                    'participant' => $participant,
                    'ballot' => $ballot,
                    'canVote' => $canVote,
                    'canSubmitOption' => $canSubmitOption,
                    'canSeeResults' => $canSeeResults,
                ])
            </x-refresh-region>
        </x-card>

        @if ($poll->instructions)
            <x-alert>{{ $poll->instructions }}</x-alert>
        @endif

        @if ($invitesSignIn)
            {{--
                Both links point at routes that require an account. Following one
                as a visitor stores it as the intended destination, so signing in
                returns here rather than to the dashboard.
            --}}
            <x-card :title="__('ballots.sign_in.heading')">
                <p class="text-sm text-muted">{{ __('ballots.sign_in.body') }}</p>

                <div class="mt-5 flex flex-wrap gap-3">
                    <x-button :href="route('poll.participate', $poll)">{{ __('ballots.sign_in.action') }}</x-button>
                    <x-button :href="route('register')" variant="secondary">
                        {{ __('ballots.sign_in.register') }}
                    </x-button>
                </div>

                <p class="mt-4 text-xs text-subtle">{{ __('ballots.sign_in.returns_here') }}</p>
            </x-card>
        @elseif ($participant !== null)
            <p class="text-sm text-muted">
                {{ __('ballots.sign_in.joined', ['name' => $participant->displayName()]) }}
            </p>
        @endif

        {{--
            The list refreshes. The add-option form is a separate card below, outside
            the refreshed region, so a refresh never discards what somebody is typing.
        --}}
        <x-card>
            <x-refresh-region
                :url="route('poll.fragments.options', $poll)"
                :label="__('refresh.options')"
                :heading="__('options.heading')"
            >
                @include('polls.fragments.options', [
                    'poll' => $poll,
                    'participant' => $participant,
                    'options' => $options,
                    'canSubmitOption' => $canSubmitOption,
                ])
            </x-refresh-region>
        </x-card>

        {{-- No participant record is needed first: contributing creates one. --}}
        @if ($canSubmitOption)
            <x-card :title="__('options.add.heading')">
                <x-option-form
                    :action="route('poll.options.store', $poll)"
                    :submit-label="__('options.add.submit')"
                    :attribution="$poll->show_option_submitter_names ? auth()->user()->name : null"
                />
            </x-card>
        @elseif (! $poll->option_mode->isOpenToParticipants() && $poll->status->acceptsOptions())
            <x-alert>{{ __('options.participant.owner_only_notice') }}</x-alert>
        @endif
    </div>
</x-layouts.app>
