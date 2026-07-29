<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base class for rule violations the domain refuses to perform. These are
 * expected outcomes of racing or stale requests rather than programming errors,
 * so they render as a friendly message instead of a stack trace.
 */
abstract class DomainRuleException extends RuntimeException
{
    protected int $status = 422;

    abstract public function userMessage(): string;

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->userMessage()], $this->status);
        }

        return back()->with('error', $this->userMessage());
    }
}
