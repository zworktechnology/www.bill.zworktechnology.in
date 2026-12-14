<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds the built-in permissions and creates (or updates) the first administrator as Super Admin, from the SEED_ADMIN_* values in .env.
     * Without SEED_ADMIN_PASSWORD a random password is generated and printed once.
     */
    public function run(): void
    {
        $this->call(AccessSeeder::class);

        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(16);

        $user = User::updateOrCreate(
            ['username' => env('SEED_ADMIN_USERNAME', 'admin')],
            [
                'name' => env('SEED_ADMIN_NAME', 'Administrator'),
                'email' => env('SEED_ADMIN_EMAIL', 'admin@example.test'),
                'mobile' => env('SEED_ADMIN_MOBILE', '9000000000'),
                'password' => $password,
                'active_status' => 0,
                'deleted' => 0,
            ],
        );

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(config('access.super_admin'));

        $this->command?->info(env('SEED_ADMIN_PASSWORD')
            ? "Seeded '{$user->username}' with SEED_ADMIN_PASSWORD from .env."
            : "Seeded '{$user->username}' with password: {$password}");
    }
}
