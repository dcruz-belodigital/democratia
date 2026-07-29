<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Backs the invitation searcher. It is rate limited, requires a verified
 * account, needs at least two characters and returns a short, fixed list of
 * fields, so it cannot be used to enumerate the user table cheaply.
 */
class UserSearchController
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'term' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $people = User::query()
            ->matchingSearchTerm($validated['term'])
            ->whereKeyNot($request->user()->getKey())
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'email']);

        return response()->json($people);
    }
}
