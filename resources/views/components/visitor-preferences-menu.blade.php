{{--
    Language and theme for a visitor with no account.

    The same two controls the account menu offers, so the choice is in the same
    place whether or not somebody has signed in. The difference is only where the
    answer is stored: an account keeps it on the account, a visitor in a
    long-lived cookie, and a visitor who later registers keeps whatever they had.
--}}
<div
    x-data="menu"
    x-on:keydown.escape.prevent.stop="close()"
    x-on:focusin.window="open && ! $refs.panel?.contains($event.target) && ! $refs.trigger.contains($event.target) && close()"
    class="relative"
>
    <button
        type="button"
        x-ref="trigger"
        x-on:click="toggle()"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="true"
        aria-controls="visitor-preferences-panel"
        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-line bg-raised px-3 text-sm font-medium text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus md:w-auto"
    >
        <x-icon name="globe" class="size-4" />
        <x-icon :name="$themePreference->icon()" class="size-4" />
        <x-icon name="chevron-down" class="size-4" />
        <span class="sr-only">{{ __('app.nav.preferences') }}</span>
    </button>

    <div
        id="visitor-preferences-panel"
        x-ref="panel"
        x-show="open"
        x-cloak
        x-on:click.outside="close()"
        class="right-0 z-30 mt-2 w-full overflow-hidden rounded-xl border border-line bg-overlay shadow-overlay md:absolute md:w-64"
    >
        <div class="px-3 py-3">
            <x-preferences.theme />
        </div>

        <div class="border-t border-line p-1">
            <x-preferences.language id="visitor-preferences-locales" />
        </div>
    </div>
</div>
