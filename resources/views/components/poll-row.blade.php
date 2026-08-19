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
    The list layout. Built from a definition list inside a flex row rather than a
    table: the same markup then reflows into a stacked block on a narrow screen,
    so a phone never has to scroll a table sideways to reach the action column.

    Each cell keeps its label in the markup (visible on mobile, hidden from the
    row on wide screens where the column header carries it instead).
--}}
{{--
    No row-level highlight. A poll waiting on this reader says so in its "You" badge and
    in the weight of its action button, which is emphasis inside a cell rather than a
    stripe down the whole record.

    The stripe also cost the table its row dividers, which is why removing it puts them
    back. It was drawn as a coloured `border-l-2`, and setting a border *colour* on the
    row set it on all four edges — including the 1px bottom edge that `divide-y
    divide-line` on the parent uses to separate rows. Every row therefore overrode the
    divider colour: transparent for most rows, so no line at all, and amber for a row
    needing a vote, so one stray coloured rule across the table.
--}}
<div class="relative flex flex-col gap-3 px-4 py-4 transition-colors hover:bg-sunken sm:flex-row sm:items-center sm:gap-4">
    {{-- The pin leads the row, so pinned polls are identifiable at a glance. --}}
    <x-poll-pin-toggle :poll="$poll" class="order-first" />

    <div class="min-w-0 sm:flex-1">
        <h3 class="truncate font-medium">
            <a href="{{ $action['url'] }}" class="after:absolute after:inset-0 after:content-['']">
                {{ $poll->title }}
            </a>
        </h3>
        <p class="mt-0.5 truncate text-xs text-subtle">
            {{ $isOwner ? __('polls.card.owned_by_you') : __('polls.card.run_by', ['name' => $poll->owner->name]) }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-1.5 sm:w-40 sm:shrink-0">
        <x-poll-status-badge :status="$poll->status" />

            {{--
                An archived poll appears only in the archived collection, so this
                badge is never the reader's first news — but a card that looks
                identical to a live one is a card somebody will act on as if it were.
            --}}
            @if ($poll->trashed())
                <x-badge variant="warning">{{ __('polls.archive.badge') }}</x-badge>
            @endif
    </div>

    <div class="sm:w-36 sm:shrink-0">
        @if ($needsAction)
            <x-badge variant="warning">{{ __('polls.participation.needs_vote') }}</x-badge>
        @elseif ($participation !== null)
            <x-badge :variant="$participation->badgeVariant()">{{ $participation->label() }}</x-badge>
        @elseif ($role !== null)
            <x-badge>{{ $role->label() }}</x-badge>
        @endif
    </div>

    <p class="text-xs text-muted sm:w-32 sm:shrink-0">
        <span class="sm:sr-only">{{ __('common.filters.method') }}: </span>{{ $poll->voting_method->label() }}
    </p>

    <p class="text-xs text-muted sm:w-44 sm:shrink-0">
        @if ($deadline)
            <span class="sm:sr-only">{{ __('polls.card.next_deadline') }}: </span>
            {{ $presenter->formatted($poll, $deadline) }}
        @else
            <span class="text-subtle">{{ __('polls.card.no_deadline') }}</span>
        @endif
    </p>

    {{--
        `whitespace-nowrap`, and a column sized to the longest label there is. A label
        that wraps does not merely look cramped: it makes its own row taller than every
        other row, so one long word knocks the whole table out of alignment. The width
        is kept in step with the column heading in `collection/polls.blade.php`.
    --}}
    <div class="relative z-10 sm:w-44 sm:shrink-0">
        <x-button
            :href="$action['url']"
            :variant="$needsAction ? 'primary' : 'secondary'"
            size="sm"
            class="w-full whitespace-nowrap sm:w-auto"
        >
            {{ $action['label'] }}
        </x-button>
    </div>
</div>
