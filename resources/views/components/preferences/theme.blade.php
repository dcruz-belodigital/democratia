@props(['showLegend' => true])

{{--
    The theme switcher: a segmented control, because the three options are few,
    mutually exclusive, and better compared side by side than read in a list.

    Each segment is a submit button with its own value, so this works as an
    ordinary form post with no JavaScript at all — and because the server renders
    `data-theme` on the document, the new theme is correct in the first byte of
    the response rather than applied by a script after first paint.

    Icon-only by design, so the row stays one line at any width; every button
    carries its label for assistive technology and as a tooltip.
--}}
<form method="POST" action="{{ route('theme.update') }}">
    @csrf
    <fieldset>
        <legend @class(['mb-2 px-1 text-xs font-medium tracking-wide text-muted uppercase', 'sr-only' => ! $showLegend])>
            {{ __('profile.menu.theme') }}
        </legend>

        <div class="flex gap-1 rounded-lg bg-sunken p-1">
            @foreach (App\Enums\ThemePreference::cases() as $theme)
                @php $isActive = $themePreference === $theme; @endphp

                <button
                    type="submit"
                    name="theme"
                    value="{{ $theme->value }}"
                    aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                    title="{{ $theme->label() }}"
                    @class([
                        'inline-flex min-h-9 flex-1 items-center justify-center rounded-md text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus',
                        'bg-raised text-accent shadow-card' => $isActive,
                        'text-muted hover:text-ink' => ! $isActive,
                    ])
                >
                    <x-icon :name="$theme->icon()" class="size-4" />
                    <span class="sr-only">{{ $theme->label() }}</span>
                </button>
            @endforeach
        </div>
    </fieldset>
</form>
