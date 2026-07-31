@props([
    'url',
    'label',
    'heading' => null,
    'id' => null,
])

@php
    $id ??= 'refresh-'.Str::random(8);
@endphp

{{--
    A block of poll information that can be re-fetched on demand.

    **Why fragments and not live updates.** Democratia has no broadcasting, and this
    change deliberately does not add any. The honest alternative to a live page is
    not a polling loop pretending to be live — it is an explicit control that says
    "this may have changed, ask again". So this fetches the same server URL that
    rendered it, swaps in the fresh markup, and stops.

    **Why it re-renders markup rather than patching fields.** The server decides
    which actions a viewer may take, and those decisions move together with the
    status. Updating the status text from JSON while leaving a stale "Vote" button
    behind would be worse than not refreshing at all — see §4.2. Replacing the whole
    region means the actions can never disagree with the state that produced them.

    **Why the endpoint is a GET.** Reconciling a due phase transition is already a
    side effect of *any* request that loads a poll: the `poll.current` middleware
    does it, and writes only when the clock has genuinely moved past a boundary. A
    refresh therefore does nothing a plain page load would not, and marking it POST
    would imply the reader is changing something.

    The button is rendered here rather than by the caller so it is always inside the
    region it refreshes — there is no way to wire one to the wrong block.

    **The header is deliberately outside the refreshed content.** Anything passed in
    the `controls` slot — a search box, a filter panel with selections not yet applied
    — sits next to the refresh button but is *not* replaced when the region refreshes.
    That is what makes §4.6 true by construction rather than by remembering: a refresh
    cannot discard something the reader has typed or chosen, because the markup holding
    it was never in the swap.

    The fetched response is trusted markup from our own authorized endpoint, which
    re-runs every policy check before rendering.
--}}
<div
    id="{{ $id }}"
    x-data="refreshRegion"
    data-url="{{ $url }}"
    data-error="{{ __('refresh.failed') }}"
    {{ $attributes }}
>
    {{--
        The header row is unconditional, because it is where the refresh control lives:
        making it depend on a heading or a controls slot would silently leave a region
        with neither no way to refresh at all. Every region on the platform supplies one
        or the other, so nothing renders a row holding only the button.
    --}}
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @if ($heading)
            <h2 class="mr-auto text-base font-semibold tracking-tight">{{ $heading }}</h2>
        @endif

        {{-- The controls share the row with the refresh button, on one line. --}}
        @isset($controls)
            {{ $controls }}
        @endisset

        <x-refresh-button :label="$label" @class(['ms-auto' => ! $heading && ! isset($controls)]) />
    </div>

    {{--
        `aria-busy` is the whole accessibility story here: the region says it is
        updating and then says nothing else, because a polite live region re-reading
        an entire poll on every refresh would be hostile.
    --}}
    <div x-ref="content" x-bind:aria-busy="busy ? 'true' : 'false'">
        {{ $slot }}
    </div>

    <p x-show="failed" x-cloak role="alert" class="mt-3 text-xs font-medium text-danger" x-text="error"></p>
</div>
