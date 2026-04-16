<?php

namespace Modules\User\Interfaces;

interface UserInterface
{
    // Admin
    public function getUsersPaginated(int $limit, int $start, string $search, string $column, string $order, array $filters);
    public function findUserById(int $id);
    public function updateUser(int $id, array $data): void;
    public function updateUserStatus(int $id, int $status): void;
    public function deleteUser(int $id): void;
    public function exportUsers();

    // API — Authentication
    public function register(array $data): array;
    public function login(string $email, string $password, array $deviceData): array;
    public function guestLogin(array $data): array;
    public function logout(int $userId): void;
    public function sendOtp(array $data): array;
    public function verifyOtp(array $data): array;
    public function resetPassword(array $data): void;

    // API — Profile
    public function getProfile(int $userId): object;
    public function updateProfile(int $userId, array $data): object;
    public function deleteAccount(int $userId): void;

    // API — Social
    public function sendFriendRequest(int $fromUserId, int $toUserId): object;
    public function acceptFriendRequest(int $requestId, int $userId): void;
    public function getNotifications(int $userId, int $page);
}
