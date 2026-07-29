@props(['url'])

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
</div>
