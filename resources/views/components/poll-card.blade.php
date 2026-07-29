@props(['poll'])

@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $viewer = auth()->user();
    $action = $presenter->primaryAction($poll, $viewer);
    $role = $presenter->roleLabel($poll, $viewer);
    $deadline = $presenter->nextDeadline($poll);
    $schedule = $presenter->scheduleLabel($poll);
    $isOwner = $poll->isOwnedBy($viewer);
@endphp

<article {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-xl border border-line bg-raised p-5 shadow-card']) }}>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="font-semibold tracking-tight">
                <a href="{{ $action['url'] }}" class="hover:underline">{{ $poll->title }}</a>
            </h3>
            @if ($role)
                <p class="mt-1 text-xs text-subtle">{{ $role }}</p>
            @endif
        </div>

        <x-poll-status-badge :status="$poll->status" />
    </div>

    <div class="flex flex-wrap gap-1.5">
        <x-badge>{{ $poll->visibility->label() }}</x-badge>
        <x-badge>{{ $poll->voting_method->label() }}</x-badge>
        @if ($isOwner)
            <x-badge>{{ trans_choice('options.count', $poll->options_count ?? 0, ['count' => $poll->options_count ?? 0]) }}</x-badge>
        @endif
    </div>

    @if ($schedule)
        <div class="space-y-1">
            <p class="text-xs text-muted">{{ $schedule }}</p>
            @if ($deadline)
                <p class="text-xs text-subtle">
                    <span class="font-medium">{{ __('polls.card.next_deadline') }}:</span>
                    <x-countdown :deadline="$deadline" />
                </p>
            @endif
        </div>
    @endif

    @if ($isOwner && $poll->status->acceptsBallots())
        <p class="text-xs text-muted">
            {{ __('polls.card.ballots_submitted', [
                'count' => $poll->ballots_count ?? 0,
                'total' => $poll->participants_count ?? 0,
            ]) }}
        </p>
    @endif

    <div class="mt-auto flex flex-wrap gap-2 pt-1">
        <x-button :href="$action['url']" size="sm" variant="secondary">{{ $action['label'] }}</x-button>

        @if ($isOwner && $poll->hasPublishedResults())
            <x-button :href="route('polls.results.show', $poll)" size="sm" variant="ghost">
                {{ __('polls.card.action_view_results') }}
            </x-button>
        @endif
    </div>
</article>
