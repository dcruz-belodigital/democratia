@php
    use App\Enums\UserRole;
@endphp

<x-layouts.app :title="__('admin.users.title')" wide>
    <x-page-header :heading="__('admin.users.heading')" :subheading="__('admin.users.subheading')" />

    <x-admin-nav current="users" />

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 rounded-xl border border-line bg-raised p-4">
        <fieldset class="grid gap-3 sm:grid-cols-3">
            <legend class="sr-only">{{ __('admin.users.filters.heading') }}</legend>

            <div>
                <label for="filter-role" class="mb-1 block text-xs font-medium text-muted">
                    {{ __('admin.users.filters.role') }}
                </label>
                <x-form.select id="filter-role" name="role">
                    <option value="">{{ __('admin.users.filters.role_any') }}</option>
                    @foreach (UserRole::cases() as $role)
                        <option value="{{ $role->value }}" @selected(request('role') === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </x-form.select>
            </div>

            <div>
                <label for="filter-verified" class="mb-1 block text-xs font-medium text-muted">
                    {{ __('admin.users.filters.verified') }}
                </label>
                <x-form.select id="filter-verified" name="verified">
                    <option value="">{{ __('admin.users.filters.verified_any') }}</option>
                    <option value="yes" @selected(request('verified') === 'yes')>
                        {{ __('admin.users.filters.verified_yes') }}
                    </option>
                    <option value="no" @selected(request('verified') === 'no')>
                        {{ __('admin.users.filters.verified_no') }}
                    </option>
                </x-form.select>
            </div>

            <div>
                <label for="filter-term" class="mb-1 block text-xs font-medium text-muted">
                    {{ __('admin.users.filters.search') }}
                </label>
                <x-form.input id="filter-term" name="term" :value="request('term')" maxlength="100" />
            </div>
        </fieldset>

        <div class="mt-3 flex items-center gap-2">
            <x-button type="submit" size="sm">{{ __('app.actions.filter') }}</x-button>
            <x-button :href="route('admin.users.index')" variant="ghost" size="sm">{{ __('app.actions.clear') }}</x-button>
            <p class="ml-auto text-xs text-muted">
                {{ trans_choice('admin.users.filters.results_count', $users->total(), ['count' => $users->total()]) }}
            </p>
        </div>
    </form>

    @if ($users->isEmpty())
        <x-empty-state :message="__('admin.users.empty')" />
    @else
        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-md text-sm">
                    <caption class="sr-only">{{ __('admin.users.heading') }}</caption>
                    <thead>
                        <tr class="border-b border-line text-left text-xs tracking-wide text-muted uppercase">
                            <th scope="col" class="py-2 pr-3">{{ __('auth.fields.name') }}</th>
                            <th scope="col" class="py-2 pr-3">{{ __('admin.users.filters.role') }}</th>
                            <th scope="col" class="py-2 pr-3 text-right">{{ __('admin.users.owned_polls') }}</th>
                            <th scope="col" class="py-2 pr-3 text-right">{{ __('admin.users.participations') }}</th>
                            <th scope="col" class="py-2 pr-3"><span class="sr-only">{{ __('app.actions.view') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($users as $person)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <a href="{{ route('admin.users.show', $person) }}" class="font-medium hover:underline">
                                        {{ $person->name }}
                                    </a>
                                    <span class="block text-xs text-muted">{{ $person->email }}</span>
                                </td>
                                <td class="py-2.5 pr-3">
                                    <x-badge :variant="$person->role()->badgeVariant()">{{ $person->role()->label() }}</x-badge>
                                    @unless ($person->hasVerifiedEmail())
                                        <x-badge variant="warning" class="ml-1">
                                            {{ __('admin.users.filters.verified_no') }}
                                        </x-badge>
                                    @endunless
                                </td>
                                <td class="py-2.5 pr-3 text-right tabular-nums">{{ $person->polls_count }}</td>
                                <td class="py-2.5 pr-3 text-right tabular-nums">{{ $person->participants_count }}</td>
                                <td class="py-2.5 pr-3 text-right">
                                    <x-button :href="route('admin.users.show', $person)" variant="ghost" size="sm">
                                        {{ __('app.actions.view') }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</x-layouts.app>
