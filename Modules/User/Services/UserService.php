<?php

namespace Modules\User\Services;

use Modules\User\Interfaces\UserInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function __construct(private UserInterface $repository) {}

    public function getUsersPaginated(int $limit, int $start, string $search, string $column, string $order, array $filters = [])
    {
        return $this->repository->getUsersPaginated($limit, $start, $search, $column, $order, $filters);
    }

    public function findUserById(int $id)
    {
        return $this->repository->findUserById($id);
    }

    public function updateUser(int $id, array $data, ?UploadedFile $image = null): void
    {
        if ($image) {
            $data['image'] = Storage::put('users', $image);
        }
        $this->repository->updateUser($id, $data);
    }

    public function updateUserStatus(int $id, int $status): void
    {
        $this->repository->updateUserStatus($id, $status);
    }

    public function deleteUser(int $id): void
    {
        $this->repository->deleteUser($id);
    }

    public function exportUsers()
    {
        return $this->repository->exportUsers();
    }

    public function register(array $data): array
    {
        return $this->repository->register($data);
    }

    public function login(string $email, string $password, array $deviceData = []): array
    {
        return $this->repository->login($email, $password, $deviceData);
    }

    public function guestLogin(array $data): array
    {
        return $this->repository->guestLogin($data);
    }

    public function logout(int $userId): void
    {
        $this->repository->logout($userId);
    }

    public function sendOtp(array $data): array
    {
        return $this->repository->sendOtp($data);
    }

    public function verifyOtp(array $data): array
    {
        return $this->repository->verifyOtp($data);
    }

    public function resetPassword(array $data): void
    {
        $this->repository->resetPassword($data);
    }

    public function getProfile(int $userId): object
    {
        return $this->repository->getProfile($userId);
    }

    public function updateProfile(int $userId, array $data, ?UploadedFile $image = null): object
    {
        if ($image) {
            $data['image'] = Storage::put('users', $image);
        }
        return $this->repository->updateProfile($userId, $data);
    }

    public function deleteAccount(int $userId): void
    {
        $this->repository->deleteAccount($userId);
    }

    public function sendFriendRequest(int $fromUserId, int $toUserId): object
    {
        return $this->repository->sendFriendRequest($fromUserId, $toUserId);
    }

    public function acceptFriendRequest(int $requestId, int $userId): void
    {
        $this->repository->acceptFriendRequest($requestId, $userId);
    }

    public function getNotifications(int $userId, int $page)
    {
        return $this->repository->getNotifications($userId, $page);
    }
}
