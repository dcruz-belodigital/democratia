<x-layouts.app :title="__('polls.public.title')" wide>
    <x-page-header :heading="__('polls.public.heading')" :subheading="__('polls.public.subheading')">
        <x-slot:actions>
            {{--
                A signed-in reader already has "New poll" in the top bar, so only the
                invitation to somebody who cannot yet create one stays here.
            --}}
            @guest
                <x-button :href="route('register')">{{ __('app.landing.cta_primary') }}</x-button>
            @endguest
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        <x-refresh-region :url="request()->fullUrl()" :label="__('refresh.polls')">
            <x-slot:controls>
                <x-collection.toolbar
                    :route="route('polls.public.index')"
                    :filters="$filters"
                    :mode="$mode"
                    :search-placeholder="__('polls.public.search_placeholder')"
                    :show-visibility="false"
                />
            </x-slot:controls>

            @include('polls.fragments.collection', [
                'route' => route('polls.public.index'),
                'emptyMessage' => $filters->isEmpty() ? __('polls.public.empty') : __('polls.public.empty_filtered'),
            ])
        </x-refresh-region>

        {{--
            Says plainly that this list is not everything. A directory that quietly
            omits link-only polls reads as a complete index of the platform, which
            it is not and must not appear to be.
        --}}
        <p class="text-xs text-subtle">{{ __('polls.public.directory_note') }}</p>
    </div>
</x-layouts.app>
