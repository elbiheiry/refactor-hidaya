<?php

namespace Modules\Notification\Interfaces;

interface NotificationInterface
{
    // Admin
    public function getNotificationsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findById(int $id);
    public function send(array $data): void;
    public function delete(int $id): void;

    // API
    public function getUserNotifications(int $userId, int $page);
    public function markAsRead(int $notificationId): void;
    public function removeNotification(int $userId, ?int $notificationId): void;
    public function updatePermissions(int $userId, int $status): object;
    public function sendChatNotification(int $otherUserId, int $userId): void;
}
