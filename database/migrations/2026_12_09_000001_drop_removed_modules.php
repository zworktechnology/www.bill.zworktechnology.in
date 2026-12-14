<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The app is now an authentication template only: Branch, Access, Role/Permission
 * (spatie/laravel-permission) and API tokens (laravel/sanctum) were removed.
 * Their tables are dropped on databases that still have them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'role_has_permissions',
            'model_has_roles',
            'model_has_permissions',
            'roles',
            'permissions',
            'personal_access_tokens',
            'accesses',
            'branches',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Intentionally irreversible: the modules and their code no longer exist.
    }
};
