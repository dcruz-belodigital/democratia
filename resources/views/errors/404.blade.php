{{--
    Deliberately generic. A private poll someone was not invited to resolves
    here, so this page must not reveal whether the poll exists.
--}}
<x-layouts.auth :title="__('app.errors.not_found_title')" :heading="__('app.errors.not_found_title')">
    <p class="text-sm text-muted">{{ __('app.errors.not_found_body') }}</p>

    <div class="mt-6">
        <x-button :href="route('home')" variant="secondary" class="w-full">{{ __('app.actions.back') }}</x-button>
    </div>
</x-layouts.auth>
