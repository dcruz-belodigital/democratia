<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ThemePreference;
use Illuminate\Http\Request;

/**
 * Resolves the light / dark / system choice. Theme selection is intentionally
 * independent of locale selection.
 */
final class ThemeResolver
{
    public function resolve(Request $request): ThemePreference
    {
        $user = $request->user();

        if ($user !== null) {
            return $user->themePreference();
        }

        return ThemePreference::tryFrom(
            (string) $request->cookie((string) config('democratia.theme_cookie.name'))
        ) ?? ThemePreference::System;
    }
}
