<x-layouts.app wide>
    <section class="py-6 sm:py-10">
        <h1 class="max-w-3xl text-3xl font-semibold tracking-tight sm:text-4xl">
            {{ __('app.landing.hero_title') }}
        </h1>
        <p class="mt-4 max-w-2xl text-base text-muted">{{ __('app.landing.hero_body') }}</p>

        <div class="mt-8 flex flex-wrap gap-3">
            <x-button :href="route('register')" size="lg">{{ __('app.landing.cta_primary') }}</x-button>
            <x-button :href="route('login')" variant="secondary" size="lg">{{ __('app.landing.cta_secondary') }}</x-button>
        </div>
    </section>

    <section class="mt-12 border-t border-line pt-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.features_title') }}</h2>

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <x-card :title="__('app.landing.features.collect_title')">
                <p class="text-sm text-muted">{{ __('app.landing.features.collect_body') }}</p>
            </x-card>
            <x-card :title="__('app.landing.features.vote_title')">
                <p class="text-sm text-muted">{{ __('app.landing.features.vote_body') }}</p>
            </x-card>
            <x-card :title="__('app.landing.features.publish_title')">
                <p class="text-sm text-muted">{{ __('app.landing.features.publish_body') }}</p>
            </x-card>
        </div>
    </section>

    <section class="mt-12 border-t border-line pt-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.visibility_title') }}</h2>

        <dl class="mt-6 grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-line bg-raised p-5">
                <dt class="font-medium">{{ __('enums.poll_visibility.public.label') }}</dt>
                <dd class="mt-2 text-sm text-muted">{{ __('app.landing.visibility_public') }}</dd>
            </div>
            <div class="rounded-xl border border-line bg-raised p-5">
                <dt class="font-medium">{{ __('enums.poll_visibility.private.label') }}</dt>
                <dd class="mt-2 text-sm text-muted">{{ __('app.landing.visibility_private') }}</dd>
            </div>
        </dl>
    </section>
</x-layouts.app>
