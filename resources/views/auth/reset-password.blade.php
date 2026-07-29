<x-layouts.auth
    :title="__('auth.reset_password.title')"
    :heading="__('auth.reset_password.heading')"
    :subheading="__('auth.reset_password.subheading')"
>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.field name="email" :label="__('auth.fields.email')" required>
            <x-form.input type="email" autocomplete="username" required :value="old('email', $email)" />
        </x-form.field>

        <x-form.field name="password" :label="__('auth.fields.new_password')" required>
            <x-form.input type="password" autocomplete="new-password" required autofocus />
        </x-form.field>

        <x-form.field name="password_confirmation" :label="__('auth.fields.password_confirmation')" required>
            <x-form.input type="password" autocomplete="new-password" required />
        </x-form.field>

        <x-button type="submit" class="w-full">{{ __('auth.reset_password.submit') }}</x-button>
    </form>
</x-layouts.auth>
