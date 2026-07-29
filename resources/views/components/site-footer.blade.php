<footer class="mt-auto border-t border-line bg-raised">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-8 sm:px-6 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <p class="text-sm font-medium">{{ __('app.footer.summary', ['app' => config('app.name')]) }}</p>
            <p class="max-w-xl text-xs text-muted">{{ __('app.footer.privacy_note') }}</p>

            <nav class="flex flex-wrap gap-4 pt-1 text-xs">
                <a href="{{ route('docs.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('docs.collections.documentation.label') }}
                </a>
                <a href="{{ route('changelog.index') }}" class="text-muted underline underline-offset-4 hover:text-ink">
                    {{ __('docs.collections.changelog.label') }}
                </a>
            </nav>
        </div>

        <x-preferences-form />
    </div>
</footer>
