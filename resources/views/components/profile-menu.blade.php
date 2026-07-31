@php
    $user = auth()->user();
@endphp

{{--
    The account menu: identity, then the two preferences, then the way out.

    Both preference controls are plain forms — see the components they delegate to
    — so language and theme are changeable without JavaScript. The same controls
    also appear on the account page, which is the no-JavaScript path to them, since
    this panel itself needs Alpine to open.

    Keyboard behaviour is the part worth reading. Opening moves focus to the first
    row; Escape closes and returns focus to the trigger; and because focus leaving
    the panel closes it, Tab walks out of the menu the way a reader expects rather
    than being trapped. Every row is a real button or link, so none of this needs a
    roving tabindex or an arrow-key handler.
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
        aria-controls="profile-menu-panel"
        class="inline-flex min-h-10 w-full items-center gap-2 rounded-lg border border-line bg-raised px-3 text-sm font-medium hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus md:w-auto"
    >
        <span
            aria-hidden="true"
            class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-accent-soft text-xs font-semibold text-accent-soft-ink"
        >{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
        <span class="max-w-32 flex-1 truncate text-left">{{ $user->name }}</span>
        <x-icon name="chevron-down" class="size-4 text-muted" />
        <span class="sr-only">{{ __('profile.menu.label') }}</span>
    </button>

    <div
        id="profile-menu-panel"
        x-ref="panel"
        x-show="open"
        x-cloak
        x-on:click.outside="close()"
        role="menu"
        aria-orientation="vertical"
        class="right-0 z-30 mt-2 w-full overflow-hidden rounded-xl border border-line bg-overlay shadow-overlay md:absolute md:w-72"
    >
        <div class="px-4 py-3">
            <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
        </div>

        <div class="border-t border-line p-1">
            <a
                href="{{ route('profile.edit') }}"
                role="menuitem"
                class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none"
            >
                <x-icon name="user" class="size-4 text-muted" />
                {{ __('profile.menu.profile') }}
            </a>
        </div>

        <div class="border-t border-line p-1">
            <a
                href="{{ route('rewards.index') }}"
                role="menuitem"
                class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none"
            >
                <x-icon name="trophy" class="size-4 text-muted" />
                {{ __('profile.menu.rewards') }}

                {{-- The balance, because it is the number somebody opens this to see. --}}
                <span class="ms-auto text-xs font-medium tabular-nums text-muted">
                    {{ number_format($user->points()) }}
                </span>
            </a>
        </div>

        <div class="border-t border-line px-3 py-3">
            <x-preferences.theme />
        </div>

        <div class="border-t border-line p-1">
            <x-preferences.language id="profile-menu-locales" />
        </div>

        <div class="border-t border-line p-1">
            <a
                href="{{ route('profile.edit') }}#preferences"
                role="menuitem"
                class="flex min-h-10 items-center gap-2.5 rounded-lg px-3 text-sm hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-none"
            >
                <x-icon name="settings" class="size-4 text-muted" />
                {{ __('profile.menu.settings') }}
            </a>
        </div>

        <div class="border-t border-line p-1">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    role="menuitem"
                    class="flex min-h-10 w-full items-center gap-2.5 rounded-lg px-3 text-sm text-danger hover:bg-danger-soft focus-visible:bg-danger-soft focus-visible:outline-none"
                >
                    <x-icon name="sign-out" class="size-4" />
                    {{ __('profile.menu.sign_out') }}
                </button>
            </form>
        </div>
    </div>
</div>
