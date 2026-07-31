@props([
    'poll',
    'option',
    'isOwn' => false,
])

{{--
    The one place that decides how an option's submitter is credited, so the five
    screens that show options cannot drift apart.

    Three questions, in order: does the poll credit contributors at all, is this
    the reader's own option, and is there a name left to credit. The last case is
    reachable for options contributed before participation required an account,
    where the submitting account may since have been removed.
--}}
@php
    $name = $option->submitterName();
@endphp

<p {{ $attributes->merge(['class' => 'text-xs text-subtle']) }}>
    @if (! $poll->show_option_submitter_names)
        {{ __('options.submitted_anonymously') }}
    @elseif ($isOwn)
        {{ __('options.submitted_by_you') }}
    @elseif ($name !== null)
        {{ __('options.submitted_by', ['name' => $name]) }}
    @else
        {{ __('options.submitted_by_unknown') }}
    @endif
</p>
