@props(['poll'])

@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $viewer = auth()->user();
    $action = $presenter->primaryAction($poll, $viewer);
    $role = $presenter->role($poll, $viewer);
    $participation = $presenter->participationState($poll, $viewer);
    $needsAction = $presenter->needsAction($poll, $viewer);
    $deadline = $presenter->nextDeadline($poll);
    $isOwner = $poll->isOwnedBy($viewer);
@endphp

{{--
    A poll card carries the six things that decide whether to open it: what it is,
    what stage it is at, whether it wants something from the reader, who runs it,
    when it closes, and one action.

    Deliberately absent: the poll's settings. A card listing ballot-editing,
    anonymity and submitter attribution takes longer to read than the poll takes
    to open, and none of it changes the decision.
--}}
{{--
    No highlight for a poll that wants something, matching the list view: the "You" badge
    and the weight of the action button carry it. One feature written twice would
    otherwise have to be switched off twice.
--}}
<article
    {{ $attributes->merge(['class' => 'group relative flex flex-col gap-4 rounded-xl border border-line bg-raised p-5 shadow-card transition-shadow hover:shadow-overlay']) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="font-semibold tracking-tight">
                {{--
                    The whole card is the link target, via an overlay stretched from
                    this anchor, so the card keeps exactly one accessible name.
                --}}
                <a href="{{ $action['url'] }}" class="after:absolute after:inset-0 after:content-['']">
                    {{ $poll->title }}
                </a>
            </h3>

            <p class="mt-1 truncate text-xs text-subtle">
                {{ $isOwner ? __('polls.card.owned_by_you') : __('polls.card.run_by', ['name' => $poll->owner->name]) }}
            </p>
        </div>

        <div class="flex shrink-0 items-start gap-1.5">
            <x-poll-status-badge :status="$poll->status" />

            {{--
                An archived poll appears only in the archived collection, so this
                badge is never the reader's first news — but a card that looks
                identical to a live one is a card somebody will act on as if it were.
            --}}
            @if ($poll->trashed())
                <x-badge variant="warning">{{ __('polls.archive.badge') }}</x-badge>
            @endif
            <x-poll-pin-toggle :poll="$poll" />
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-1.5">
        @if ($needsAction)
            <x-badge variant="warning">{{ __('polls.participation.needs_vote') }}</x-badge>
        @elseif ($participation === App\Enums\PollParticipationState::Voted)
            <x-badge variant="success">{{ __('polls.participation.voted') }}</x-badge>
        @elseif ($role !== null)
            <x-badge>{{ $role->label() }}</x-badge>
        @endif

        <x-badge>{{ $poll->voting_method->label() }}</x-badge>

        @if ($poll->isPrivate())
            <x-badge>{{ $poll->visibility->label() }}</x-badge>
        @endif
    </div>

    @if ($deadline)
        <p class="text-xs text-muted">
            <span class="font-medium">{{ __('polls.card.next_deadline') }}:</span>
            {{ $presenter->formatted($poll, $deadline) }}
            <span class="text-subtle">· <x-countdown :deadline="$deadline" /></span>
        </p>
    @endif

    {{--
        Raised above the stretched link so it stays clickable in its own right,
        which is what lets one card have both a target and an explicit action.
    --}}
    <div class="relative z-10 mt-auto flex flex-wrap items-center gap-2 pt-1">
        <x-button :href="$action['url']" :variant="$needsAction ? 'primary' : 'secondary'" size="sm">
            {{ $action['label'] }}
        </x-button>

        @if ($isOwner && $poll->hasPublishedResults())
            <x-button :href="route('polls.results.show', $poll)" size="sm" variant="ghost">
                {{ __('polls.card.action_view_results') }}
            </x-button>
        @endif
    </div>
</article>
