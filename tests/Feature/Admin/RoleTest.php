<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RoleTest extends AdminTestCase
{
    public function test_create_role_with_permissions(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get('/admin/roles/create')->assertOk()->assertSee('Branches')->assertSee('branches.view');

        $this->actingAs($admin)->post('/admin/roles', ['name' => 'Branch Manager', 'permissions' => ['branches.view', 'branches.update']])
            ->assertRedirect('/admin/roles');

        $role = Role::findByName('Branch Manager');
        $this->assertEqualsCanonicalizing(['branches.view', 'branches.update'], $role->permissions->pluck('name')->all());

        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user)->get('/admin/branches')->assertOk();
        $this->actingAs($user)->get('/admin/branches/create')->assertForbidden();
    }

    public function test_super_admin_role_is_locked(): void
    {
        $admin = $this->superAdmin();
        $role = Role::findByName(config('access.super_admin'));

        $this->actingAs($admin)->get("/admin/roles/{$role->id}/edit")->assertRedirect('/admin/roles');
        $this->actingAs($admin)->put("/admin/roles/{$role->id}", ['name' => 'Hacked'])->assertSessionHas('warning');
        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertSessionHas('warning');
        $this->actingAs($admin)->post('/admin/roles', ['name' => config('access.super_admin')])->assertSessionHasErrors('name');

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => config('access.super_admin')]);
    }

    public function test_cannot_delete_a_role_that_is_in_use(): void
    {
        $admin = $this->superAdmin();
        $role = Role::create(['name' => 'Clerk', 'guard_name' => 'web']);
        $user = User::factory()->create()->assignRole($role);

        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertSessionHas('warning');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);

        $user->removeRole($role);
        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_editors_cannot_grant_permissions_they_do_not_have(): void
    {
        $editor = $this->userWith('roles.view', 'roles.update', 'branches.view');
        $editorRole = $editor->roles->first();

        // Trying to give their own role full power is rejected.
        $this->actingAs($editor)->put("/admin/roles/{$editorRole->id}", [
            'name' => $editorRole->name, 'permissions' => ['roles.view', 'roles.update', 'branches.view', 'permissions.delete'],
        ])->assertSessionHasErrors('permissions.3');
        $this->assertFalse($editor->fresh()->can('permissions.delete'));

        // Permissions the editor doesn't hold are kept untouched on other roles.
        $other = Role::create(['name' => 'Auditor', 'guard_name' => 'web'])->syncPermissions(['permissions.view', 'branches.view']);
        $this->actingAs($editor)->put("/admin/roles/{$other->id}", ['name' => 'Auditor', 'permissions' => []])->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(['permissions.view'], $other->fresh()->permissions->pluck('name')->all());
    }

    public function test_role_pages_need_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/roles')->assertForbidden();
        $this->actingAs($this->userWith('roles.view'))->get('/admin/roles/create')->assertForbidden();
    }
}
