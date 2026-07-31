@php
    $user = auth()->user();
@endphp

{{--
    Two navigations, not one: the same links on both, so a page reachable on a
    phone is reachable on a desktop. Language and theme live in the profile menu
    for signed-in readers and in the visitor menu for everyone else, so there is
    exactly one place to look either way.
--}}
<header class="border-b border-line bg-raised">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <x-brand />

        <nav aria-label="{{ __('app.nav.primary') }}" class="hidden items-center gap-1 md:flex">
            {{--
                Home is only a nav item for a visitor, for whom it is a destination worth
                naming. Once signed in the dashboard is the place to return to, and the
                logo already goes home — so a second link to it is just a wider nav bar.
            --}}
            @guest
                <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                    {{ __('app.nav.home') }}
                </x-nav-link>
            @endguest

            @auth
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('app.nav.dashboard') }}
                </x-nav-link>
            @endauth

            <x-nav-link :href="route('polls.public.index')" :active="request()->routeIs('polls.public.index')">
                {{ __('app.nav.public_polls') }}
            </x-nav-link>

            @auth
                <x-nav-link :href="route('rewards.index')" :active="request()->routeIs('rewards.*')">
                    {{ __('app.nav.rewards') }}
                </x-nav-link>
            @endauth

            <x-nav-link :href="route('rankings.index')" :active="request()->routeIs('rankings.*')">
                {{ __('app.nav.rankings') }}
            </x-nav-link>

            {{--
                The documentation is reached from the footer, not from here. The top bar
                carries the things a reader came to *do*; reference material is what they
                look for once, so it sits where reference material is looked for.
            --}}

            @auth
                @if ($user->isAdmin())
                    <x-nav-link :href="route('admin.index')" :active="request()->routeIs('admin.*')">
                        {{ __('app.nav.admin') }}
                    </x-nav-link>
                @endif
            @endauth
        </nav>

        <div class="flex items-center gap-2">
            @auth
                {{-- Creating a poll is the primary action, so it stays visible. --}}
                <x-button :href="route('polls.create')" size="sm" class="hidden lg:inline-flex">
                    <x-icon name="plus" class="size-4" />
                    {{ __('app.nav.create_poll') }}
                </x-button>

                <x-notification-bell :count="$unreadNotificationCount" />

                <div class="hidden md:block">
                    <x-profile-menu />
                </div>
            @endauth

            @guest
                <div class="hidden md:block">
                    <x-visitor-preferences-menu />
                </div>

                <a
                    href="{{ route('login') }}"
                    class="hidden min-h-10 items-center rounded-lg px-3 text-sm font-medium text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus sm:inline-flex"
                >
                    {{ __('app.nav.login') }}
                </a>
                <x-button :href="route('register')" size="sm">{{ __('app.nav.register') }}</x-button>
            @endguest

            {{-- Mobile menu --}}
            <div x-data="menu" x-on:keydown.escape.prevent.stop="close()" class="md:hidden">
                <button
                    type="button"
                    x-ref="trigger"
                    x-on:click="toggle()"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    x-bind:aria-label="open ? @js(__('app.nav.close_menu')) : @js(__('app.nav.open_menu'))"
                    aria-controls="mobile-menu-panel"
                    class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg border border-line text-muted hover:bg-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                >
                    <x-icon name="menu" x-show="! open" />
                    <x-icon name="close" x-show="open" x-cloak />
                </button>

                <div
                    id="mobile-menu-panel"
                    x-ref="panel"
                    x-show="open"
                    x-cloak
                    x-on:click.outside="close()"
                    class="absolute inset-x-0 z-30 mt-3 max-h-[80dvh] overflow-y-auto border-y border-line bg-overlay shadow-overlay"
                >
                    <nav aria-label="{{ __('app.nav.primary') }}" class="flex flex-col p-2">
                        @guest
                            <a href="{{ route('home') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm hover:bg-sunken">{{ __('app.nav.home') }}</a>
                        @endguest
                        @auth
                            <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm hover:bg-sunken">{{ __('app.nav.dashboard') }}</a>
                        @endauth
                        <a href="{{ route('polls.public.index') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm hover:bg-sunken">{{ __('app.nav.public_polls') }}</a>
                        <a href="{{ route('rankings.index') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm hover:bg-sunken">{{ __('app.nav.rankings') }}</a>
                        @auth
                            @if ($user->isAdmin())
                                <a href="{{ route('admin.index') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm hover:bg-sunken">{{ __('app.nav.admin') }}</a>
                            @endif
                        @endauth
                    </nav>

                    @auth
                        {{-- Creating a poll must stay easy to find on a phone. --}}
                        <div class="border-t border-line p-3">
                            <x-button :href="route('polls.create')" class="w-full">
                                <x-icon name="plus" class="size-4" />
                                {{ __('app.nav.create_poll') }}
                            </x-button>
                        </div>

                        <div class="border-t border-line p-3">
                            <x-profile-menu />
                        </div>
                    @endauth

                    @guest
                        <div class="border-t border-line p-3">
                            <x-visitor-preferences-menu />
                        </div>

                        <div class="flex gap-2 border-t border-line p-3">
                            <x-button :href="route('login')" variant="secondary" class="flex-1">
                                {{ __('app.nav.login') }}
                            </x-button>
                            <x-button :href="route('register')" class="flex-1">{{ __('app.nav.register') }}</x-button>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </div>
</header>
