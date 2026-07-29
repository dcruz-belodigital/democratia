<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

/**
 * Issues and reads the opaque token that lets a public guest come back to what
 * they submitted.
 *
 * The raw token lives only in an encrypted, HTTP-only, same-site cookie. The
 * database stores nothing but its SHA-256 hash, so a database copy cannot be
 * used to impersonate a guest. This identifies a browser, not a person — see
 * docs/architecture.md for the limits this places on duplicate-vote prevention.
 */
final class GuestTokenStore
{
    public function read(Request $request): ?string
    {
        $token = $request->cookie($this->name());

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function issue(): string
    {
        return Str::random(43);
    }

    public function cookie(string $token): SymfonyCookie
    {
        return Cookie::make(
            name: $this->name(),
            value: $token,
            minutes: (int) config('democratia.guest_cookie.lifetime_minutes'),
            httpOnly: true,
            sameSite: 'lax',
        );
    }

    public function name(): string
    {
        return (string) config('democratia.guest_cookie.name');
    }
}
