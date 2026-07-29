<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // The administrator is seeded in every environment: an installation with
        // nobody to administer it cannot be administered. The seeder never resets
        // an existing password.
        $this->call(AdminUserSeeder::class);

        // Demonstration data is gated to local and testing: it creates several
        // accounts with a known password.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo data is only seeded in the local and testing environments.');

            return;
        }

        $this->call(DemoDataSeeder::class);
    }
}
