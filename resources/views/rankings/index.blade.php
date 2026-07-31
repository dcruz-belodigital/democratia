<x-layouts.app :title="__('rankings.title')" wide>
    <x-page-header :heading="__('rankings.heading')" :subheading="__('rankings.subheading')">
        <x-slot:actions>
            <x-button :href="route('docs.show', 'points')" variant="secondary" size="sm">
                <x-icon name="book" class="size-4" />
                {{ __('rankings.how_points_work') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{--
            The reader's own standing, above the board rather than hunted for in it.
            Shown to an account that has opted out too: hiding a row from other
            people is not the same as hiding it from its owner.
        --}}
        @if ($standing !== null)
            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium tracking-wide text-muted uppercase">
                            {{ __('rankings.your_standing') }}
                        </p>
                        <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">
                            {{ __('rankings.rank_number', ['rank' => number_format($standing->rank)]) }}
                        </p>
                    </div>

                    <div class="text-right">
                        <p class="text-2xl font-semibold tracking-tight tabular-nums">{{ number_format($standing->points) }}</p>
                        <p class="text-xs text-muted">{{ trans_choice('points.total', $standing->points, ['count' => '']) }}</p>
                    </div>
                </div>

                @if ($viewerIsHidden)
                    <p class="mt-4 border-t border-line pt-4 text-xs text-muted">
                        {{ __('rankings.you_are_hidden') }}
                        <a href="{{ route('profile.edit') }}" class="font-medium text-accent underline-offset-2 hover:underline">
                            {{ __('rankings.change_that') }}
                        </a>
                    </p>
                @endif
            </x-card>
        @endif

        {{--
            The same controls as every other table on the platform, from the same file.

            The period used to be four visible tabs and the search a field with its own
            Apply button. Both worked, and both worked differently from the poll lists —
            so a reader who had learned that Enter searches and that the funnel holds the
            filters had to learn this page separately. The period is a filter with a
            default, which the panel understands, so it lives in the panel; all-time is
            not "no period" and is therefore not counted as applied.

            No sort control: a leaderboard is ordered by points by definition. No layout
            toggle: there is one layout.
        --}}
        <x-collection.filter-bar
            :route="route('rankings.index')"
            :filters="$filters"
            :mode="$mode"
            :available="[[
                'name' => 'period',
                'label' => __('rankings.period_label'),
                'cases' => App\Enums\RankingPeriod::cases(),
                'current' => $filters->period,
                'any' => false,
                'active' => $filters->period !== App\Enums\RankingPeriod::default(),
            ]]"
            :search-label="__('rankings.search')"
            :show-view-toggle="false"
            id-prefix="rankings"
        />

        <x-collection.active-filters
            :route="route('rankings.index')"
            :filters="$filters"
            :mode="$mode"
        />

        @if ($entries->isEmpty())
            <x-empty-state :message="$filters->isEmpty() ? __('rankings.empty') : __('rankings.empty_search')">
                @unless ($filters->isEmpty())
                    <x-slot:action>
                        <x-button :href="route('rankings.index')" variant="secondary">
                            {{ __('common.actions.clear_filters') }}
                        </x-button>
                    </x-slot:action>
                @endunless
            </x-empty-state>
        @else
            {{-- The same count line the poll tables carry, in the same words. --}}
            <p class="text-sm text-muted">
                {{ trans_choice('common.results.count', $entries->total(), ['count' => number_format($entries->total())]) }}
            </p>

            <div class="overflow-hidden rounded-xl border border-line bg-raised">
                <div class="hidden gap-4 border-b border-line px-4 py-2.5 text-xs font-medium tracking-wide text-muted uppercase sm:flex">
                    <span class="w-16 shrink-0">{{ __('rankings.table.rank') }}</span>
                    <span class="flex-1">{{ __('rankings.table.person') }}</span>
                    <span class="w-40 shrink-0">{{ __('rankings.table.participation') }}</span>
                    <span class="w-24 shrink-0 text-right">{{ __('rankings.table.points') }}</span>
                </div>

                <ol class="divide-y divide-line">
                    @foreach ($entries as $entry)
                        <li
                            @class([
                                'flex flex-col gap-2 px-4 py-3.5 sm:flex-row sm:items-center sm:gap-4',
                                'bg-accent-soft/40' => $entry->isViewer,
                            ])
                        >
                            <p class="flex w-16 shrink-0 items-center gap-1.5 font-semibold tabular-nums">
                                {{ number_format($entry->rank) }}
                                @if ($medal = $entry->medal())
                                    <span aria-hidden="true">{{ $medal }}</span>
                                @endif
                            </p>

                            <p class="min-w-0 flex-1 truncate">
                                {{ $entry->name }}
                                @if ($entry->isViewer)
                                    <x-badge variant="accent" class="ml-1">{{ __('rankings.table.you') }}</x-badge>
                                @endif
                                @if ($entry->sharesRank)
                                    <x-badge class="ml-1">{{ __('rankings.table.tied') }}</x-badge>
                                @endif
                            </p>

                            <p class="w-40 shrink-0 text-xs text-muted">
                                {{ trans_choice('rankings.table.ballots_cast', $entry->ballots, ['count' => number_format($entry->ballots)]) }}
                                ·
                                {{ trans_choice('rankings.table.polls_run', $entry->pollsCreated, ['count' => number_format($entry->pollsCreated)]) }}
                            </p>

                            <p class="w-24 shrink-0 font-semibold tabular-nums sm:text-right">
                                {{ number_format($entry->points) }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>

            @if ($entries->hasPages())
                <div>{{ $entries->links() }}</div>
            @endif
        @endif

        <p class="text-xs text-subtle">{{ __('rankings.privacy_note') }}</p>
    </div>
</x-layouts.app>
