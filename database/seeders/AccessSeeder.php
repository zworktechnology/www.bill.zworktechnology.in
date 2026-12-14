<?php

namespace Database\Seeders;

use App\Support\Access;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Creates the built-in permissions (config/access.php) and the Super Admin role. Safe to re-run. */
class AccessSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Access::systemPermissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findOrCreate(config('access.super_admin'), 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
