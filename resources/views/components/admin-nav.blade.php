@props(['current' => 'overview'])

{{-- Shared sub-navigation for the administration area. --}}
<nav aria-label="{{ __('admin.heading') }}" class="mb-8 flex flex-wrap gap-1 border-b border-line pb-3">
    <x-nav-link :href="route('admin.index')" :active="$current === 'overview'">
        {{ __('admin.nav.overview') }}
    </x-nav-link>

    <x-nav-link :href="route('admin.users.index')" :active="$current === 'users'">
        {{ __('admin.nav.users') }}
    </x-nav-link>

    <x-nav-link
        :href="route('polls.index', ['scope' => App\Queries\Polls\PollIndexQuery::SCOPE_ALL])"
        :active="$current === 'polls'"
    >
        {{ __('admin.nav.all_polls') }}
    </x-nav-link>
</nav>
