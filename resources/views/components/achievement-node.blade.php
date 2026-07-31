@props(['entry'])

@php
    $state = $entry->state();
@endphp

{{--
    One achievement.

    State is conveyed three ways at once, never by colour alone: a border treatment, an
    icon, and a visible text label. §9.2 asks for exactly that, and it is also what
    makes the page readable in both themes without a second set of styles.
--}}
<div
    @class([
        'flex gap-3 rounded-xl border bg-raised p-4 transition-colors',
        'border-success' => $state === 'unlocked',
        'border-accent' => $state === 'in_progress',
        'border-line' => $state === 'available',
        'border-dashed border-line-strong opacity-75' => $state === 'locked',
    ])
    data-achievement="{{ $entry->achievement->key }}"
    data-state="{{ $state }}"
>
    <div
        @class([
            'inline-flex size-10 shrink-0 items-center justify-center rounded-lg',
            'bg-success-soft text-success-soft-ink' => $state === 'unlocked',
            'bg-accent-soft text-accent-soft-ink' => $state === 'in_progress',
            'bg-sunken text-muted' => in_array($state, ['available', 'locked'], true),
        ])
    >
        <x-icon :name="$entry->icon()" class="size-5" />
    </div>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h4 class="font-medium">{{ $entry->name() }}</h4>

            {{-- The state in words, so it survives a screen reader and greyscale. --}}
            <span
                @class([
                    'text-xs font-medium',
                    'text-success' => $state === 'unlocked',
                    'text-accent' => $state === 'in_progress',
                    'text-subtle' => in_array($state, ['available', 'locked'], true),
                ])
            >{{ $entry->stateLabel() }}</span>
        </div>

        <p class="mt-1 text-sm text-muted">{{ $entry->description() }}</p>

        @if ($entry->showsProgressBar())
            <div class="mt-2.5">
                <div
                    class="h-1.5 w-full overflow-hidden rounded-full bg-sunken"
                    role="progressbar"
                    aria-valuenow="{{ $entry->progress }}"
                    aria-valuemin="0"
                    aria-valuemax="{{ $entry->achievement->target }}"
                    aria-label="{{ $entry->name() }}"
                >
                    <div class="h-full rounded-full bg-accent" style="width: {{ $entry->percentage() }}%"></div>
                </div>

                <p class="mt-1 text-xs text-subtle tabular-nums">
                    {{ __('achievements.progress', [
                        'current' => number_format($entry->progress),
                        'target' => number_format($entry->achievement->target),
                    ]) }}
                </p>
            </div>
        @endif

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-subtle">
            {{-- A concealed achievement does not disclose what it is worth. --}}
            @unless ($entry->isConcealed())
                <span class="font-medium text-accent">
                    {{ trans_choice('points.total', $entry->achievement->points, ['count' => $entry->achievement->points]) }}
                </span>
            @endunless

            @if ($entry->isUnlocked())
                <time datetime="{{ $entry->unlockedAt->toIso8601String() }}">
                    {{ __('achievements.unlocked_on', ['date' => $entry->unlockedAt->isoFormat('LL')]) }}
                </time>
            @endif

            @if ($entry->isLocked() && ! $entry->isConcealed())
                <span>{{ __('achievements.requires_previous') }}</span>
            @endif
        </div>
    </div>
</div>
