<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class PermissionTest extends AdminTestCase
{
    public function test_lists_permissions_grouped_by_module(): void
    {
        $this->actingAs($this->superAdmin())->get('/admin/permissions')
            ->assertOk()->assertSee('Branches')->assertSee('roles.update')->assertSee('Add permission');
    }

    public function test_add_and_delete_a_custom_permission(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post('/admin/permissions', ['module' => ' Reports ', 'action' => 'Export Data'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('permissions', ['name' => 'reports.export_data']);

        $this->actingAs($admin)->post('/admin/permissions', ['module' => 'reports', 'action' => 'export_data'])
            ->assertSessionHasErrorsIn('permission', ['name']);
        $this->actingAs($admin)->post('/admin/permissions', ['module' => '9bad', 'action' => 'x!'])
            ->assertSessionHasErrorsIn('permission', ['module', 'action']);

        $permission = Permission::findByName('reports.export_data');
        $this->actingAs($admin)->delete("/admin/permissions/{$permission->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('permissions', ['name' => 'reports.export_data']);
    }

    public function test_built_in_permissions_cannot_be_deleted(): void
    {
        $permission = Permission::findByName('branches.view');

        $this->actingAs($this->superAdmin())->delete("/admin/permissions/{$permission->id}")->assertSessionHas('warning');
        $this->assertDatabaseHas('permissions', ['name' => 'branches.view']);
    }

    public function test_sidebar_only_shows_allowed_modules(): void
    {
        $this->actingAs($this->userWith('branches.view'))->get('/home')
            ->assertSee('Administration')->assertSee('Branches')->assertDontSee('href="'.route('admin.roles.index').'"', false);

        $this->actingAs(User::factory()->create())->get('/home')->assertDontSee('Administration');
        $this->actingAs($this->userWith('branches.view'))->get('/admin/permissions')->assertForbidden();
    }
}
