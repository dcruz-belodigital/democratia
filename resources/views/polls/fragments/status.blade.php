@inject('presenter', App\Support\PollCardPresenter::class)

{{--
    The poll's current phase, its next deadline, and the one action it implies.

    Included by the poll page and re-rendered on its own by the refresh control, so
    the two can never disagree. Everything it shows is derived from the poll and the
    gates the controller just re-evaluated — nothing is cached here.
--}}
<div class="flex flex-wrap items-center gap-2">
    <x-poll-status-badge :status="$poll->status" />
    <x-badge>{{ $poll->voting_method->label() }}</x-badge>
</div>

<p class="mt-4 text-sm text-muted">{{ $poll->status->description() }}</p>

@if ($label = $presenter->scheduleLabel($poll))
    <p class="mt-3 text-sm">{{ $label }}</p>
@endif

@if ($deadline = $presenter->nextDeadline($poll))
    <p class="mt-1 text-xs text-subtle">
        <span class="font-medium">{{ __('polls.card.next_deadline') }}:</span>
        <x-countdown :deadline="$deadline" />
    </p>
@endif

<p class="mt-3 text-xs text-subtle">
    {{ __('polls.schedule.timezone_note', ['timezone' => $poll->timezone]) }}
</p>

<div class="mt-5 flex flex-wrap gap-3">
    @if ($canVote)
        <x-button :href="route('poll.ballot.create', $poll)">
            {{ $ballot === null ? __('ballots.start') : __('ballots.edit') }}
        </x-button>
    @endif

    @if ($canSeeResults)
        <x-button :href="route('poll.results', $poll)" variant="secondary">
            {{ __('results.title') }}
        </x-button>
    @endif

    @if ($ballot !== null)
        <x-button :href="route('poll.receipt', $poll)" variant="ghost">
            {{ __('ballots.receipt.title') }}
        </x-button>
    @endif
</div>
