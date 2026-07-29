<div class="border-b border-warning/40 bg-warning-soft">
    <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2.5 sm:px-6">
        <p class="text-sm font-medium text-warning-soft-ink">{{ __('auth.verify_email.banner') }}</p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="text-sm font-semibold text-warning-soft-ink underline underline-offset-4">
                {{ __('auth.verify_email.banner_action') }}
            </button>
        </form>
    </div>
</div>
