<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreRoleRequest;
use App\Http\Requests\Superadmin\UpdateRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): Response
    {
        $coreRoles = UserRole::values();
        $pivotTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        $userCounts = DB::table($pivotTable)
            ->selectRaw('role_id, COUNT(*) as total')
            ->where('model_type', User::class)
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => UserRole::tryFrom($role->name)?->label()
                    ?? str($role->name)->replace(['_', '-'], ' ')->title()->toString(),
                'is_core' => in_array($role->name, $coreRoles, true),
                'users_count' => (int) ($userCounts->get($role->id) ?? 0),
                'permissions' => $role->permissions->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();

        $permissions = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
            ])
            ->values()
            ->all();

        return Inertia::render('Superadmin/Roles/Index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => $request->validated('name'),
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($request->validated('permissions', []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('superadmin.roles.index')
            ->with('success', "Role \"{$role->name}\" berhasil ditambahkan.");
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $isCore = in_array($role->name, UserRole::values(), true);
        $newName = $request->validated('name');

        if ($isCore && $newName !== $role->name) {
            return redirect()->route('superadmin.roles.index')
                ->with('error', 'Nama role inti sistem tidak dapat diubah.');
        }

        if (! $isCore) {
            $role->update(['name' => $newName]);
        }

        if ($role->name === UserRole::Superadmin->value) {
            $role->syncPermissions(Permission::query()->pluck('name')->all());
        } else {
            $role->syncPermissions($request->validated('permissions', []));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('superadmin.roles.index')
            ->with('success', "Hak akses role \"{$role->name}\" berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, UserRole::values(), true)) {
            return redirect()->route('superadmin.roles.index')
                ->with('error', 'Role inti sistem tidak dapat dihapus.');
        }

        $pivotTable = config('permission.table_names.model_has_roles', 'model_has_roles');
        if (DB::table($pivotTable)->where('role_id', $role->id)->exists()) {
            return redirect()->route('superadmin.roles.index')
                ->with('error', 'Role tidak dapat dihapus karena masih digunakan oleh pengguna.');
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('superadmin.roles.index')
            ->with('success', 'Role berhasil dihapus.');
    }
}
