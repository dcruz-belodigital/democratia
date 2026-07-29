<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Number;

/**
 * Resolves the active locale in a predictable order: the authenticated user's
 * saved preference, then an explicit guest choice held in the session, then the
 * long-lived guest cookie, then the application default.
 */
final class LocaleResolver
{
    public const SESSION_KEY = 'locale';

    /**
     * @return array<string, array{label: string, carbon: string, intl: string}>
     */
    public function supported(): array
    {
        return config('democratia.locales');
    }

    /**
     * @return array<int, string>
     */
    public function codes(): array
    {
        return array_keys($this->supported());
    }

    public function isSupported(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, $this->supported());
    }

    public function fallback(): string
    {
        return (string) config('app.locale');
    }

    public function resolve(Request $request): string
    {
        $user = $request->user();

        if ($user !== null && $this->isSupported($user->locale)) {
            return $user->locale;
        }

        if ($request->hasSession() && $this->isSupported($request->session()->get(self::SESSION_KEY))) {
            return (string) $request->session()->get(self::SESSION_KEY);
        }

        $cookie = $request->cookie((string) config('democratia.locale_cookie.name'));

        if ($this->isSupported($cookie)) {
            return (string) $cookie;
        }

        return $this->fallback();
    }

    /**
     * Applies the locale to Laravel's translator as well as to Carbon and
     * Number, so dates and formatted numbers follow the interface language.
     */
    public function apply(string $locale): void
    {
        $locale = $this->isSupported($locale) ? $locale : $this->fallback();
        $configuration = $this->supported()[$locale];

        App::setLocale($locale);
        CarbonImmutable::setLocale($configuration['carbon']);
        Number::useLocale($configuration['intl']);
    }

    public function label(string $locale): string
    {
        return $this->supported()[$locale]['label'] ?? $locale;
    }
}
