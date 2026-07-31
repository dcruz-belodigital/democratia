@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $isRanking = $poll->voting_method->isRanking();
    $ballotCount = $results->ballotCount();
    $winners = $results->winners();

    // Entries are ordered best first, so the first score is the maximum. Used to
    // scale the share bars; zero means nothing was scored and no bar is drawn.
    $topScore = (int) ($results->scoreboard->entries[0]->score ?? 0);
@endphp

<x-layouts.app :title="__('results.title').' — '.$poll->title" wide>
    <x-page-header
        :heading="__('results.heading')"
        :subheading="$poll->results_published_at
            ? __('results.subheading', ['date' => $presenter->formatted($poll, Carbon\CarbonImmutable::instance($poll->results_published_at))])
            : null"
    >
        <x-slot:actions>
            @if ($canExport)
                <x-button :href="route('polls.results.export', $poll)" variant="secondary" size="sm">
                    {{ __('results.export.label') }}
                </x-button>
            @endif
            <x-button :href="route('poll.show', $poll)" variant="ghost" size="sm">{{ __('app.actions.back') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        <x-card>
            <h2 class="text-sm font-medium tracking-wide text-muted uppercase">{{ $poll->title }}</h2>

            @if (! $results->scoreboard->hasWinner())
                <p class="mt-3 text-sm text-muted">{{ __('results.winner.none') }}</p>
            @else
                <p class="mt-3 text-xs font-medium tracking-wide text-muted uppercase">
                    {{ $results->scoreboard->isTiedAtTheTop() ? __('results.winner.tied') : __('results.winner.single') }}
                </p>

                <ul class="mt-2 space-y-1">
                    @foreach ($winners as $winner)
                        <li class="text-xl font-semibold tracking-tight">{{ $winner->subject }}</li>
                    @endforeach
                </ul>

                @if ($results->scoreboard->isTiedAtTheTop())
                    <p class="mt-3 text-sm text-warning-soft-ink">{{ __('results.winner.tie_note') }}</p>
                @endif
            @endif
        </x-card>

        <x-card>
            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @if ($results->invitedCount !== null)
                    <x-stat :label="__('results.summary.invited')" :value="$results->invitedCount" />
                @endif
                <x-stat :label="__('results.summary.participants')" :value="$results->participantCount" />
                <x-stat :label="__('results.summary.ballots')" :value="$ballotCount" />
                <x-stat :label="__('results.summary.options')" :value="$results->options->count()" />
            </dl>

            <p class="mt-4 text-xs text-subtle">
                {{ $poll->anonymous_results ? __('results.summary.anonymous') : __('results.summary.identified') }}
            </p>
            <p class="mt-1 text-xs text-subtle">
                <span class="font-medium">{{ __('results.summary.method') }}:</span> {{ $poll->voting_method->label() }}
            </p>
        </x-card>

        <x-card :title="__('results.title')">
            <div class="overflow-x-auto">
                <table class="w-full min-w-md text-sm">
                    <caption class="sr-only">{{ __('results.title') }} — {{ $poll->title }}</caption>
                    <thead>
                        <tr class="border-b border-line text-left text-xs tracking-wide text-muted uppercase">
                            <th scope="col" class="py-2 pr-3">{{ __('results.table.rank') }}</th>
                            <th scope="col" class="py-2 pr-3">{{ __('results.table.option') }}</th>
                            <th scope="col" class="py-2 pr-3 text-right">
                                {{ $isRanking ? __('results.table.points') : __('results.table.approvals') }}
                            </th>
                            <th scope="col" class="py-2 pr-3 text-right">
                                {{ $isRanking ? __('results.distribution.first_places') : __('results.table.percentage') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($results->scoreboard->entries as $entry)
                            @php $option = $results->optionFor($entry); @endphp
                            <tr>
                                <td class="py-2.5 pr-3 tabular-nums">
                                    {{ $entry->position }}
                                    @if ($entry->tied)
                                        <x-badge variant="warning" class="ml-1">{{ __('results.table.tied') }}</x-badge>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3">
                                    <span class="font-medium">{{ $option?->subject }}</span>
                                    @if ($option !== null)
                                        <x-option-attribution :poll="$poll" :option="$option" class="block text-xs text-subtle" />
                                    @endif

                                    {{--
                                        The score as a proportion of the winner's, so the
                                        shape of the result is readable without doing
                                        arithmetic across rows.

                                        `aria-hidden` because the number beside it states
                                        the same fact exactly — a screen reader should hear
                                        it once, not twice. A solid fill on a sunken track,
                                        both from semantic tokens, so the contrast between
                                        them holds in either theme. The winner is green;
                                        everything else is the accent, so the result reads
                                        without relying on colour alone.
                                    --}}
                                    @if ($topScore > 0)
                                        <span
                                            aria-hidden="true"
                                            class="mt-1.5 block h-1.5 w-full max-w-56 overflow-hidden rounded-full bg-sunken"
                                        >
                                            <span
                                                @class([
                                                    'block h-full rounded-full',
                                                    'bg-success' => in_array($entry->optionId, $results->scoreboard->winnerOptionIds, true),
                                                    'bg-accent' => ! in_array($entry->optionId, $results->scoreboard->winnerOptionIds, true),
                                                ])
                                                style="width: {{ max(round(($entry->score / $topScore) * 100, 1), 1.5) }}%"
                                            ></span>
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 align-top text-right font-semibold tabular-nums">{{ $entry->score }}</td>
                                <td class="py-2.5 pr-3 text-right tabular-nums">
                                    {{ $isRanking
                                        ? $entry->firstPlaces()
                                        : Number::percentage($entry->shareOfBallots($ballotCount), maxPrecision: 1) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        @if ($isRanking)
            <x-card :title="__('results.distribution.heading')" :subtitle="__('results.distribution.help')">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-md text-sm">
                        <thead>
                            <tr class="border-b border-line text-left text-xs tracking-wide text-muted uppercase">
                                <th scope="col" class="py-2 pr-3">{{ __('results.table.option') }}</th>
                                @for ($rank = 1; $rank <= $results->rankCount(); $rank++)
                                    <th scope="col" class="py-2 pr-3 text-right">{{ $rank }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($results->scoreboard->entries as $entry)
                                <tr>
                                    <th scope="row" class="py-2.5 pr-3 text-left font-medium">
                                        {{ $results->optionFor($entry)?->subject }}
                                    </th>
                                    @for ($rank = 1; $rank <= $results->rankCount(); $rank++)
                                        <td class="py-2.5 pr-3 text-right tabular-nums">
                                            {{ $entry->positionCounts[$rank] ?? 0 }}
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            @if ($detailed)
                <x-card :title="__('results.tiebreak.heading')" :subtitle="__('results.tiebreak.help')">
                    <ul class="space-y-2 text-sm">
                        @foreach ($results->scoreboard->entries as $entry)
                            @if ($entry->tied || $entry->separatedAtPosition !== null)
                                <li class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="font-medium">{{ $results->optionFor($entry)?->subject }}</span>
                                    <span class="text-xs text-muted">
                                        {{ $entry->separatedAtPosition !== null
                                            ? __('results.tiebreak.resolved_by', ['position' => $entry->separatedAtPosition])
                                            : __('results.tiebreak.unresolved') }}
                                    </span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </x-card>
            @endif
        @endif

        @if ($results->participants->isNotEmpty())
            <x-card :title="__('results.participants.heading')">
                <ul class="divide-y divide-line text-sm">
                    @foreach ($results->participants as $participant)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span>
                                {{ $participant['name'] }}
                                @if ($participant['legacy_guest'])
                                    <x-badge class="ml-1">{{ __('results.participants.legacy_guest') }}</x-badge>
                                @endif
                            </span>
                            <x-badge :variant="$participant['voted'] ? 'success' : 'neutral'">
                                {{ $participant['voted'] ? __('results.participants.voted') : __('results.participants.not_voted') }}
                            </x-badge>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif
    </div>
</x-layouts.app>
