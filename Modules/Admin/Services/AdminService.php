<?php

namespace Modules\Admin\Services;

use Modules\Admin\Interfaces\AdminInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminService
{
    public function __construct(private AdminInterface $repository) {}

    public function login(string $email, string $password, bool $remember = false): string
    {
        return $this->repository->login($email, $password, $remember);
    }

    public function logout(): void
    {
        $this->repository->logout();
    }

    public function getAdminsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getAdminsPaginated($limit, $start, $search, $column, $order);
    }

    public function findAdminById(int $id)
    {
        return $this->repository->findAdminById($id);
    }

    public function createAdmin(array $data, ?UploadedFile $image = null): void
    {
        if ($image) {
            $data['image'] = Storage::put('admins', $image);
        }
        $this->repository->createAdmin($data);
    }

    public function updateAdmin(int $id, array $data, ?UploadedFile $image = null): void
    {
        if ($image) {
            $data['image'] = Storage::put('admins', $image);
        }
        $this->repository->updateAdmin($id, $data);
    }

    public function updateAdminStatus(int $id, int $status): void
    {
        $this->repository->updateAdminStatus($id, $status);
    }

    public function deleteAdmin(int $id): void
    {
        $this->repository->deleteAdmin($id);
    }

    public function syncAdminRoles(int $adminId, array $roles): void
    {
        $this->repository->syncAdminRoles($adminId, $roles);
    }

    public function getAdminRoles()
    {
        return $this->repository->getAdminRoles();
    }

    public function getAdminRolesQuery()
    {
        return $this->repository->getAdminRolesQuery();
    }

    public function getAllRoles()
    {
        return $this->repository->getAllRoles();
    }

    public function findRoleById(int $id)
    {
        return $this->repository->findRoleById($id);
    }

    public function createRole(array $data): void
    {
        $this->repository->createRole($data);
    }

    public function updateRole(int $id, array $data): void
    {
        $this->repository->updateRole($id, $data);
    }

    public function deleteRole(int $id): void
    {
        $this->repository->deleteRole($id);
    }

    public function getAllPermissions()
    {
        return $this->repository->getAllPermissions();
    }

    public function getAdminPermissions()
    {
        return $this->repository->getAdminPermissions();
    }

    public function getAdminPermissionsQuery()
    {
        return $this->repository->getAdminPermissionsQuery();
    }

    public function findPermissionById(int $id)
    {
        return $this->repository->findPermissionById($id);
    }

    public function createPermission(array $data): void
    {
        $this->repository->createPermission($data);
    }

    public function updatePermission(int $id, array $data): void
    {
        $this->repository->updatePermission($id, $data);
    }

    public function deletePermission(int $id): void
    {
        $this->repository->deletePermission($id);
    }

    public function syncPermissions(int $roleId, array $permissions): void
    {
        $this->repository->syncPermissions($roleId, $permissions);
    }

    public function syncPermissionRoles(int $permissionId, array $roles): void
    {
        $this->repository->syncPermissionRoles($permissionId, $roles);
    }
}
