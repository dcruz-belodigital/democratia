<x-layouts.auth
    :title="__('auth.register.title')"
    :heading="__('auth.register.heading')"
    :subheading="__('auth.register.subheading')"
>
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <x-form.field name="name" :label="__('auth.fields.name')" required>
            <x-form.input autocomplete="name" required autofocus :value="old('name')" maxlength="120" />
        </x-form.field>

        <x-form.field name="email" :label="__('auth.fields.email')" required>
            <x-form.input type="email" autocomplete="username" required :value="old('email')" />
        </x-form.field>

        <x-form.field name="password" :label="__('auth.fields.password')" required>
            <x-form.input type="password" autocomplete="new-password" required />
        </x-form.field>

        <x-form.field name="password_confirmation" :label="__('auth.fields.password_confirmation')" required>
            <x-form.input type="password" autocomplete="new-password" required />
        </x-form.field>

        <x-button type="submit" class="w-full">{{ __('auth.register.submit') }}</x-button>
    </form>

    <p class="mt-6 text-sm text-muted">
        {{ __('auth.register.has_account') }}
        <a href="{{ route('login') }}" class="text-accent underline underline-offset-4">
            {{ __('auth.register.login_link') }}
        </a>
    </p>
</x-layouts.auth>
