@props(['poll'])

@inject('presenter', App\Support\PollCardPresenter::class)

@php
    $formatted = fn ($moment): string => $presenter->formatted($poll, Carbon\CarbonImmutable::instance($moment));
    $optionCount = $poll->approved_options_count ?? $poll->approvedOptions()->count();
    $enough = $poll->hasEnoughOptionsToVote();

    /*
     * The settings translated into sentences about consequences.
     *
     * A poll's configuration is nine booleans, four timestamps and three enums.
     * Read back as field names it tells an owner nothing they can check; read back
     * as "participants may change their vote until voting closes" it is verifiable
     * against what they meant. Only the settings whose effect is visible to a
     * participant are listed — the rest are on the edit form where they were set.
     */
    $rules = [
        $poll->option_mode->isOpenToParticipants()
            ? __('polls.review.options_open')
            : __('polls.review.options_owner_only'),

        // Only when it applies. A null would render an empty bullet — the array is
        // rendered unfiltered, one line per rule.
        $poll->moderatesParticipantOptions() ? __('polls.review.options_moderated') : null,

        $poll->voting_method->isApproval()
            ? trans_choice('polls.review.approval_limit', (int) $poll->approval_selection_limit, [
                'count' => (int) $poll->approval_selection_limit,
            ])
            : __('polls.review.ranking_all'),

        $poll->allow_ballot_edits
            ? __('polls.review.ballot_edits_allowed')
            : __('polls.review.ballot_edits_refused'),

        $poll->anonymous_results
            ? __('polls.review.results_anonymous')
            : __('polls.review.results_named'),

        $poll->show_option_submitter_names
            ? __('polls.review.submitters_shown')
            : __('polls.review.submitters_hidden'),

        $poll->publish_results_automatically
            ? __('polls.review.results_automatic')
            : __('polls.review.results_manual'),
    ];

    $rules = array_values(array_filter($rules));
@endphp

{{--
    The last thing an owner reads before a poll becomes other people's business.

    Shown only for a draft. Once published, the same facts are spread across the
    page in the places that need them, and repeating them here would be one more
    thing to keep in agreement.
--}}
<x-card :title="__('polls.review.heading')" :subtitle="__('polls.review.subheading')">
    <dl class="grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ __('common.filters.visibility') }}</dt>
            <dd class="mt-1 text-sm">
                {{ $poll->visibility->label() }}
                <span class="text-muted">
                    ·
                    {{ $poll->is_discoverable ? __('polls.review.listed') : __('polls.review.link_only') }}
                </span>
            </dd>
        </div>

        <div>
            <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ __('common.filters.method') }}</dt>
            <dd class="mt-1 text-sm">{{ $poll->voting_method->label() }}</dd>
        </div>

        <div>
            <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ __('polls.review.collection') }}</dt>
            <dd class="mt-1 text-sm">
                {{ __('polls.review.between', [
                    'from' => $formatted($poll->options_open_at),
                    'to' => $formatted($poll->options_close_at),
                ]) }}
            </dd>
        </div>

        <div>
            <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ __('polls.review.voting') }}</dt>
            <dd class="mt-1 text-sm">
                {{ __('polls.review.between', [
                    'from' => $formatted($poll->voting_open_at),
                    'to' => $formatted($poll->voting_close_at),
                ]) }}
            </dd>
        </div>
    </dl>

    <p class="mt-4 text-xs text-subtle">
        {{ __('polls.schedule.timezone_note', ['timezone' => $poll->timezone]) }}
    </p>

    <ul class="mt-5 space-y-2 border-t border-line pt-5 text-sm">
        @foreach ($rules as $rule)
            <li class="flex gap-2.5">
                <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-success" />
                <span>{{ $rule }}</span>
            </li>
        @endforeach
    </ul>

    {{--
        The one condition that stops a poll reaching a vote, stated before the
        publish button rather than as a validation error after it.
    --}}
    @if (! $enough)
        <x-alert variant="warning" class="mt-5">
            {{ $poll->option_mode->isOpenToParticipants()
                ? trans_choice('polls.review.needs_options_participants', $poll->minimumOptions(), [
                    'count' => $poll->minimumOptions(),
                    'current' => $optionCount,
                ])
                : trans_choice('polls.review.needs_options_owner', $poll->minimumOptions(), [
                    'count' => $poll->minimumOptions(),
                    'current' => $optionCount,
                ]) }}
        </x-alert>
    @endif
</x-card>
