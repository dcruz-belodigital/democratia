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

                <x-button type="submit">{{ __('app.actions.save_changes') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('auth.profile.preferences_title')" :subtitle="__('auth.profile.preferences_subtitle')">
            <form method="POST" action="{{ route('profile.preferences.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <x-form.field name="locale" :label="__('app.language.label')" required>
                    <x-form.select required>
                        @foreach (config('democratia.locales') as $code => $locale)
                            <option value="{{ $code }}" @selected(old('locale', $user->locale ?? app()->getLocale()) === $code)>
                                {{ $locale['label'] }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-form.field name="theme" :label="__('app.theme.label')" required>
                    <x-form.select required>
                        @foreach (App\Enums\ThemePreference::cases() as $theme)
                            <option value="{{ $theme->value }}" @selected(old('theme', $user->themePreference()->value) === $theme->value)>
                                {{ $theme->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-button type="submit">{{ __('app.actions.save_changes') }}</x-button>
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

                <x-button type="submit">{{ __('app.actions.save_changes') }}</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
