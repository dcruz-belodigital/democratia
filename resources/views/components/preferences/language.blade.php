@props(['id' => 'preferences-locales'])

@php
    $locales = config('democratia.locales');
    $currentLocale = app()->getLocale();
@endphp

{{--
    Language as a collapsible sub-list rather than a second segmented control: the
    menu keeps its height however many locales are added, and each row can show
    its own selected state with a checkmark.

    Each locale is a submit button, so switching language is one ordinary form
    post and needs no JavaScript. The row collapses by default because the
    current language is already named on the trigger.
--}}
<div x-data="toggle">
    <button
        type="button"
        x-on:click="toggle()"
        x-bind:aria-expanded="shown ? 'true' : 'false'"
        aria-controls="{{ $id }}"
        class="flex min-h-10 w-full items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none"
    >
        <x-icon name="globe" class="size-4 text-muted" />
        <span class="flex-1 text-left">{{ $locales[$currentLocale]['label'] ?? $currentLocale }}</span>
        <x-icon
            name="chevron-down"
            class="size-4 text-muted transition-transform"
            x-bind:class="shown && 'rotate-180'"
        />
        <span class="sr-only">{{ __('profile.menu.language') }}</span>
    </button>

    <form id="{{ $id }}" method="POST" action="{{ route('locale.update') }}" x-show="shown" x-cloak>
        @csrf
        @foreach ($locales as $code => $locale)
            @php $isActive = $currentLocale === $code; @endphp

            <button
                type="submit"
                name="locale"
                value="{{ $code }}"
                aria-current="{{ $isActive ? 'true' : 'false' }}"
                class="flex min-h-10 w-full items-center gap-2.5 rounded-lg pr-3 pl-10 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none"
            >
                <span @class(['flex-1 text-left', 'font-medium' => $isActive])>{{ $locale['label'] }}</span>
                @if ($isActive)
                    <x-icon name="check" class="size-4 text-accent" />
                    <span class="sr-only">{{ __('profile.menu.selected') }}</span>
                @endif
            </button>
        @endforeach
    </form>
</div>
