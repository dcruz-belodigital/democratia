@props([
    'roots',
    'progress',
    'registry',
])

{{--
    The achievement graph, drawn as framed tiles wired to their prerequisites.

    **Structure first.** This is a nested `<ul>`: each achievement's dependents are its
    child list, so the hierarchy is real markup that reads correctly with no styling at
    all. The connector lines are borders drawn on that structure — decoration over
    meaning, never instead of it. Nothing here is a canvas, an image map or a set of
    absolutely-positioned divs whose relationship exists only visually.

    **The tree scrolls, the page does not.** A graph five levels deep is wider than a
    phone, so the panel scrolls horizontally inside itself.

    Selecting a tile describes it in the panel below rather than opening a dialog: the
    reader is comparing tiles, and a modal would hide the very thing being compared.
--}}
<div
    x-data="{ selected: null, select(key) { this.selected = this.selected === key ? null : key } }"
    class="rounded-2xl border border-line"
>
    <div class="achievement-tree overflow-x-auto rounded-t-2xl p-5 sm:p-6">
        <ul>
            @foreach ($roots as $root)
                <li>
                    @include('partials.achievement-branch', ['achievement' => $root])
                </li>
            @endforeach
        </ul>
    </div>

    {{--
        The description of whatever is selected. `aria-live="polite"` because the reader
        pressed the tile and is waiting to hear about it — but polite, so it never
        interrupts something already being read.
    --}}
    <div class="border-t border-line p-4 sm:p-5" aria-live="polite">
        <template x-if="! selected">
            <p class="text-sm text-muted">{{ __('achievements.tree.hint') }}</p>
        </template>

        @foreach ($progress as $key => $entry)
            <div x-show="selected === @js($key)" x-cloak>
                <x-achievement-node :entry="$entry" />
            </div>
        @endforeach
    </div>
</div>
