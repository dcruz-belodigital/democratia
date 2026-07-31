@props([
    'route',
    'filters',
    'mode',
    'available' => [],
    'searchPlaceholder' => null,
    'searchLabel' => null,
    'sorts' => null,
    'showViewToggle' => true,
    'idPrefix' => 'collection',
])

@php
    $searchLabel ??= __('common.filters.search');
    $carried = $filters->toQuery();
    $names = array_column($available, 'name');

    /*
     * Each filter says whether it is currently narrowing the collection. Most do that
     * by holding a value at all, so that is the default — but a filter with a real
     * default, like the leaderboard's period, is only "applied" when it differs from
     * it, exactly as a sort is.
     */
    $available = array_map(fn (array $filter): array => $filter + [
        'any' => true,
        'active' => ($filter['current'] ?? null) !== null,
    ], $available);

    $activeCount = collect($available)->filter(fn (array $filter): bool => $filter['active'])->count();

    $link = fn (array $replacements): string => $route.'?'.http_build_query($filters->toQuery($replacements));
@endphp

{{--
    Everything that shapes a collection, on one line: search, sort, filters, layout.

    **One bar for every table.** It knows nothing about polls or people — only that
    `$filters` can describe itself through `toQuery()`, and that `$available` lists the
    selects to offer. That is what stops the leaderboard's search from behaving unlike
    the poll lists', which is what happened when each page wrote its own.

    **All of it is GET.** The resulting URL is the entire state, so it can be bookmarked,
    shared and reloaded, and the back button behaves the way a reader expects. Sort and
    layout are plain links because each replaces one value; search and the filter panel
    are small forms because they gather input first. Every one carries the others
    forward, so changing one setting never silently clears another.

    **Sort and filters are icon triggers.** An icon alone is not a name, so both carry an
    accessible label naming the control *and its current value* — "Sort by: Newest" reads
    usefully where a bare "Sort" does not. Both use the shared `menu` behaviour: Escape
    closes and returns focus to the trigger, and focus leaving the panel closes it, so Tab
    walks out rather than being trapped.

    **An applied filter is never signalled by colour alone.** The trigger shows how many
    are applied, its accessible name says so in words, and the chips below name each one.
--}}
<div class="flex flex-1 flex-wrap items-center gap-2">
    {{-- Search: narrow on purpose. It matches one short term, not a sentence. --}}
    <form method="GET" action="{{ $route }}" class="flex items-center">
        <label for="{{ $idPrefix }}-term" class="sr-only">{{ $searchLabel }}</label>

        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute inset-y-0 start-2.5 my-auto size-4 text-subtle" />

            <input
                id="{{ $idPrefix }}-term"
                name="term"
                type="search"
                value="{{ $filters->term }}"
                placeholder="{{ $searchPlaceholder ?? $searchLabel }}"
                maxlength="160"
                class="min-h-10 w-40 rounded-lg border border-line bg-raised ps-8 pe-2.5 text-sm placeholder:text-subtle focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus sm:w-56"
            >
        </div>

        {{-- Everything except the term travels with a search. --}}
        @foreach (Arr::except($carried, ['term']) as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <input type="hidden" name="view" value="{{ $mode->value }}">

        {{--
            Enter submits, so no button is needed in the layout. This one exists for
            anybody who cannot press Enter — it becomes visible on focus rather than
            being unreachable, and clears the same 40px target as its neighbours.
        --}}
        <button
            type="submit"
            class="sr-only focus-visible:not-sr-only focus-visible:ms-2 focus-visible:inline-flex focus-visible:min-h-10 focus-visible:items-center focus-visible:rounded-lg focus-visible:border focus-visible:border-line focus-visible:px-3 focus-visible:text-sm focus-visible:font-medium"
        >
            {{ __('common.actions.search') }}
        </button>
    </form>

    {{-- Sort: a menu of links, one per option, the current one ticked. Omitted where
         the order is inherent to the table rather than a choice. --}}
    @if (! empty($sorts))
        <div
            x-data="menu"
            x-on:keydown.escape.prevent.stop="close()"
            x-on:focusin.window="open && ! $refs.panel?.contains($event.target) && ! $refs.trigger.contains($event.target) && close()"
            class="relative"
        >
            <button
                type="button"
                x-ref="trigger"
                x-on:click="toggle()"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                aria-haspopup="true"
                aria-controls="{{ $idPrefix }}-sort-panel"
                title="{{ __('common.sort.current', ['sort' => $filters->sort->label()]) }}"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-line bg-raised px-2.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <x-icon name="sort" class="size-4" />
                <span class="sr-only">{{ __('common.sort.current', ['sort' => $filters->sort->label()]) }}</span>
            </button>

            <div
                id="{{ $idPrefix }}-sort-panel"
                x-ref="panel"
                x-show="open"
                x-cloak
                x-on:click.outside="close()"
                role="menu"
                aria-orientation="vertical"
                class="absolute end-0 z-30 mt-2 w-56 overflow-hidden rounded-xl border border-line bg-overlay p-1 shadow-overlay"
            >
                <p class="px-3 py-2 text-xs font-semibold tracking-wide text-subtle uppercase">
                    {{ __('common.sort.label') }}
                </p>

                @foreach ($sorts as $sort)
                    @php $isCurrent = $filters->sort === $sort; @endphp

                    <a
                        href="{{ $link(['sort' => $sort->value, 'view' => $mode->value]) }}"
                        role="menuitem"
                        @if ($isCurrent) aria-current="true" @endif
                        @class([
                            'flex min-h-10 items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none',
                            'font-semibold' => $isCurrent,
                        ])
                    >
                        {{-- The tick, not the weight, is what says "this one". --}}
                        <x-icon name="check" @class(['size-4 shrink-0', 'invisible' => ! $isCurrent]) />
                        {{ $sort->label() }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Filters: a panel of selects, applied together rather than one at a time. --}}
    @if ($available !== [])
        <div
            x-data="menu"
            x-on:keydown.escape.prevent.stop="close()"
            x-on:focusin.window="open && ! $refs.panel?.contains($event.target) && ! $refs.trigger.contains($event.target) && close()"
            class="relative"
        >
            <button
                type="button"
                x-ref="trigger"
                x-on:click="toggle()"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                aria-haspopup="true"
                aria-controls="{{ $idPrefix }}-filter-panel"
                title="{{ __('common.filters.heading') }}"
                @class([
                    'inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-2.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
                    'border-accent bg-accent-soft text-accent-soft-ink' => $activeCount > 0,
                    'border-line bg-raised text-muted hover:bg-sunken hover:text-ink' => $activeCount === 0,
                ])
            >
                <x-icon name="filter" class="size-4" />

                {{-- A number as well as a colour, so the state is never colour alone. --}}
                @if ($activeCount > 0)
                    <span aria-hidden="true" class="text-xs font-semibold">{{ $activeCount }}</span>
                @endif

                <span class="sr-only">
                    {{ $activeCount > 0
                        ? trans_choice('common.filters.applied', $activeCount, ['count' => $activeCount])
                        : __('common.filters.heading') }}
                </span>
            </button>

            <div
                id="{{ $idPrefix }}-filter-panel"
                x-ref="panel"
                x-show="open"
                x-cloak
                x-on:click.outside="close()"
                class="absolute end-0 z-30 mt-2 w-72 rounded-xl border border-line bg-overlay p-4 shadow-overlay"
            >
                <form method="GET" action="{{ $route }}" class="space-y-3">
                    <fieldset class="space-y-3">
                        <legend class="mb-1 text-xs font-semibold tracking-wide text-subtle uppercase">
                            {{ __('common.filters.heading') }}
                        </legend>

                        @foreach ($available as $filter)
                            <div>
                                <label for="{{ $idPrefix }}-filter-{{ $filter['name'] }}" class="mb-1.5 block text-sm font-medium">
                                    {{ $filter['label'] }}
                                </label>

                                <x-form.select
                                    :id="$idPrefix.'-filter-'.$filter['name']"
                                    :name="$filter['name']"
                                >
                                    {{-- A filter with a default has no "Any": every value is a real
                                         choice, and one of them is already in effect. --}}
                                    @if ($filter['any'])
                                        <option value="">{{ __('common.filters.any') }}</option>
                                    @endif

                                    @foreach ($filter['cases'] as $case)
                                        <option value="{{ $case->value }}" @selected($filter['current'] === $case)>
                                            {{ $case->label() }}
                                        </option>
                                    @endforeach
                                </x-form.select>
                            </div>
                        @endforeach
                    </fieldset>

                    {{--
                        Everything the panel does not edit survives applying it: the term,
                        the sort where there is one, the layout. Taken from `toQuery()` less
                        the filters on show, so a new filter cannot be forgotten here.
                    --}}
                    @foreach (Arr::except($carried, $names) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <input type="hidden" name="view" value="{{ $mode->value }}">

                    <div class="flex flex-wrap gap-2 pt-1">
                        <x-button type="submit" size="sm">{{ __('common.actions.apply') }}</x-button>

                        @if ($activeCount > 0)
                            <x-button
                                :href="$route.'?'.http_build_query(
                                    Arr::except($carried, $names) + ['view' => $mode->value]
                                )"
                                variant="ghost"
                                size="sm"
                            >
                                {{ __('common.actions.clear_filters') }}
                            </x-button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Layout, pushed to the end so it sits beside the refresh control. Only where
         there is more than one layout to choose between. --}}
    @if ($showViewToggle)
        <x-collection.view-toggle :route="$route" :filters="$filters" :mode="$mode" class="ms-auto" />
    @endif
</div>
