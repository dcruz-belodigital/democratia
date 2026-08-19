{{--
    Turnout, for the poll's owner.

    Counts only: how many were invited, joined and voted. Never what anybody chose —
    that is the result, and it stays behind PollResultsQuery until publication.
--}}
<dl>
    @if ($summary['invited'] !== null)
        <x-stat layout="row" :label="__('polls.stats.invited')" :value="$summary['invited']" />
    @endif
    <x-stat layout="row" :label="__('polls.stats.participants')" :value="$summary['participants']" />
    <x-stat layout="row" :label="__('polls.stats.ballots')" :value="$summary['ballots']" />
    <x-stat layout="row" :label="__('polls.stats.options')" :value="$summary['options']" />
    @if ($summary['pending_options'] > 0)
        <x-stat layout="row" :label="__('polls.stats.pending_options')" :value="$summary['pending_options']" />
    @endif
</dl>
