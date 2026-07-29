<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ThemePreference;
use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Ensures the platform always has an administrator to sign in as.
 *
 * Unlike DemoDataSeeder this runs in every environment, because an installation
 * with no administrator cannot be administered. Two safeguards keep that from
 * being reckless:
 *
 *  - The password is only ever written when the account is **created**. Re-running
 *    the seeder against an existing installation refreshes the role and the
 *    confirmed address but never resets a password somebody has changed.
 *  - `DEMOCRATIA_ADMIN_PASSWORD` overrides the default, so a real deployment can
 *    provision the account without a well-known password. Outside local and
 *    testing the command says out loud which one it used.
 */
class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    public const EMAIL = 'dev@belodigital.com';

    private const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $password = (string) (env('DEMOCRATIA_ADMIN_PASSWORD') ?: self::DEFAULT_PASSWORD);

        $user = User::firstOrNew(['email' => self::EMAIL]);
        $isNew = ! $user->exists;

        // forceFill throughout: the role is deliberately outside the fillable
        // list so that no form, and no mass assignment, can ever grant it.
        $user->forceFill([
            'name' => $user->name ?? 'Admin',
            'locale' => $user->locale ?? 'en',
            'theme' => $user->theme ?? ThemePreference::System,
            'role' => UserRole::Admin,
            'email_verified_at' => $user->email_verified_at ?? CarbonImmutable::now(),
        ]);

        if ($isNew) {
            $user->forceFill(['password' => Hash::make($password)]);
        }

        $user->save();

        $this->report($isNew, $password);
    }

    private function report(bool $created, string $password): void
    {
        if (! $created) {
            $this->command?->info(sprintf('Administrator %s already exists; password left unchanged.', self::EMAIL));

            return;
        }

        if (app()->environment(['local', 'testing'])) {
            $this->command?->info(sprintf('Administrator %s created.', self::EMAIL));

            return;
        }

        $this->command?->warn(sprintf(
            'Administrator %s created with %s. Change it now.',
            self::EMAIL,
            $password === self::DEFAULT_PASSWORD
                ? 'the default password'
                : 'the password from DEMOCRATIA_ADMIN_PASSWORD',
        ));
    }
}
