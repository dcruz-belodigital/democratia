<x-layouts.auth :title="__('app.errors.unauthorized_title')" :heading="__('app.errors.unauthorized_title')">
    <p class="text-sm text-muted">
        {{ $exception->getMessage() !== '' ? $exception->getMessage() : __('app.errors.unauthorized_body') }}
    </p>

    <div class="mt-6">
        <x-button :href="route('home')" variant="secondary" class="w-full">{{ __('app.actions.back') }}</x-button>
    </div>
</x-layouts.auth>
