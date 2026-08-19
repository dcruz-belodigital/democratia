@php
    use App\Enums\UserRole;
    use Carbon\CarbonImmutable;

    $isSelf = $user->is(auth()->user());
@endphp

<x-layouts.app :title="$user->name" wide>
    <x-page-header :heading="$user->name" :subheading="$user->email">
        <x-slot:actions>
            <x-button :href="route('admin.users.index')" variant="secondary" size="sm">
                {{ __('app.actions.back') }}
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <x-admin-nav current="users" />

    <x-validation-errors />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$user->role()->badgeVariant()">{{ $user->role()->label() }}</x-badge>

                    @if ($user->hasVerifiedEmail())
                        <x-badge variant="success">{{ __('admin.users.filters.verified_yes') }}</x-badge>
                    @else
                        <x-badge variant="warning">{{ __('admin.users.never_verified') }}</x-badge>
                    @endif

                    @if ($isSelf)
                        <x-badge variant="accent">{{ __('admin.users.you') }}</x-badge>
                    @endif
                </div>

                <p class="mt-4 text-sm text-muted">{{ $user->role()->description() }}</p>

                <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                    <x-stat :label="__('admin.users.owned_polls')" :value="$user->polls_count" />
                    <x-stat :label="__('admin.users.participations')" :value="$user->participants_count" />
                    <x-stat :label="__('admin.users.invitations')" :value="$user->invitations_count" />
                </dl>

                <p class="mt-4 text-xs text-subtle">
                    {{ __('admin.users.joined', ['date' => CarbonImmutable::instance($user->created_at)->isoFormat('LL')]) }}
                    @if ($user->hasVerifiedEmail())
                        ·
                        {{ __('admin.users.verified_at', [
                            'date' => CarbonImmutable::instance($user->email_verified_at)->isoFormat('LL'),
                        ]) }}
                    @endif
                </p>
            </x-card>

            <x-card :title="__('admin.users.recent_polls')">
                @if ($user->polls->isEmpty())
                    <x-empty-state :message="__('admin.users.no_polls')" />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($user->polls as $poll)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('polls.show', $poll) }}" class="font-medium hover:underline">
                                        {{ $poll->title }}
                                    </a>
                                    <span class="mt-1 flex flex-wrap gap-1.5">
                                        <x-badge>{{ $poll->visibility->label() }}</x-badge>
                                        <x-badge>{{ $poll->voting_method->label() }}</x-badge>
                                        @if ($poll->trashed())
                                            <x-badge variant="warning">{{ __('polls.archive.badge') }}</x-badge>
                                        @endif
                                    </span>
                                </div>

                                <x-poll-status-badge :status="$poll->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card :title="__('admin.users.role_section')" :subtitle="__('admin.users.role_help')">
                @if ($canChangeRole)
                    <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <x-form.field name="role" :label="__('admin.users.filters.role')" required>
                            <x-form.select required>
                                @foreach (UserRole::cases() as $role)
                                    <option value="{{ $role->value }}" @selected($user->role() === $role)>
                                        {{ $role->label() }}
                                    </option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>

                        <x-button type="submit">{{ __('admin.users.role_submit') }}</x-button>
                    </form>
                @else
                    <x-alert variant="warning">{{ __('admin.errors.cannot_change_own_role') }}</x-alert>
                @endif
            </x-card>

            @unless ($user->hasVerifiedEmail())
                <x-card :title="__('admin.users.verify_section')" :subtitle="__('admin.users.verify_help')">
                    @if ($canVerify)
                        <form method="POST" action="{{ route('admin.users.verify', $user) }}">
                            @csrf
                            <x-button type="submit" variant="secondary">{{ __('admin.users.verify_submit') }}</x-button>
                        </form>
                    @endif
                </x-card>
            @endunless

            <x-card :title="__('admin.users.danger_section')" :subtitle="__('admin.users.delete_help')">
                @if ($canDelete)
                    <x-confirm-form
                        :action="route('admin.users.destroy', $user)"
                        method="DELETE"
                        :label="__('admin.users.delete_submit')"
                        :message="__('admin.users.delete_confirm')"
                    />
                @else
                    <x-alert variant="warning">
                        {{ $isSelf ? __('admin.errors.cannot_delete_self') : __('admin.errors.user_has_records') }}
                    </x-alert>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
