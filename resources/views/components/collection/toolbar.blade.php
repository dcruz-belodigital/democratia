@props([
    'route',
    'filters',
    'mode',
    'searchPlaceholder' => null,
    'sorts' => null,
    'showRole' => false,
    'showParticipation' => false,
    'showVisibility' => true,
])

@php
    $sorts ??= App\Enums\PollSort::cases();

    /*
     * Which filter controls a poll collection offers, and the current value of each.
     * Built here so the panel below is one loop rather than five near-identical blocks —
     * and so "which filters exist" is a single list a reader can check at a glance.
     */
    $available = array_values(array_filter([
        ['name' => 'status', 'label' => __('common.filters.status'), 'cases' => App\Enums\PollStatus::cases(), 'current' => $filters->status],
        $showVisibility
            ? ['name' => 'visibility', 'label' => __('common.filters.visibility'), 'cases' => App\Enums\PollVisibility::cases(), 'current' => $filters->visibility]
            : null,
        ['name' => 'method', 'label' => __('common.filters.method'), 'cases' => App\Enums\VotingMethod::cases(), 'current' => $filters->method],
        $showRole
            ? ['name' => 'role', 'label' => __('common.filters.role'), 'cases' => App\Enums\PollRole::cases(), 'current' => $filters->role]
            : null,
        $showParticipation
            ? ['name' => 'participation', 'label' => __('common.filters.participation'), 'cases' => App\Enums\PollParticipationState::cases(), 'current' => $filters->participation]
            : null,
    ]));
@endphp

{{--
    The toolbar for a collection of polls: which filters it offers, and nothing about how
    they are drawn.

    A thin wrapper on purpose. The controls themselves live in `collection.filter-bar`,
    which knows only that its filters can describe themselves — so the leaderboard gets
    the same search box, the same filter panel and the same keyboard behaviour from the
    same file, rather than from a second copy that drifts.
--}}
<x-collection.filter-bar
    :route="$route"
    :filters="$filters"
    :mode="$mode"
    :available="$available"
    :sorts="$sorts"
    :search-placeholder="$searchPlaceholder"
/>
