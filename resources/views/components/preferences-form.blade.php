{{--
    Language and theme are changed with ordinary form submissions, so both work
    without JavaScript. When Alpine is available the selects submit on change and
    the explicit buttons stay reachable for keyboard and assistive technology.
--}}
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-3']) }}>
    <form method="POST" action="{{ route('locale.update') }}" class="flex items-end gap-1.5">
        @csrf
        <div>
            <label for="locale-switcher" class="mb-1 block text-xs font-medium text-muted">
                {{ __('app.language.label') }}
            </label>
            <select
                id="locale-switcher"
                name="locale"
                x-data
                x-on:change="$el.form.requestSubmit()"
                class="rounded-md border border-line bg-raised px-2.5 py-1.5 text-sm text-ink"
            >
                @foreach (config('democratia.locales') as $code => $locale)
                    <option value="{{ $code }}" @selected(app()->getLocale() === $code)>
                        {{ $locale['label'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <button
            type="submit"
            class="rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink"
        >
            {{ __('app.actions.save') }}
        </button>
    </form>

    <form method="POST" action="{{ route('theme.update') }}" class="flex items-end gap-1.5">
        @csrf
        <div>
            <label for="theme-switcher" class="mb-1 block text-xs font-medium text-muted">
                {{ __('app.theme.label') }}
            </label>
            <select
                id="theme-switcher"
                name="theme"
                x-data
                x-on:change="$el.form.requestSubmit()"
                class="rounded-md border border-line bg-raised px-2.5 py-1.5 text-sm text-ink"
            >
                @foreach (App\Enums\ThemePreference::cases() as $theme)
                    <option value="{{ $theme->value }}" @selected($themePreference === $theme)>
                        {{ $theme->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <button
            type="submit"
            class="rounded-md border border-line px-2.5 py-1.5 text-sm font-medium text-muted hover:bg-sunken hover:text-ink"
        >
            {{ __('app.actions.save') }}
        </button>
    </form>
</div>
