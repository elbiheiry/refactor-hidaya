<?php

namespace Modules\Notification\Services;

use Modules\Notification\Interfaces\NotificationInterface;

class NotificationService
{
    public function __construct(private NotificationInterface $repository) {}

    public function getPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): void
    {
        $this->repository->create($data);
    }

    public function update(int $id, array $data): void
    {
        $this->repository->update($id, $data);
    }

    public function updateStatus(int $id, int $status): void
    {
        $this->repository->updateStatus($id, $status);
    }

    public function delete(int $id): void
    {
        $this->repository->delete($id);
    }

    public function getUserNotifications(int $userId, int $page)
    {
        return $this->repository->getUserNotifications($userId, $page);
    }

    public function markAsRead(int $notificationId, int $userId): void
    {
        $this->repository->markAsRead($notificationId, $userId);
    }

    public function removeNotification(int $notificationId, int $userId): void
    {
        $this->repository->removeNotification($notificationId, $userId);
    }

    public function updatePermissions(int $userId, array $permissions): void
    {
        $this->repository->updatePermissions($userId, $permissions);
    }

    public function sendChatNotification(array $data): void
    {
        $this->repository->sendChatNotification($data);
    }
}
