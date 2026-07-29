<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Polls\ReconcilePollStatus;
use App\Models\Poll;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reconciles the bound poll before the controller sees it, so an authorization
 * or phase decision is never made against a stale status. It writes only when a
 * transition is genuinely due, so ordinary reads cost nothing extra.
 */
class EnsurePollStatusIsCurrent
{
    public function __construct(private readonly ReconcilePollStatus $reconcile) {}

    public function handle(Request $request, Closure $next): Response
    {
        $poll = $request->route('poll');

        if ($poll instanceof Poll) {
            $this->reconcile->handle($poll);
        }

        return $next($request);
    }
}
