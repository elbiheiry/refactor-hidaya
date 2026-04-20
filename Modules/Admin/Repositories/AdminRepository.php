<?php

namespace Modules\Admin\Repositories;

use Modules\Admin\Entities\Admin;
use Modules\Admin\Interfaces\AdminInterface;
use Spatie\Permission\Models\{Role, Permission};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminRepository implements AdminInterface
{
    /**
     * Attempt to authenticate the admin via the guard.
     * Returns: 'success' | 'inactive' | 'failed'
     */
    public function login(string $email, string $password, bool $remember = false): string
    {
        $credentials = ['email' => $email, 'password' => $password];

        if (!Auth::guard('admin')->attempt($credentials, $remember)) {
            return 'failed';
        }

        $admin = Auth::guard('admin')->user();

        if (!$admin->isActive()) {
            Auth::guard('admin')->logout();
            return 'inactive';
        }

        return 'success';
    }

    public function logout(): void
    {
        Auth::guard('admin')->logout();
    }

    public function getAdminsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Admin())->getModel($limit, $start, $search, $column, $order);
    }

    public function findAdminById(int $id)
    {
        return Admin::with('roles')->findOrFail($id);
    }

    public function createAdmin(array $data): void
    {
        $admin = Admin::create(array_merge(
            $data,
            ['password' => Hash::make($data['password'])]
        ));
        if (!empty($data['roles'])) {
            $admin->syncRoles($data['roles']);
        }
    }

    public function updateAdmin(int $id, array $data): void
    {
        $admin = \Modules\Admin\Entities\Admin::findOrFail($id);
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $roles = $data['roles'] ?? null;
        unset($data['roles']);
        $admin->fill($data)->save();
        if ($roles !== null) {
            $admin->syncRoles($roles);
        }
    }

    public function updateAdminStatus(int $id, int $status): void
    {
        $admin = Admin::findOrFail($id);
        $admin->is_active = $status;
        $admin->save();
    }

    public function deleteAdmin(int $id): void
    {
        Admin::findOrFail($id)->delete();
    }

    public function syncAdminRoles(int $adminId, array $roles): void
    {
        Admin::findOrFail($adminId)->syncRoles($roles);
    }

    public function getAdminRoles()
    {
        return Role::where('guard_name', 'admin')->get();
    }

    public function getAdminRolesQuery()
    {
        return Role::where('guard_name', 'admin');
    }

    public function getAllRoles()
    {
        return Role::all();
    }

    public function findRoleById(int $id)
    {
        return Role::with('permissions')->findOrFail($id);
    }

    public function createRole(array $data): void
    {
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'admin']);
        if (!empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        } else {
            $role->syncPermissions([]);
        }
    }

    public function updateRole(int $id, array $data): void
    {
        $role = Role::findOrFail($id);
        $role->name = $data['name'];
        $role->save();
        $role->syncPermissions($data['permissions'] ?? []);
    }

    public function deleteRole(int $id): void
    {
        Role::findOrFail($id)->delete();
    }

    public function getAdminPermissions()
    {
        return Permission::where('guard_name', 'admin')->get();
    }

    public function getAdminPermissionsQuery()
    {
        return Permission::where('guard_name', 'admin');
    }

    public function getAllPermissions()
    {
        return Permission::all();
    }

    public function findPermissionById(int $id)
    {
        return Permission::with('roles')->findOrFail($id);
    }

    public function createPermission(array $data): void
    {
        $permission = Permission::create(['name' => $data['name'], 'guard_name' => 'admin']);
        if (!empty($data['roles'])) {
            $permission->syncRoles($data['roles']);
        } else {
            $permission->syncRoles([]);
        }
    }

    public function updatePermission(int $id, array $data): void
    {
        $permission = Permission::findOrFail($id);
        $permission->name = $data['name'];
        $permission->save();
        $permission->syncRoles($data['roles'] ?? []);
    }

    public function deletePermission(int $id): void
    {
        Permission::findOrFail($id)->delete();
    }

    public function syncPermissions(int $roleId, array $permissions): void
    {
        Role::findOrFail($roleId)->syncPermissions($permissions);
    }

    public function syncPermissionRoles(int $permissionId, array $roles): void
    {
        Permission::findOrFail($permissionId)->syncRoles($roles);
    }
}
