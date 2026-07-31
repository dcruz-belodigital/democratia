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
                                class="flex flex-wrap items-start gap-3 rounded-lg border border-line bg-raised p-4"
                            >
                                {{--
                                    An explicit grab handle. Making the whole row
                                    draggable is convenient with a mouse and invisible
                                    without one, so the affordance is drawn where the
                                    gesture starts.
                                --}}
                                <span
                                    aria-hidden="true"
                                    class="mt-1 hidden shrink-0 cursor-grab text-subtle select-none sm:block"
                                >⠿</span>

                                <span
                                    data-ranking-badge
                                    aria-hidden="true"
                                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-sm font-semibold text-accent-soft-ink tabular-nums"
                                >
                                    {{ $index + 1 }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="font-medium">{{ $option->subject }}</p>
                                    @if ($option->description)
                                        <p class="mt-1 text-sm whitespace-pre-line text-muted">{{ $option->description }}</p>
                                    @endif
                                    <x-option-attribution :poll="$poll" :option="$option" class="mt-1 text-xs text-subtle" />
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <label for="rank-{{ $option->id }}" class="sr-only">
                                        {{ __('ballots.ranking.position_of', ['position' => $index + 1, 'total' => $optionCount]) }}
                                        — {{ $option->subject }}
                                    </label>
                                    {{--
                                        The select is the authoritative input: the
                                        ballot is completable with the keyboard alone
                                        and submits correctly with no JavaScript. The
                                        buttons and dragging only rewrite it.
                                    --}}
                                    <select
                                        id="rank-{{ $option->id }}"
                                        name="rankings[{{ $option->id }}]"
                                        data-ranking-position
                                        x-on:change="reposition($event)"
                                        class="min-h-10 w-20 rounded-lg border border-line bg-raised px-2 text-sm tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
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
                                        class="inline-flex size-10 items-center justify-center rounded-lg border border-line text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                    >
                                        <x-icon name="chevron-down" class="size-4 rotate-180" />
                                    </button>
                                    <button
                                        type="button"
                                        data-ranking-down
                                        x-on:click="move($event, 1)"
                                        aria-label="{{ __('app.actions.move_down') }}: {{ $option->subject }}"
                                        class="inline-flex size-10 items-center justify-center rounded-lg border border-line text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                    >
                                        <x-icon name="chevron-down" class="size-4" />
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
                        {{-- The whole row is the target, not just the box. --}}
                        <label
                            for="selection-{{ $option->id }}"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-line bg-raised p-4 transition-colors has-checked:border-accent has-checked:bg-accent-soft has-disabled:cursor-not-allowed has-disabled:opacity-55"
                        >
                            <input
                                type="checkbox"
                                id="selection-{{ $option->id }}"
                                name="selections[]"
                                value="{{ $option->id }}"
                                data-approval-option
                                x-on:change="recount()"
                                {{--
                                    A courtesy only. The limit is enforced again on the
                                    server, which never trusts a disabled input — but
                                    without this the reader discovers the limit by
                                    having a submission rejected.
                                --}}
                                x-bind:disabled="atLimit && ! $el.checked"
                                @checked(in_array($option->id, $existingSelections, true))
                                class="mt-0.5 size-5 shrink-0 rounded border-line-strong text-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                            >
                            <span class="min-w-0">
                                <span class="block font-medium">{{ $option->subject }}</span>
                                @if ($option->description)
                                    <span class="mt-1 block text-sm whitespace-pre-line text-muted">{{ $option->description }}</span>
                                @endif
                                <x-option-attribution :poll="$poll" :option="$option" class="mt-1 block text-xs text-subtle" />
                            </span>
                        </label>
                    @endforeach

                    <div class="flex flex-wrap items-center gap-2 pt-1" aria-live="polite">
                        <p class="text-sm font-medium" x-text="countLabel">
                            {{ __('ballots.approval.selected_count', ['count' => count($existingSelections), 'max' => $limit]) }}
                        </p>
                        <p x-show="atLimit" x-cloak class="text-xs text-muted">
                            {{ __('ballots.approval.limit_reached') }}
                        </p>
                    </div>
                </fieldset>
            @endif

            {{--
                Sticky, because a ranked ballot with fifteen options puts the submit
                button well below the fold and the reader has no way to know their
                work is unsaved. `bottom-0` with a matching background keeps it
                legible over the rows it covers.
            --}}
            <div class="sticky bottom-0 -mx-5 -mb-5 flex flex-wrap items-center gap-3 border-t border-line bg-raised/95 px-5 py-4 backdrop-blur sm:-mx-6 sm:-mb-6 sm:px-6">
                <x-button type="submit" size="lg">
                    {{ $isRanking ? __('ballots.ranking.submit') : __('ballots.approval.submit') }}
                </x-button>

                <p class="text-xs text-subtle">
                    {{ $poll->allow_ballot_edits ? __('ballots.confirm.editable') : __('ballots.confirm.not_editable') }}
                </p>
            </div>
        </form>
    </x-card>
</x-layouts.app>
