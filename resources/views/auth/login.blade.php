<x-layouts.auth
    :title="__('auth.login.title')"
    :heading="__('auth.login.heading')"
    :subheading="__('auth.login.subheading')"
>
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <x-form.field name="email" :label="__('auth.fields.email')" required>
            <x-form.input type="email" autocomplete="username" required autofocus :value="old('email')" />
        </x-form.field>

        <x-form.field name="password" :label="__('auth.fields.password')" required>
            <x-form.input type="password" autocomplete="current-password" required />
        </x-form.field>

        <x-form.checkbox name="remember" :label="__('auth.fields.remember_me')" :checked="old('remember')" />

        <x-button type="submit" class="w-full">{{ __('auth.login.submit') }}</x-button>
    </form>

    <div class="mt-6 flex flex-col gap-2 text-sm">
        <a href="{{ route('password.request') }}" class="text-accent underline underline-offset-4">
            {{ __('auth.login.forgot_password') }}
        </a>
        <p class="text-muted">
            {{ __('auth.login.no_account') }}
            <a href="{{ route('register') }}" class="text-accent underline underline-offset-4">
                {{ __('auth.login.register_link') }}
            </a>
        </p>
    </div>
</x-layouts.auth>
