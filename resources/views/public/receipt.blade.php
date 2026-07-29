@inject('presenter', App\Support\PollCardPresenter::class)

@php
    use Carbon\CarbonImmutable;

    $isRanking = $poll->voting_method->isRanking();
@endphp

<x-layouts.app :title="__('ballots.receipt.title')">
    <x-page-header :heading="__('ballots.receipt.heading')" :subheading="$poll->title">
        <x-slot:actions>
            <x-button :href="route('poll.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <x-alert variant="success">
            <p>{{ __('ballots.receipt.submitted_at', [
                'date' => $presenter->formatted($poll, CarbonImmutable::instance($ballot->submitted_at)),
            ]) }}</p>

            @if ($ballot->updated_at->gt($ballot->submitted_at))
                <p class="mt-1">{{ __('ballots.receipt.updated_at', [
                    'date' => $presenter->formatted($poll, CarbonImmutable::instance($ballot->updated_at)),
                ]) }}</p>
            @endif
        </x-alert>

        <x-card :title="$isRanking ? __('ballots.receipt.your_ranking') : __('ballots.receipt.your_selection')">
            @if ($isRanking)
                <ol class="space-y-2">
                    @foreach ($ballot->preferences as $preference)
                        <li class="flex items-baseline gap-3 rounded-lg border border-line bg-sunken px-3 py-2">
                            <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-semibold text-accent-soft-ink">
                                {{ $preference->rank }}
                            </span>
                            <span class="font-medium">{{ $preference->pollOption->subject }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <ul class="space-y-2">
                    @foreach ($ballot->selections as $selection)
                        <li class="rounded-lg border border-line bg-sunken px-3 py-2 font-medium">
                            {{ $selection->pollOption->subject }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card>
            {{-- Deliberately no totals of any kind before publication. --}}
            @if ($canSeeResults)
                <p class="text-sm">{{ __('ballots.receipt.results_available') }}</p>
                <div class="mt-4">
                    <x-button :href="route('poll.results', $poll)" size="sm">{{ __('results.title') }}</x-button>
                </div>
            @else
                <p class="text-sm text-muted">{{ __('ballots.receipt.results_note') }}</p>
            @endif

            <p class="mt-4 text-sm">
                @if ($poll->allow_ballot_edits && $poll->acceptsVotesAt())
                    {{ __('ballots.receipt.body_editable', [
                        'date' => $presenter->formatted($poll, CarbonImmutable::instance($poll->voting_close_at)),
                    ]) }}
                @else
                    {{ __('ballots.receipt.body_final') }}
                @endif
            </p>

            @if ($poll->allow_ballot_edits && $poll->acceptsVotesAt())
                <div class="mt-4">
                    <x-button :href="route('poll.ballot.create', $poll)" variant="secondary" size="sm">
                        {{ __('ballots.edit') }}
                    </x-button>
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
