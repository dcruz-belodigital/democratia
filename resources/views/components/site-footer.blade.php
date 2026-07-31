<footer class="mt-auto border-t border-line bg-raised">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-8 sm:px-6 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <p class="text-sm font-medium">{{ __('app.footer.summary', ['app' => config('app.name')]) }}</p>
            <p class="max-w-xl text-xs text-muted">{{ __('app.footer.privacy_note') }}</p>

            <nav class="flex flex-wrap gap-4 pt-1 text-xs">
                <a href="{{ route('polls.public.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('app.nav.public_polls') }}
                </a>
                <a href="{{ route('rankings.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('app.nav.rankings') }}
                </a>
                <a href="{{ route('docs.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('docs.collections.documentation.label') }}
                </a>
                <a href="{{ route('changelog.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('docs.collections.changelog.label') }}
                </a>
            </nav>
        </div>

        {{--
            The last release, as a date. Democratia has no product version — see
            App\Support\ReleaseInformation for why — and this is the only place in
            the interface that states when it last shipped.
        --}}
        @if ($releasedOn = app(App\Support\ReleaseInformation::class)->formatted())
            <p class="text-xs text-subtle">
                <a href="{{ route('changelog.index') }}" class="underline underline-offset-4 hover:text-ink">
                    {{ __('releases.last_released', ['date' => $releasedOn]) }}
                </a>
            </p>
        @endif
    </div>
</footer>
