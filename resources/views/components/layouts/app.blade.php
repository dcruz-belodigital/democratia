@props([
    'title' => null,
    'wide' => false,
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
<body class="min-h-dvh bg-surface text-ink antialiased">
    <x-flash-notifications />

    {{-- Offers today's reward once after signing in. Never awards it. --}}
    @auth
        <x-daily-reward-prompt />
    @endauth

    <a
        href="#main"
        class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-raised focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:shadow-card"
    >
        {{ __('app.nav.skip_to_content') }}
    </a>

    <div class="flex min-h-dvh flex-col">
        <x-site-header />

        @auth
            @if (! auth()->user()->hasVerifiedEmail())
                <x-verify-email-banner />
            @endif
        @endauth

        <main id="main" class="flex-1 py-8 sm:py-10">
            <div class="mx-auto w-full {{ $wide ? 'max-w-6xl' : 'max-w-4xl' }} px-4 sm:px-6">
                <x-flash />
                {{ $slot }}
            </div>
        </main>

        <x-site-footer />
    </div>
</body>
</html>
