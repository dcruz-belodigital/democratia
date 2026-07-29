@php
    $user = auth()->user();
@endphp

<header class="border-b border-line bg-raised">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <x-brand />

        <nav aria-label="{{ __('app.nav.primary') }}" class="hidden items-center gap-1 md:flex">
            @auth
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('app.nav.dashboard') }}
                </x-nav-link>
                <x-nav-link :href="route('polls.index')" :active="request()->routeIs('polls.index')">
                    {{ __('app.nav.polls') }}
                </x-nav-link>
                <x-nav-link :href="route('polls.create')" :active="request()->routeIs('polls.create')">
                    {{ __('app.nav.create_poll') }}
                </x-nav-link>

                @if ($user->isAdmin())
                    <x-nav-link :href="route('admin.index')" :active="request()->routeIs('admin.*')">
                        {{ __('app.nav.admin') }}
                    </x-nav-link>
                @endif
            @endauth

            <x-nav-link :href="route('docs.index')" :active="request()->routeIs('docs.*')">
                {{ __('app.nav.docs') }}
            </x-nav-link>
        </nav>

        <div class="flex items-center gap-2">
            <div x-data="toggle" class="relative hidden md:block">
                <button
                    type="button"
                    x-on:click="toggle()"
                    x-bind:aria-expanded="shown ? 'true' : 'false'"
                    class="rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink"
                >
                    {{ __('app.language.label') }} · {{ __('app.theme.label') }}
                </button>
                <div
                    x-show="shown"
                    x-cloak
                    x-on:click.outside="hide()"
                    x-on:keydown.escape="hide()"
                    class="absolute right-0 z-20 mt-2 rounded-lg border border-line bg-overlay p-4 shadow-overlay"
                >
                    <x-preferences-form />
                </div>
            </div>

            @auth
                <a
                    href="{{ route('notifications.index') }}"
                    class="relative rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink"
                >
                    {{ __('app.nav.notifications') }}
                    @if ($unreadNotificationCount > 0)
                        <span class="ml-1 rounded-full bg-accent px-1.5 py-0.5 text-xs font-semibold text-accent-contrast">
                            {{ $unreadNotificationCount }}
                        </span>
                        <span class="sr-only">
                            {{ trans_choice('dashboard.notifications.unread_count', $unreadNotificationCount, ['count' => $unreadNotificationCount]) }}
                        </span>
                    @endif
                </a>

                <div x-data="toggle" class="relative">
                    <button
                        type="button"
                        x-on:click="toggle()"
                        x-bind:aria-expanded="shown ? 'true' : 'false'"
                        aria-label="{{ __('app.nav.user_menu') }}"
                        class="rounded-md border border-line px-2.5 py-1.5 text-sm font-medium hover:bg-sunken"
                    >
                        {{ Str::limit($user->name, 18) }}
                    </button>
                    <div
                        x-show="shown"
                        x-cloak
                        x-on:click.outside="hide()"
                        x-on:keydown.escape="hide()"
                        class="absolute right-0 z-20 mt-2 w-56 rounded-lg border border-line bg-overlay p-2 shadow-overlay"
                    >
                        <a href="{{ route('profile.edit') }}" class="block rounded-md px-3 py-2 text-sm hover:bg-sunken">
                            {{ __('app.nav.account') }}
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-sunken">
                                {{ __('app.nav.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endauth

            @guest
                <a href="{{ route('login') }}" class="rounded-md px-3 py-1.5 text-sm font-medium text-muted hover:text-ink">
                    {{ __('app.nav.login') }}
                </a>
                <a
                    href="{{ route('register') }}"
                    class="rounded-md bg-accent px-3 py-1.5 text-sm font-semibold text-accent-contrast hover:bg-accent-hover"
                >
                    {{ __('app.nav.register') }}
                </a>
            @endguest

            <div x-data="toggle" class="md:hidden">
                <button
                    type="button"
                    x-on:click="toggle()"
                    x-bind:aria-expanded="shown ? 'true' : 'false'"
                    x-bind:aria-label="shown ? '{{ __('app.nav.close_menu') }}' : '{{ __('app.nav.open_menu') }}'"
                    class="rounded-md border border-line px-2.5 py-1.5 text-sm font-medium"
                >
                    <span aria-hidden="true">☰</span>
                </button>
                <div
                    x-show="shown"
                    x-cloak
                    class="absolute inset-x-0 z-20 mt-3 border-y border-line bg-overlay p-4 shadow-overlay"
                >
                    <nav aria-label="{{ __('app.nav.primary') }}" class="flex flex-col gap-1">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.dashboard') }}</a>
                            <a href="{{ route('polls.index') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.polls') }}</a>
                            <a href="{{ route('polls.create') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.create_poll') }}</a>
                            <a href="{{ route('profile.edit') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.account') }}</a>
                            @if ($user->isAdmin())
                                <a href="{{ route('admin.index') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.admin') }}</a>
                            @endif
                        @endauth
                        <a href="{{ route('docs.index') }}" class="rounded-md px-3 py-2 text-sm hover:bg-sunken">{{ __('app.nav.docs') }}</a>
                    </nav>
                    <div class="mt-4 border-t border-line pt-4">
                        <x-preferences-form />
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
