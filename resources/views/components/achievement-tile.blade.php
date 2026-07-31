@props(['entry'])

@php
    $state = $entry->state();
    $achievement = $entry->achievement;

    /*
     * The frame shape says what *kind* of achievement this is, not how far along it is —
     * so the shape stays put as somebody progresses and only the fill changes. Three
     * tiers, because a fourth would be a distinction nobody could name.
     */
    $tier = match (true) {
        $achievement->isHidden => 'special',
        $achievement->isCumulative() => 'milestone',
        default => 'plain',
    };

    /*
     * The accessible name carries everything the frame and the fill convey visually: what
     * it is, what state it is in, and how far along. Without this the tile would be an
     * icon with a colour, which is exactly what §9.4 rules out.
     */
    $label = $entry->name().' — '.$entry->stateLabel();

    if ($entry->showsProgressBar()) {
        $label .= ' — '.__('achievements.progress', [
            'current' => number_format($entry->progress),
            'target' => number_format($achievement->target),
        ]);
    }

    if ($entry->isUnlocked()) {
        $label .= ' — '.__('achievements.unlocked_on', ['date' => $entry->unlockedAt->isoFormat('LL')]);
    }
@endphp

{{--
    One achievement as a framed tile.

    A `<button>` rather than a `<div>`: it opens the detail panel beside the tree, so it
    is a real control that the keyboard reaches in document order and that announces its
    own name. `aria-pressed` marks the one currently being described.
--}}
<button
    type="button"
    x-on:click="select(@js($achievement->key))"
    x-bind:aria-pressed="selected === @js($achievement->key) ? 'true' : 'false'"
    data-achievement="{{ $achievement->key }}"
    data-state="{{ $state }}"
    data-tier="{{ $tier }}"
    title="{{ $label }}"
    class="achievement-tile relative focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
>
    <x-icon :name="$entry->icon()" class="size-6" />

    @if ($entry->showsProgressBar() && $entry->progress > 0)
        <span class="achievement-tile-progress" aria-hidden="true">
            <span style="width: {{ $entry->percentage() }}%"></span>
        </span>
    @endif

    <span class="sr-only">{{ $label }}</span>
</button>
