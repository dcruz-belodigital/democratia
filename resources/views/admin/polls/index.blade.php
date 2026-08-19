<x-layouts.app :title="__('admin.polls.title')" wide>
    <x-page-header :heading="__('admin.polls.heading')" :subheading="__('admin.polls.subheading')" />

    <x-admin-nav class="mb-6" />

    <div class="space-y-5">
        <x-refresh-region :url="request()->fullUrl()" :label="__('refresh.polls')">
            <x-slot:controls>
                <x-collection.toolbar
                    :route="route('admin.polls.index')"
                    :filters="$filters"
                    :mode="$mode"
                    :search-placeholder="__('admin.polls.search_placeholder')"
                    :show-archive="true"
                />
            </x-slot:controls>

            @include('polls.fragments.collection', [
                'route' => route('admin.polls.index'),
                'emptyMessage' => $filters->archive->isArchived()
                    ? __('admin.polls.empty_archived')
                    : __('admin.polls.empty'),
            ])
        </x-refresh-region>
    </div>
</x-layouts.app>
