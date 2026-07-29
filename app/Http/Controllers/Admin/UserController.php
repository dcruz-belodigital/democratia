<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Users\ChangeUserRole;
use App\Actions\Users\DeleteUser;
use App\Actions\Users\MarkUserEmailVerified;
use App\Enums\UserRole;
use App\Models\User;
use App\Queries\Users\UserIndexQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController
{
    public function index(Request $request, UserIndexQuery $users): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => $users->paginate([
                'role' => $request->query('role'),
                'verified' => $request->query('verified'),
                'term' => $request->query('term'),
            ]),
        ]);
    }

    public function show(User $user, UserIndexQuery $users): View
    {
        Gate::authorize('view', $user);

        return view('admin.users.show', [
            'user' => $users->detail($user),
            'canChangeRole' => Gate::allows('updateRole', $user),
            'canVerify' => Gate::allows('verifyEmail', $user),
            'canDelete' => Gate::allows('delete', $user),
        ]);
    }

    public function updateRole(Request $request, User $user, ChangeUserRole $change): RedirectResponse
    {
        Gate::authorize('updateRole', $user);

        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $change->handle($user, UserRole::from($validated['role']), $request->user());

        return back()->with('status', __('admin.users.role_updated', ['name' => $user->name]));
    }

    public function verifyEmail(Request $request, User $user, MarkUserEmailVerified $verify): RedirectResponse
    {
        Gate::authorize('verifyEmail', $user);

        $verify->handle($user, $request->user());

        return back()->with('status', __('admin.users.email_verified', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user, DeleteUser $delete): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;

        $delete->handle($user, $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('status', __('admin.users.deleted', ['name' => $name]));
    }
}
