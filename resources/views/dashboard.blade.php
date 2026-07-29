@php
    $user = auth()->user();
@endphp

<x-layouts.app :title="__('dashboard.title')" wide>
    <x-page-header
        :heading="__('dashboard.heading', ['name' => $user->name])"
        :subheading="__('dashboard.subheading')"
    >
        <x-slot:actions>
            <x-button :href="route('polls.create')">{{ __('dashboard.quick_actions.create_poll') }}</x-button>
            <x-button :href="route('polls.index')" variant="secondary">{{ __('app.nav.polls') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-10">
        @foreach (['awaiting_vote', 'awaiting_options', 'drafts', 'active', 'completed'] as $group)
            <section>
                <h2 class="mb-4 text-lg font-semibold tracking-tight">
                    {{ __('dashboard.groups.'.$group.'.heading') }}
                </h2>

                @if ($groups[$group]->isEmpty())
                    <x-empty-state :message="__('dashboard.groups.'.$group.'.empty')" />
                @else
                    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($groups[$group] as $poll)
                            <x-poll-card :poll="$poll" />
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</x-layouts.app>
