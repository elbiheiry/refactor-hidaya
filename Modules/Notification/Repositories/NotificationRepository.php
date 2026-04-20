<?php

namespace Modules\Notification\Repositories;

use Modules\Notification\Entities\Notification;
use Modules\Notification\Interfaces\NotificationInterface;
use Modules\User\Entities\User;

class NotificationRepository implements NotificationInterface
{
    public function getNotificationsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Notification())->getModel($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return Notification::findOrFail($id);
    }

    public function send(array $data): void
    {
        Notification::sendNotification(
            $data['user_ids'],
            $data['sender_id'],
            $data['type'],
            $data['title'],
            $data['message'],
            $data['json_data'] ?? null
        );
    }

    public function delete(int $id): void
    {
        Notification::findOrFail($id)->delete();
    }

    public function getUserNotifications(int $userId, int $page)
    {
        return Notification::where('user_id', $userId)
            ->orderBy('id', 'desc')
            ->paginate(10);
    }

    public function markAsRead(int $notificationId): void
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->is_read = 1;
            $notification->save();
        }
    }

    public function removeNotification(int $userId, ?int $notificationId): void
    {
        $query = Notification::where('user_id', $userId);
        if ($notificationId) {
            $query->where('id', $notificationId);
        }
        $query->delete();
    }

    public function updatePermissions(int $userId, int $status): object
    {
        $user = User::findOrFail($userId);
        $user->notification_permissions = $status;
        $user->save();
        return $user;
    }

    public function sendChatNotification(int $otherUserId, int $userId): void
    {
        // Handled in service layer
    }
}
