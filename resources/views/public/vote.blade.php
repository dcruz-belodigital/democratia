@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $isRanking = $poll->voting_method->isRanking();
    $optionCount = $options->count();
    $limit = $poll->approval_selection_limit ?? 1;

    // Rows start in the participant's saved order when they have one, otherwise
    // in the poll's display order. Either way the positions form a complete
    // permutation, so the form submits a valid ballot even without JavaScript.
    $ordered = $isRanking
        ? $options->values()->sortBy(fn ($option, $index) => $existingRanks[$option->id] ?? (1000 + $index))->values()
        : $options;
@endphp

<x-layouts.app :title="__('ballots.title').' — '.$poll->title">
    <x-page-header
        :heading="$isRanking ? __('ballots.ranking.heading') : __('ballots.approval.heading')"
        :subheading="$poll->title"
    >
        <x-slot:actions>
            <x-button :href="route('poll.show', $poll)" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-validation-errors />

    @if ($poll->instructions)
        <x-alert class="mb-6">{{ $poll->instructions }}</x-alert>
    @endif

    <x-card>
        <p class="text-sm text-muted">
            {{ $isRanking
                ? __('ballots.ranking.instructions')
                : ($limit === 1 ? __('ballots.approval.instructions_one') : __('ballots.approval.instructions_many', ['max' => $limit])) }}
        </p>

        <p class="mt-2 text-xs text-subtle">
            {{ $isRanking
                ? __('ballots.ranking.scoring_note', ['count' => $optionCount, 'top' => max($optionCount - 1, 0)])
                : __('ballots.approval.scoring_note') }}
        </p>

        @if ($isRanking)
            <p class="mt-2 text-xs text-subtle">{{ __('ballots.ranking.keyboard_help') }}</p>
        @endif

        <form method="POST" action="{{ route('poll.ballot.store', $poll) }}" class="mt-6 space-y-6">
            @csrf

            @if ($isRanking)
                <div x-data="rankingBallot">
                    <ol data-ranking-list class="space-y-2">
                        @foreach ($ordered as $index => $option)
                            <li
                                data-ranking-row
                                draggable="true"
                                x-on:dragstart="onDragStart($event)"
                                x-on:dragover="onDragOver($event)"
                                x-on:dragleave="onDragLeave($event)"
                                x-on:drop="onDrop($event)"
                                x-on:dragend="onDragEnd()"
                                class="flex flex-wrap items-start gap-3 rounded-lg border border-line bg-raised p-3"
                            >
                                <span
                                    data-ranking-badge
                                    aria-hidden="true"
                                    class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-semibold text-accent-soft-ink"
                                >
                                    {{ $index + 1 }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">{{ $option->subject }}</p>
                                    <p class="mt-1 text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>
                                    @if ($poll->show_option_submitter_names)
                                        <p class="mt-1 text-xs text-subtle">
                                            {{ __('options.submitted_by', ['name' => $option->submitted_by_name]) }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <label for="rank-{{ $option->id }}" class="sr-only">
                                        {{ __('ballots.ranking.position_of', ['position' => $index + 1, 'total' => $optionCount]) }}
                                        — {{ $option->subject }}
                                    </label>
                                    <select
                                        id="rank-{{ $option->id }}"
                                        name="rankings[{{ $option->id }}]"
                                        data-ranking-position
                                        x-on:change="reposition($event)"
                                        class="w-20 rounded-md border border-line bg-raised px-2 py-1.5 text-sm"
                                    >
                                        @for ($position = 1; $position <= $optionCount; $position++)
                                            <option value="{{ $position }}" @selected($position === $index + 1)>
                                                {{ $position }}
                                            </option>
                                        @endfor
                                    </select>

                                    <button
                                        type="button"
                                        data-ranking-up
                                        x-on:click="move($event, -1)"
                                        aria-label="{{ __('app.actions.move_up') }}: {{ $option->subject }}"
                                        class="rounded-md border border-line px-2 py-1 text-xs font-semibold hover:bg-sunken"
                                    >
                                        <span aria-hidden="true">↑</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-ranking-down
                                        x-on:click="move($event, 1)"
                                        aria-label="{{ __('app.actions.move_down') }}: {{ $option->subject }}"
                                        class="rounded-md border border-line px-2 py-1 text-xs font-semibold hover:bg-sunken"
                                    >
                                        <span aria-hidden="true">↓</span>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @else
                <fieldset
                    x-data="approvalBallot"
                    data-max="{{ $limit }}"
                    data-count-label="{{ __('ballots.approval.selected_count', ['count' => '%count%', 'max' => $limit]) }}"
                    class="space-y-2"
                >
                    <legend class="sr-only">{{ __('ballots.approval.heading') }}</legend>

                    @foreach ($ordered as $option)
                        <label
                            for="selection-{{ $option->id }}"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-raised p-3 has-checked:border-accent has-checked:bg-accent-soft"
                        >
                            <input
                                type="checkbox"
                                id="selection-{{ $option->id }}"
                                name="selections[]"
                                value="{{ $option->id }}"
                                data-approval-option
                                x-on:change="recount()"
                                @checked(in_array($option->id, $existingSelections, true))
                                class="mt-0.5 size-4 shrink-0 rounded border-line-strong text-accent"
                            >
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $option->subject }}</span>
                                <span class="mt-1 block text-sm whitespace-pre-line text-muted">{{ $option->description }}</span>
                                @if ($poll->show_option_submitter_names)
                                    <span class="mt-1 block text-xs text-subtle">
                                        {{ __('options.submitted_by', ['name' => $option->submitted_by_name]) }}
                                    </span>
                                @endif
                            </span>
                        </label>
                    @endforeach

                    <p class="text-xs text-muted" aria-live="polite" x-text="countLabel">
                        {{ __('ballots.approval.selected_count', ['count' => count($existingSelections), 'max' => $limit]) }}
                    </p>
                </fieldset>
            @endif

            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                <x-button type="submit">
                    {{ $isRanking ? __('ballots.ranking.submit') : __('ballots.approval.submit') }}
                </x-button>

                <p class="text-xs text-subtle">
                    {{ $poll->allow_ballot_edits ? __('ballots.confirm.editable') : __('ballots.confirm.not_editable') }}
                </p>
            </div>
        </form>
    </x-card>
</x-layouts.app>
