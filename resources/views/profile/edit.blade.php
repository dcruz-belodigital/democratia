@php
    $user = auth()->user();
@endphp

<x-layouts.app :title="__('auth.profile.title')">
    <x-page-header :heading="__('auth.profile.heading')" />

    <x-validation-errors />

    <div class="space-y-6">
        <x-card :title="__('auth.profile.details_title')" :subtitle="__('auth.profile.details_subtitle')">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.field name="name" :label="__('auth.fields.name')" required>
                    <x-form.input required maxlength="120" :value="old('name', $user->name)" autocomplete="name" />
                </x-form.field>

                <x-form.field
                    name="email"
                    :label="__('auth.fields.email')"
                    :help="__('auth.profile.email_changed_notice')"
                    required
                >
                    <x-form.input type="email" required :value="old('email', $user->email)" autocomplete="username" />
                </x-form.field>

                <x-button type="submit" size="lg">{{ __('app.actions.save_changes') }}</x-button>
            </form>
        </x-card>

        {{--
            The same two controls the account menu offers, and the path to them
            when JavaScript is unavailable: that panel needs Alpine to open, this
            page does not. The layout differs because a settings page has room to
            name each choice; the forms and the routes behind them are identical.
        --}}
        <x-card
            id="preferences"
            :title="__('profile.preferences.heading')"
            :subtitle="__('profile.preferences.subheading')"
        >
            <div class="space-y-6">
                <div>
                    <p class="mb-2 text-sm font-medium">{{ __('profile.menu.theme') }}</p>
                    <div class="max-w-xs">
                        <x-preferences.theme :show-legend="false" />
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-sm font-medium">{{ __('profile.menu.language') }}</p>
                    <div class="max-w-xs rounded-lg border border-line p-1">
                        <x-preferences.language id="account-locales" />
                    </div>
                </div>

                <form
                    method="POST"
                    action="{{ route('profile.preferences.update') }}"
                    class="space-y-5 border-t border-line pt-6"
                >
                    @csrf
                    @method('PUT')

                    <x-form.field
                        name="poll_view_mode"
                        :label="__('profile.view.label')"
                        :help="__('profile.view.help')"
                        required
                    >
                        <x-form.select required class="max-w-xs">
                            @foreach (App\Enums\CollectionViewMode::cases() as $viewMode)
                                <option
                                    value="{{ $viewMode->value }}"
                                    @selected(old('poll_view_mode', $user->pollViewMode()->value) === $viewMode->value)
                                >
                                    {{ $viewMode->label() }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </x-form.field>

                    <x-button type="submit" size="lg">{{ __('app.actions.save_changes') }}</x-button>
                </form>
            </div>
        </x-card>

        <x-card :title="__('profile.privacy.heading')" :subtitle="__('profile.privacy.subheading')">
            <form method="POST" action="{{ route('profile.privacy.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.checkbox
                    name="show_in_rankings"
                    :label="__('profile.privacy.show_in_rankings')"
                    :help="__('profile.privacy.show_in_rankings_help')"
                    :checked="(bool) old('show_in_rankings', $user->appearsInRankings())"
                />

                <x-button type="submit" size="lg">{{ __('app.actions.save_changes') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('auth.profile.password_title')" :subtitle="__('auth.profile.password_subtitle')">
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.field name="current_password" :label="__('auth.fields.current_password')" required>
                    <x-form.input type="password" required autocomplete="current-password" />
                </x-form.field>

                <x-form.field name="password" :label="__('auth.fields.new_password')" required>
                    <x-form.input type="password" required autocomplete="new-password" />
                </x-form.field>

                <x-form.field name="password_confirmation" :label="__('auth.fields.password_confirmation')" required>
                    <x-form.input type="password" required autocomplete="new-password" />
                </x-form.field>

                <x-button type="submit" size="lg">{{ __('app.actions.save_changes') }}</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
