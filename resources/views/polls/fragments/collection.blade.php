{{--
    A collection of polls: how many matched, which filters are applied, and the rows or
    cards themselves.

    Rendered both as part of a full page and on its own when the refresh control asks for
    it. The refresh URL is the page's own full URL — filters, sorting, layout and page
    number included — so preserving them is not something this has to remember to do. It
    is the same request.

    **The controls are deliberately not in here.** Search, sort, filters and layout live
    in the enclosing region's header, outside the markup a refresh replaces, so a refresh
    cannot discard a term somebody is typing or a filter they have chosen but not applied.
    What *is* in here is everything that can go stale: the count, the applied-filter chips
    and the collection itself.
--}}
<p class="mb-3 text-sm text-muted" aria-live="polite">
    {{ trans_choice('common.results.count', $polls->total(), ['count' => number_format($polls->total())]) }}
</p>

<x-collection.active-filters :route="$route" :filters="$filters" :mode="$mode" />

<x-collection.polls :polls="$polls" :mode="$mode" :empty-message="$emptyMessage">
    @isset($emptyAction)
        <x-slot:empty-action>{{ $emptyAction }}</x-slot:empty-action>
    @endisset
</x-collection.polls>
