@php
    use App\Enums\PollStatus;
@endphp

<x-layouts.app :title="__('admin.title')" wide>
    <x-page-header :heading="__('admin.heading')" :subheading="__('admin.subheading')" />

    <x-admin-nav current="overview" />

    <div class="space-y-6">
        <x-card :title="__('admin.overview.users_title')">
            <dl class="grid gap-3 sm:grid-cols-3">
                <x-stat :label="__('admin.stats.users')" :value="$summary['users']['total']" />
                <x-stat :label="__('admin.stats.admins')" :value="$summary['users']['admins']" />
                <x-stat :label="__('admin.stats.unverified')" :value="$summary['users']['unverified']" />
            </dl>

            <div class="mt-4">
                <x-button :href="route('admin.users.index')" variant="secondary" size="sm">
                    {{ __('admin.nav.users') }}
                </x-button>
            </div>
        </x-card>

        <x-card :title="__('admin.overview.polls_title')">
            <dl class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach (PollStatus::cases() as $status)
                    <x-stat
                        :label="$status->label()"
                        :value="$summary['polls']['by_status'][$status->value]"
                    />
                @endforeach
            </dl>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-button
                    :href="route('admin.polls.index')"
                    variant="secondary"
                    size="sm"
                >
                    {{ __('admin.nav.all_polls') }}
                </x-button>

                <p class="text-xs text-muted">
                    {{ trans_choice('dashboard.filters.results_count', $summary['polls']['total'], [
                        'count' => $summary['polls']['total'],
                    ]) }}

                    {{--
                        Archived polls are inside that total and inside the stages
                        above, because this page states what the platform holds. Saying
                        how many are archived is what stops the number reading as the
                        count of polls anybody can actually open.
                    --}}
                    @if ($summary['polls']['archived'] > 0)
                        <span class="ms-1">{{ __('admin.overview.polls_archived', ['count' => $summary['polls']['archived']]) }}</span>
                    @endif
                </p>
            </div>
        </x-card>

        <x-card :title="__('admin.overview.participation_title')">
            <dl class="grid gap-3 sm:grid-cols-3">
                <x-stat :label="__('admin.stats.participants')" :value="$summary['participation']['participants']" />
                <x-stat :label="__('admin.stats.legacy_guests')" :value="$summary['participation']['legacy_guests']" />
                <x-stat :label="__('admin.stats.ballots')" :value="$summary['participation']['ballots']" />
            </dl>

            <p class="mt-4 text-xs text-subtle">{{ __('admin.overview.secrecy_note') }}</p>
        </x-card>
    </div>
</x-layouts.app>
