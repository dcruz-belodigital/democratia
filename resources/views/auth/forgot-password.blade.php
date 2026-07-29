<x-layouts.auth
    :title="__('auth.forgot_password.title')"
    :heading="__('auth.forgot_password.heading')"
    :subheading="__('auth.forgot_password.subheading')"
>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <x-form.field name="email" :label="__('auth.fields.email')" required>
            <x-form.input type="email" autocomplete="username" required autofocus :value="old('email')" />
        </x-form.field>

        <x-button type="submit" class="w-full">{{ __('auth.forgot_password.submit') }}</x-button>
    </form>

    <p class="mt-6 text-sm">
        <a href="{{ route('login') }}" class="text-accent underline underline-offset-4">
            {{ __('auth.forgot_password.back_to_login') }}
        </a>
    </p>
</x-layouts.auth>
