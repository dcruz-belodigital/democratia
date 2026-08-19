@php
    $user = auth()->user();
@endphp

<x-layouts.app :title="__('dashboard.title')" wide>
    {{--
        No create-poll button here. There is one in the top bar, on every page, and a
        second copy of the same action a few pixels below it is noise rather than
        emphasis.
    --}}
    <x-page-header
        :heading="__('dashboard.heading', ['name' => $user->name])"
        :subheading="__('dashboard.subheading')"
    />

    <div class="space-y-5">
        {{--
            One shortcut, and only while it is true. A permanent row of filter
            links is navigation the reader has to learn; a link that appears when
            something is actually waiting is information.
        --}}
        @if ($needsActionCount > 0 && $filters->participation === null)
            <x-alert variant="warning">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>{{ trans_choice('dashboard.needs_action', $needsActionCount, ['count' => $needsActionCount]) }}</span>
                    <x-button
                        :href="route('dashboard', $filters->toQuery([
                            'participation' => App\Enums\PollParticipationState::NeedsVote->value,
                            'view' => $mode->value,
                        ]))"
                        variant="secondary"
                        size="sm"
                    >
                        {{ __('dashboard.show_needs_action') }}
                    </x-button>
                </div>
            </x-alert>
        @endif

        {{--
            The refresh URL is this page's own full URL, so every filter, the sort,
            the layout and the page number are carried by construction rather than
            reconstructed here. See App\Support\CollectionFragment.
        --}}
        <x-refresh-region :url="request()->fullUrl()" :label="__('refresh.polls')">
            <x-slot:controls>
                <x-collection.toolbar
                    :route="route('dashboard')"
                    :filters="$filters"
                    :mode="$mode"
                    :search-placeholder="__('dashboard.search_placeholder')"
                    :show-role="true"
                    :show-participation="true"
                    :show-archive="true"
                />
            </x-slot:controls>

            @include('polls.fragments.collection', [
                'route' => route('dashboard'),
                'emptyMessage' => match (true) {
                    $filters->archive->isArchived() => __('dashboard.empty_archived'),
                    $filters->isEmpty() => __('dashboard.empty'),
                    default => __('dashboard.empty_filtered'),
                },
            ])
        </x-refresh-region>
    </div>
</x-layouts.app>
