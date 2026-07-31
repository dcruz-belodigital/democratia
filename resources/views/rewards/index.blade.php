@php
    $user = auth()->user();
@endphp

<x-layouts.app :title="__('rewards.title')" wide>
    <x-page-header :heading="__('rewards.heading')" :subheading="__('rewards.subheading')" />

    <div class="space-y-6">
        {{--
            The balance and where it came from. The rows sum to the balance beside them —
            reversals included rather than hidden — because a breakdown that does not add
            up invites the reader to distrust both numbers.
        --}}
        <div class="grid gap-4 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <p class="text-sm text-muted">{{ __('rewards.balance') }}</p>

                <p class="mt-1 text-4xl font-semibold tabular-nums tracking-tight">
                    {{ number_format($balance) }}
                </p>

                <p class="mt-1 text-xs text-subtle">
                    {{ trans_choice('points.total', $balance, ['count' => number_format($balance)]) }}
                </p>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4 text-sm">
                    <a
                        href="{{ route('rankings.index') }}"
                        class="font-medium text-accent underline underline-offset-4 hover:text-accent-hover"
                    >{{ __('rewards.see_rankings') }}</a>

                    <a
                        href="{{ route('docs.show', 'points') }}"
                        class="ms-auto text-muted underline underline-offset-4 hover:text-ink"
                    >{{ __('rewards.how_points_work') }}</a>
                </div>
            </x-card>

            <x-card class="lg:col-span-2">
                <h2 class="text-base font-semibold tracking-tight">{{ __('rewards.sources.heading') }}</h2>

                @if ($sources['sources']->isEmpty())
                    <p class="mt-3 text-sm text-muted">{{ __('rewards.sources.empty') }}</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm">
                            <caption class="sr-only">{{ __('rewards.sources.heading') }}</caption>

                            <thead>
                                <tr class="border-b border-line text-start text-xs uppercase tracking-wide text-subtle">
                                    <th scope="col" class="pb-2 text-start font-semibold">{{ __('rewards.sources.rule') }}</th>
                                    <th scope="col" class="pb-2 text-end font-semibold">{{ __('rewards.sources.times') }}</th>
                                    <th scope="col" class="pb-2 text-end font-semibold">{{ __('rewards.sources.points') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($sources['sources'] as $source)
                                    <tr class="border-b border-line last:border-0">
                                        <th scope="row" class="py-2 text-start font-normal">
                                            {{ $source['rule']->label() }}
                                        </th>
                                        <td class="py-2 text-end tabular-nums text-muted">
                                            {{ number_format($source['awards']) }}
                                        </td>
                                        <td class="py-2 text-end font-medium tabular-nums">
                                            {{ number_format($source['points']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                            <tfoot>
                                <tr class="border-t-2 border-line-strong">
                                    <th scope="row" class="pt-2 text-start font-semibold">{{ __('rewards.sources.total') }}</th>
                                    <td></td>
                                    <td class="pt-2 text-end font-semibold tabular-nums">
                                        {{ number_format($sources['total']) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>

        {{--
            The daily reward. The same panel as the dashboard, so there is one claim
            control and not two that could disagree about whether today is taken.
        --}}
        <section aria-labelledby="daily-reward-heading" class="space-y-4">
            <h2 id="daily-reward-heading" class="text-base font-semibold tracking-tight">
                {{ __('daily_rewards.heading') }}
            </h2>

            <x-daily-reward :state="$dailyReward" />

            <div class="grid gap-4 lg:grid-cols-2">
                {{-- What every day of the cycle pays, stated up front. --}}
                <x-card>
                    <h3 class="text-sm font-semibold">{{ __('rewards.schedule.heading') }}</h3>

                    <table class="mt-3 w-full text-sm">
                        <caption class="sr-only">{{ __('rewards.schedule.heading') }}</caption>

                        <thead>
                            <tr class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                                <th scope="col" class="pb-2 text-start font-semibold">{{ __('rewards.schedule.days') }}</th>
                                <th scope="col" class="pb-2 text-end font-semibold">{{ __('rewards.schedule.points') }}</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($schedule as $band)
                                @php
                                    $isCurrent = $dailyReward['cycle_day'] >= $band['from']
                                        && $dailyReward['cycle_day'] <= $band['to'];
                                @endphp

                                <tr @class(['border-b border-line last:border-0', 'bg-accent-soft' => $isCurrent])>
                                    <th scope="row" class="py-1.5 text-start font-normal">
                                        {{ $band['from'] === $band['to']
                                            ? __('rewards.schedule.day', ['day' => $band['from']])
                                            : __('rewards.schedule.range', ['from' => $band['from'], 'to' => $band['to']]) }}

                                        {{-- In words, so "where I am" is not colour alone. --}}
                                        @if ($isCurrent)
                                            <span class="ms-1 text-xs font-medium text-accent-soft-ink">
                                                {{ __('rewards.schedule.you_are_here') }}
                                            </span>
                                        @endif
                                    </th>

                                    <td class="py-1.5 text-end font-medium tabular-nums">{{ $band['points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <p class="mt-3 text-xs text-subtle">{{ __('daily_rewards.cycle_note') }}</p>
                </x-card>

                {{-- The streak history, as runs of consecutive days. --}}
                <x-card>
                    <h3 class="text-sm font-semibold">{{ __('rewards.history.heading') }}</h3>

                    <dl class="mt-3 grid grid-cols-3 gap-3 border-b border-line pb-3 text-center">
                        <div>
                            <dt class="text-xs text-subtle">{{ __('rewards.history.longest') }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ number_format($history['longest_streak']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-subtle">{{ __('rewards.history.claims') }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ number_format($history['total_claims']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-subtle">{{ __('rewards.history.earned') }}</dt>
                            <dd class="mt-0.5 text-lg font-semibold tabular-nums">{{ number_format($history['total_points']) }}</dd>
                        </div>
                    </dl>

                    @if ($history['runs']->isEmpty())
                        <p class="mt-3 text-sm text-muted">{{ __('rewards.history.empty') }}</p>
                    @else
                        <ol class="mt-3 space-y-2">
                            @foreach ($history['runs'] as $run)
                                <li class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-sm">
                                    <span class="font-medium tabular-nums">
                                        {{ trans_choice('rewards.history.days', $run['days'], ['count' => $run['days']]) }}
                                    </span>

                                    <span class="text-muted">
                                        @if ($run['days'] === 1)
                                            {{ $run['from']->isoFormat('LL') }}
                                        @else
                                            {{ __('rewards.history.between', [
                                                'from' => $run['from']->isoFormat('LL'),
                                                'to' => $run['to']->isoFormat('LL'),
                                            ]) }}
                                        @endif
                                    </span>

                                    @if ($run['current'])
                                        <x-badge variant="success">{{ __('rewards.history.current') }}</x-badge>
                                    @endif

                                    <span class="ms-auto tabular-nums text-subtle">
                                        {{ trans_choice('points.total', $run['points'], ['count' => number_format($run['points'])]) }}
                                    </span>
                                </li>
                            @endforeach
                        </ol>

                        @if ($history['older_runs'] > 0)
                            <p class="mt-3 text-xs text-subtle">
                                {{ trans_choice('rewards.history.older', $history['older_runs'], ['count' => $history['older_runs']]) }}
                            </p>
                        @endif
                    @endif

                    {{-- The day boundary, stated rather than left to be discovered. --}}
                    <p class="mt-3 border-t border-line pt-3 text-xs text-subtle">
                        {{ __('rewards.history.timezone', ['timezone' => $timezone]) }}
                    </p>
                </x-card>
            </div>
        </section>

        {{--
            The achievements. `id` matches the fragment `/achievements` redirects to, so an
            older link lands on this section rather than at the top of the page.
        --}}
        <section id="achievements" aria-labelledby="achievements-heading" class="space-y-4 scroll-mt-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="achievements-heading" class="text-base font-semibold tracking-tight">
                        {{ __('achievements.heading') }}
                    </h2>
                    <p class="mt-0.5 text-sm text-muted">{{ __('achievements.subheading') }}</p>
                </div>

                <x-button :href="route('docs.show', 'achievements')" variant="secondary" size="sm">
                    {{ __('achievements.how_they_work') }}
                </x-button>
            </div>

            <x-card>
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                    <p class="text-sm">
                        <span class="text-2xl font-semibold tabular-nums">{{ $summary['unlocked'] }}</span>
                        <span class="text-muted">/ {{ $summary['total'] }} {{ __('achievements.summary.unlocked') }}</span>
                    </p>

                    <p class="text-sm text-muted">
                        {{ trans_choice('points.total', $summary['points'], ['count' => number_format($summary['points'])]) }}
                    </p>

                    <div class="ms-auto w-full max-w-xs">
                        <div
                            class="h-2 w-full overflow-hidden rounded-full bg-sunken"
                            role="progressbar"
                            aria-valuenow="{{ $summary['unlocked'] }}"
                            aria-valuemin="0"
                            aria-valuemax="{{ $summary['total'] }}"
                            aria-label="{{ __('achievements.heading') }}"
                        >
                            <div class="h-full rounded-full bg-accent" style="width: {{ $summary['percentage'] }}%"></div>
                        </div>

                        <p class="mt-1 text-end text-xs text-subtle tabular-nums">{{ $summary['percentage'] }}%</p>
                    </div>
                </div>
            </x-card>

            <x-achievement-tree :roots="$roots" :progress="$progress" :registry="$registry" />

            {{--
                The same achievements as a plain list, grouped by category.

                Not a fallback — it is the readable form. The tree shows how the paths fit
                together; this shows what each one asks for, which is what somebody
                actually needs when deciding what to go and do.
            --}}
            <details class="rounded-2xl border border-line bg-raised">
                <summary class="cursor-pointer px-5 py-4 text-sm font-semibold">
                    {{ __('achievements.list.heading') }}
                </summary>

                <div class="space-y-3 border-t border-line p-5">
                    @foreach ($progress->groupBy(fn ($entry) => $entry->achievement->category->value) as $category => $entries)
                        <h3 class="pt-2 text-xs font-semibold uppercase tracking-wide text-subtle first:pt-0">
                            {{ __('achievements.categories.'.$category.'.label') }}
                        </h3>

                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach ($entries as $entry)
                                <x-achievement-node :entry="$entry" />
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </details>
        </section>
    </div>
</x-layouts.app>
