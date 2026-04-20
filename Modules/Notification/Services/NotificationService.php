<?php

namespace Modules\Notification\Services;

use Modules\Notification\Interfaces\NotificationInterface;

class NotificationService
{
    public function __construct(private NotificationInterface $repository) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getNotificationsPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function send(array $data): void
    {
        $this->repository->send($data);
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    public function getUserNotifications(int $userId, int $page)
    {
        return $this->repository->getUserNotifications($userId, $page);
    }

    public function markAsRead(int $notificationId): void
    {
        $this->repository->markAsRead($notificationId);
    }

    public function removeNotification(int $userId, ?int $notificationId = null): void
    {
        $this->repository->removeNotification($userId, $notificationId);
    }

    public function updatePermissions(int $userId, int $status): object
    {
        return $this->repository->updatePermissions($userId, $status);
    }

    public function sendChatNotification(int $otherUserId, int $userId): void
    {
        $this->repository->sendChatNotification($otherUserId, $userId);
    }
}
