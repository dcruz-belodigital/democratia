<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('always seeds an administrator with the documented credentials', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::whereEmail('dev@belodigital.com')->sole();

    expect($admin->role())->toBe(UserRole::Admin)
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

it('seeds the administrator before the demo data', function () {
    Notification::fake();

    $this->seed(DatabaseSeeder::class);

    expect(User::whereEmail('dev@belodigital.com')->sole()->isAdmin())->toBeTrue()
        ->and(User::query()->withRole(UserRole::Admin)->count())->toBe(1)
        ->and(User::count())->toBe(6);
});

it('is safe to seed twice and never resets an existing password', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::whereEmail('dev@belodigital.com')->sole();

    // Somebody changed the password after provisioning.
    $admin->forceFill(['password' => Hash::make('a-much-better-secret')])->save();

    $this->seed(AdminUserSeeder::class);

    $admin->refresh();

    expect(User::whereEmail('dev@belodigital.com')->count())->toBe(1)
        ->and(Hash::check('a-much-better-secret', $admin->password))->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeFalse()
        ->and($admin->isAdmin())->toBeTrue();
});

it('restores the admin role if it was removed', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::whereEmail('dev@belodigital.com')->sole();
    $admin->forceFill(['role' => UserRole::Member])->save();

    $this->seed(AdminUserSeeder::class);

    expect($admin->fresh()->isAdmin())->toBeTrue();
});

it('leaves the demo accounts as members', function () {
    Notification::fake();

    $this->seed(DatabaseSeeder::class);

    $members = User::query()->withRole(UserRole::Member)->pluck('email')->all();

    expect($members)->toHaveCount(5)
        ->and($members)->not->toContain('dev@belodigital.com');
});

it('lets the seeded administrator reach the administration area', function () {
    $this->seed(AdminUserSeeder::class);

    $admin = User::whereEmail('dev@belodigital.com')->sole();

    $this->actingAs($admin)->get(route('admin.index'))->assertSuccessful();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertSuccessful();
});
