<x-layouts.auth
    :title="__('auth.verify_email.title')"
    :heading="__('auth.verify_email.heading')"
    :subheading="__('auth.verify_email.subheading', ['email' => auth()->user()->email])"
>
    <div class="flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button type="submit" class="w-full">{{ __('auth.verify_email.resend') }}</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="secondary" class="w-full">{{ __('app.nav.logout') }}</x-button>
        </form>
    </div>
</x-layouts.auth>
