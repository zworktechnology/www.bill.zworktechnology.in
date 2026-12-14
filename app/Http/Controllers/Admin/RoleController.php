<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AuthLogger;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller implements HasMiddleware
{
    public function __construct(private readonly AuthLogger $log) {}

    public static function middleware(): array
    {
        return [
            new Middleware('permission:roles.view', only: ['index']),
            new Middleware('permission:roles.create', only: ['create', 'store']),
            new Middleware('permission:roles.update', only: ['edit', 'update']),
            new Middleware('permission:roles.delete', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['permissions', 'users'])->orderBy('name')->get(),
            'totalPermissions' => Permission::count(),
            'superAdmin' => config('access.super_admin'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Role);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions']);
        $this->log->record('role.created', $request->user(), ['role' => $role->name, 'permissions' => count($data['permissions'])]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} created.");
    }

    public function edit(Request $request, Role $role): View|RedirectResponse
    {
        if ($this->isLocked($role)) {
            return redirect()->route('admin.roles.index')->with('warning', "The {$role->name} role always has every permission and can't be edited.");
        }

        return $this->form($request, $role);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($this->isLocked($role)) {
            return redirect()->route('admin.roles.index')->with('warning', "The {$role->name} role can't be edited.");
        }

        $data = $this->validated($request, $role);

        // Permissions the editor may not touch stay exactly as they were.
        $grantable = $this->grantable($request->user());
        $kept = $role->permissions->pluck('name')->reject(fn ($p) => $grantable->contains($p));
        $final = $kept->merge($data['permissions'])->unique()->values()->all();

        $before = $role->permissions->pluck('name')->sort()->values()->all();
        $role->update(['name' => $data['name']]);
        $role->syncPermissions($final);

        $this->log->record('role.updated', $request->user(), [
            'role' => $role->name,
            'added' => array_values(array_diff($final, $before)),
            'removed' => array_values(array_diff($before, $final)),
        ]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} updated.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($this->isLocked($role)) {
            return redirect()->route('admin.roles.index')->with('warning', "The {$role->name} role can't be deleted.");
        }

        if (($users = $role->users()->count()) > 0) {
            return redirect()->route('admin.roles.index')
                ->with('warning', "Role {$role->name} is assigned to {$users} ".str('user')->plural($users).'. Remove it from them first.');
        }

        $role->delete();
        $this->log->record('role.deleted', $request->user(), ['role' => $role->name]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} deleted.");
    }

    private function form(Request $request, Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'groups' => Access::group(Permission::orderBy('name')->get()),
            'selected' => old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []),
            'grantable' => $this->grantable($request->user()),
        ]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $request->merge(['name' => preg_replace('/\s+/', ' ', trim((string) $request->input('name')))]);
        $grantable = $this->grantable($request->user());

        return $request->validate([
            'name' => [
                'required', 'string', 'min:2', 'max:60', "regex:/^[\pL\pN][\pL\pN .&_-]*$/u",
                Rule::notIn([config('access.super_admin')]),
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role?->id),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($grantable->all())],
        ], [
            'name.regex' => 'Use letters, numbers, spaces, dots, dashes, & or underscores.',
            'name.not_in' => 'This name is reserved.',
            'permissions.*.in' => 'You can only grant permissions you have yourself.',
        ]) + ['permissions' => []];
    }

    /** A Super Admin may grant anything; everyone else only what they hold themselves. */
    private function grantable(User $user): Collection
    {
        return $user->hasRole(config('access.super_admin'))
            ? Permission::pluck('name')
            : $user->getAllPermissions()->pluck('name');
    }

    private function isLocked(Role $role): bool
    {
        return $role->name === config('access.super_admin');
    }
}
