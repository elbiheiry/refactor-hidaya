<?php

namespace Modules\Admin\Interfaces;

interface AdminInterface
{
    // Auth
    public function login(string $email, string $password, bool $remember = false): string;
    public function logout(): void;

    // Admins
    public function getAdminsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findAdminById(int $id);
    public function createAdmin(array $data): void;
    public function updateAdmin(int $id, array $data): void;
    public function updateAdminStatus(int $id, int $status): void;
    public function deleteAdmin(int $id): void;
    public function syncAdminRoles(int $adminId, array $roles): void;

    // Roles
    public function getAdminRoles();
    public function getAdminRolesQuery();
    public function getAllRoles();
    public function findRoleById(int $id);
    public function createRole(array $data): void;
    public function updateRole(int $id, array $data): void;
    public function deleteRole(int $id): void;

    // Permissions
    public function getAdminPermissions();
    public function getAdminPermissionsQuery();
    public function getAllPermissions();
    public function findPermissionById(int $id);
    public function createPermission(array $data): void;
    public function updatePermission(int $id, array $data): void;
    public function deletePermission(int $id): void;
    public function syncPermissions(int $roleId, array $permissions): void;
    public function syncPermissionRoles(int $permissionId, array $roles): void;
}
