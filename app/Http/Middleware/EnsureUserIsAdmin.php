<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the administration area.
 *
 * This is a coarse first gate, not the authorization itself: every controller
 * behind it still runs its own policy check, so a route added without the
 * middleware is still refused, and a route added without the policy check is
 * still refused. Either omission fails safe.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin() ?? false, 403, __('admin.errors.admin_only'));

        return $next($request);
    }
}
