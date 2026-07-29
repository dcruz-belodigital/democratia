<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Resolves where to send a user after a preference change. Only URLs on this
 * application are accepted, so a crafted Referer header cannot bounce someone
 * to another site.
 */
final class SafeRedirect
{
    public function __construct(private readonly string $fallback) {}

    public function previous(Request $request): string
    {
        $candidate = $request->hasSession()
            ? $request->session()->previousUrl()
            : null;

        if (! is_string($candidate) || $candidate === '') {
            return $this->fallback;
        }

        $host = parse_url($candidate, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return $host === null || $host === $appHost || $host === $request->getHost()
            ? $candidate
            : $this->fallback;
    }
}
