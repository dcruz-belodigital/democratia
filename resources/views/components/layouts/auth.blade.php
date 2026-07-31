@props([
    'title' => null,
    'heading' => null,
    'subheading' => null,
])

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($attribute = $themePreference->documentAttribute()) data-theme="{{ $attribute }}" @endif
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('app.meta.description') }}">
    <title>{{ $title ? $title.__('app.meta.title_separator').config('app.name') : config('app.name') }}</title>
    <x-favicons />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-sunken text-ink antialiased">
    <x-flash-notifications />

    <div class="flex min-h-dvh flex-col items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md">
            <div class="mb-8 flex justify-center">
                <x-brand />
            </div>

            <div class="rounded-xl border border-line bg-raised p-6 shadow-card sm:p-8">
                @if ($heading)
                    <h1 class="text-xl font-semibold tracking-tight">{{ $heading }}</h1>
                @endif

                @if ($subheading)
                    <p class="mt-2 text-sm text-muted">{{ $subheading }}</p>
                @endif

                <div class="mt-6">
                    <x-flash />
                    {{ $slot }}
                </div>
            </div>

            {{--
                Language and theme are reachable before signing in, because somebody
                who cannot read the form cannot fill it in. The same two controls the
                account menu offers, in the same shape.
            --}}
            <div class="mt-6 flex flex-col items-center gap-4">
                <div class="w-full max-w-56">
                    <x-visitor-preferences-menu />
                </div>

                <a
                    href="{{ route('home') }}"
                    class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm text-muted underline underline-offset-4 hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                >
                    {{ __('app.landing.back_home') }}
                </a>
            </div>
        </div>
    </div>
</body>
</html>
