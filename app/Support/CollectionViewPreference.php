<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\CollectionViewMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Decides whether a collection is drawn as cards or as a list, and remembers the
 * answer.
 *
 * The precedence is: an explicit `?view=` in the URL, then the account's saved
 * preference, then the guest cookie, then cards. Putting the URL first is what
 * makes a link shareable — a colleague opening your filtered list view sees the
 * list view — while the stored preference is what makes it stick between visits.
 *
 * An explicit choice is written back during a GET, which is deliberate and worth
 * naming: the alternative is a second round trip for every toggle. It is safe
 * here because the only thing a crafted link can change is which of two layouts
 * the recipient sees next time, and either layout shows the same records.
 */
final class CollectionViewPreference
{
    public function resolve(Request $request): CollectionViewMode
    {
        $requested = CollectionViewMode::tryFrom((string) $request->query('view'));

        if ($requested !== null) {
            $this->remember($request, $requested);

            return $requested;
        }

        $user = $request->user();

        if ($user !== null) {
            return $user->pollViewMode();
        }

        return CollectionViewMode::tryFrom((string) $request->cookie($this->cookieName()))
            ?? CollectionViewMode::default();
    }

    /**
     * Persists a chosen mode: on the account when there is one, otherwise in a
     * long-lived cookie so a visitor's choice survives too.
     */
    public function remember(Request $request, CollectionViewMode $mode): void
    {
        $user = $request->user();

        if ($user !== null) {
            if ($user->pollViewMode() !== $mode) {
                $user->update(['poll_view_mode' => $mode]);
            }

            return;
        }

        Cookie::queue(Cookie::make(
            name: $this->cookieName(),
            value: $mode->value,
            minutes: (int) config('democratia.view_cookie.lifetime_minutes'),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    private function cookieName(): string
    {
        return (string) config('democratia.view_cookie.name');
    }
}
