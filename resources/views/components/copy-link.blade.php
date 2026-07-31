@props(['url'])

{{--
    The participant link: readable, copyable, and openable.

    Three affordances for one address, because they answer three different questions.
    The field shows the owner *what* the link is — the part they read back to somebody
    over a desk. Copy is for sending it. Open is for checking it: the quickest way to
    see the page a participant sees is to go and look at it.

    Open is an `<a>`, not a button that navigates. It is a link to a URL, so it gets to
    be one — middle-click, long-press and "copy address" all keep working, and none of
    that survives a scripted `window.open`.
--}}
<div x-data="copyToClipboard" data-value="{{ $url }}" {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    <label for="participant-link" class="sr-only">{{ __('polls.show.link_title') }}</label>
    <input
        id="participant-link"
        type="text"
        readonly
        data-copy-source
        value="{{ $url }}"
        class="min-w-0 flex-1 rounded-md border border-line bg-sunken px-3 py-2 font-mono text-xs text-ink"
    >
    <x-button type="button" variant="secondary" size="sm" x-on:click="copy()">
        <span x-show="! copied">{{ __('app.actions.copy_link') }}</span>
        <span x-show="copied" x-cloak>{{ __('app.actions.copied') }}</span>
    </x-button>

    {{--
        A new tab, and it says so. The owner is in the middle of managing this poll, so
        replacing that page with the participant view would cost them their place — but a
        tab opening unannounced is exactly what a screen reader user cannot see happen,
        which is why the warning is in the accessible name rather than implied by an icon.
    --}}
    <x-button
        :href="$url"
        variant="secondary"
        size="sm"
        target="_blank"
        rel="noopener"
    >
        <x-icon name="external-link" class="size-4" />
        {{ __('app.actions.open_link') }}
        <span class="sr-only">({{ __('app.actions.opens_in_new_tab') }})</span>
    </x-button>
</div>
