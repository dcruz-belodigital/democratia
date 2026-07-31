{{--
    The home page, for everybody.

    Deliberately short. Five sections: what this is, what it does, how a poll runs,
    the two visibility choices, and where to go next. A landing page that explains
    the whole domain gets read by nobody — the documentation is one link away and is
    where detail belongs.
--}}
<x-layouts.app wide>
    <section class="py-8 sm:py-14">
        <p class="text-sm font-medium tracking-wide text-accent uppercase">{{ __('app.landing.eyebrow') }}</p>

        <h1 class="mt-3 max-w-3xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl">
            {{ __('app.landing.hero_title') }}
        </h1>

        <p class="mt-5 max-w-2xl text-lg text-muted">{{ __('app.landing.hero_body') }}</p>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            @auth
                <x-button :href="route('dashboard')" size="lg">{{ __('app.landing.cta_dashboard') }}</x-button>
                <x-button :href="route('polls.create')" variant="secondary" size="lg">
                    <x-icon name="plus" class="size-4" />
                    {{ __('app.nav.create_poll') }}
                </x-button>
            @else
                <x-button :href="route('register')" size="lg">{{ __('app.landing.cta_primary') }}</x-button>
                <x-button :href="route('polls.public.index')" variant="secondary" size="lg">
                    {{ __('app.landing.cta_secondary') }}
                </x-button>
            @endauth
        </div>

        @guest
            <p class="mt-4 text-sm text-muted">
                {{ __('app.landing.already_have_account') }}
                <a href="{{ route('login') }}" class="font-medium text-accent underline-offset-2 hover:underline">
                    {{ __('app.nav.login') }}
                </a>
            </p>
        @endguest
    </section>

    <section class="border-t border-line py-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.features_title') }}</h2>

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach (['collect' => 'plus', 'vote' => 'vote', 'publish' => 'eye'] as $feature => $icon)
                <x-card>
                    <x-icon :name="$icon" class="text-accent" />
                    <h3 class="mt-3 font-semibold tracking-tight">{{ __('app.landing.features.'.$feature.'_title') }}</h3>
                    <p class="mt-2 text-sm text-muted">{{ __('app.landing.features.'.$feature.'_body') }}</p>
                </x-card>
            @endforeach
        </div>
    </section>

    <section class="border-t border-line py-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.methods_title') }}</h2>
        <p class="mt-2 max-w-2xl text-sm text-muted">{{ __('app.landing.methods_body') }}</p>

        <dl class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach (App\Enums\VotingMethod::cases() as $method)
                <div class="rounded-xl border border-line bg-raised p-5">
                    <dt class="font-medium">{{ $method->label() }}</dt>
                    <dd class="mt-2 text-sm text-muted">{{ $method->description() }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="border-t border-line py-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.how_title') }}</h2>

        <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['create', 'gather', 'cast', 'publish'] as $index => $step)
                <li class="rounded-xl border border-line bg-raised p-5">
                    <span
                        aria-hidden="true"
                        class="inline-flex size-7 items-center justify-center rounded-full bg-accent-soft text-sm font-semibold text-accent-soft-ink"
                    >{{ $index + 1 }}</span>
                    <h3 class="mt-3 font-medium">{{ __('app.landing.how.'.$step.'_title') }}</h3>
                    <p class="mt-1.5 text-sm text-muted">{{ __('app.landing.how.'.$step.'_body') }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="border-t border-line py-10">
        <h2 class="text-lg font-semibold tracking-tight">{{ __('app.landing.visibility_title') }}</h2>
        <p class="mt-2 max-w-2xl text-sm text-muted">{{ __('app.landing.visibility_body') }}</p>

        <dl class="mt-6 grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-line bg-raised p-5">
                <dt class="flex items-center gap-2 font-medium">
                    <x-icon name="eye" class="size-4 text-muted" />
                    {{ __('enums.poll_visibility.public.label') }}
                </dt>
                <dd class="mt-2 text-sm text-muted">{{ __('app.landing.visibility_public') }}</dd>
            </div>
            <div class="rounded-xl border border-line bg-raised p-5">
                <dt class="flex items-center gap-2 font-medium">
                    <x-icon name="lock" class="size-4 text-muted" />
                    {{ __('enums.poll_visibility.private.label') }}
                </dt>
                <dd class="mt-2 text-sm text-muted">{{ __('app.landing.visibility_private') }}</dd>
            </div>
        </dl>
    </section>

    <section class="border-t border-line py-10">
        <div class="grid gap-4 md:grid-cols-3">
            <a
                href="{{ route('polls.public.index') }}"
                class="rounded-xl border border-line bg-raised p-5 transition-colors hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <x-icon name="vote" class="text-accent" />
                <h3 class="mt-3 font-medium">{{ __('app.nav.public_polls') }}</h3>
                <p class="mt-1.5 text-sm text-muted">
                    {{ trans_choice('app.landing.links.polls', $publicPollCount, ['count' => number_format($publicPollCount)]) }}
                </p>
            </a>

            <a
                href="{{ route('rankings.index') }}"
                class="rounded-xl border border-line bg-raised p-5 transition-colors hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <x-icon name="trophy" class="text-accent" />
                <h3 class="mt-3 font-medium">{{ __('app.nav.rankings') }}</h3>
                <p class="mt-1.5 text-sm text-muted">{{ __('app.landing.links.rankings') }}</p>
            </a>

            <a
                href="{{ route('docs.index') }}"
                class="rounded-xl border border-line bg-raised p-5 transition-colors hover:bg-sunken focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
            >
                <x-icon name="book" class="text-accent" />
                <h3 class="mt-3 font-medium">{{ __('app.nav.docs') }}</h3>
                <p class="mt-1.5 text-sm text-muted">{{ __('app.landing.links.docs') }}</p>
            </a>
        </div>
    </section>
</x-layouts.app>
