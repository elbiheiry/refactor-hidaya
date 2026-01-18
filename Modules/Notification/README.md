# Notification Module

This module handles all notification-related functionality for the Hidaya application.

## Features

- Push notifications (iOS and Android)
- In-app notifications
- Notification permissions management
- Admin bulk notifications
- Chat notifications
- Firebase Cloud Messaging (FCM) integration
- Apple Push Notification Service (APNS) integration

## Structure

```
Notification/
├── Config/
│   └── config.php
├── Database/
│   └── Migrations/
│       └── 2023_12_14_075211_create_notifications_table.php
├── Entities/
│   └── Notification.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   └── NotificationController.php
│   │   └── Api/
│   │       └── NotificationController.php
│   ├── Middleware/
│   └── Requests/
├── Jobs/
│   └── NotifiactionJob.php
├── Lib/
│   └── PushNotification.php
├── Providers/
│   ├── NotificationServiceProvider.php
│   └── RouteServiceProvider.php
├── Resources/
│   └── views/
│       └── admin/
│           └── notification/
│               ├── create.blade.php
│               └── form.blade.php
├── Routes/
│   ├── api.php
│   └── web.php
└── Tests/
```

## API Endpoints

### Public Routes
- `POST /api/chat-notification` - Send chat notification

### Authenticated Routes
- `POST /api/notification_permissions` - Update notification permissions
- `POST /api/notifications` - Get user notifications
- `POST /api/remove-notification` - Remove notification(s)

### Admin Routes
- `GET /admin/notification` - Notification management page
- `POST /admin/notification/send-notification` - Send bulk notifications
- `POST /admin/notification/subscribe` - Subscribe tokens to topic

## Components

### Entities
- **Notification**: Main notification model

### Services
- **PushNotification**: Handles push notification delivery for iOS and Android

### Jobs
- **NotifiactionJob**: Queue job for sending notifications asynchronously

### Controllers
- **Admin/NotificationController**: Admin interface for sending notifications
- **Api/NotificationController**: API endpoints for notification management

## Usage

### Sending a Notification

```php
use Modules\Notification\Entities\Notification;

Notification::sendNotification(
    $user_id,      // Single ID or array of IDs
    $sender_id,    // Sender user ID
    $type,         // Notification type
    $title,        // Notification title
    $message,      // Notification message
    $data          // Additional data (JSON)
);
```

### Sending Push Notifications

```php
use Modules\Notification\Lib\PushNotification;

// Send to specific users
PushNotification::NotifyAll(
    $users,        // Array of user IDs
    $message,      // ['title' => 'Title', 'description' => 'Message']
    $data,         // Additional data
    $type          // Notification type
);

// Send to all users (Admin)
PushNotification::adminNotifyAll(
    $message,      // ['title' => 'Title', 'description' => 'Message']
    $data,         // Additional data
    $type          // Notification type
);
```

## Migration Notes

This module was created by extracting notification functionality from:
- `app/Models/Notification.php`
- `app/Lib/PushNotification.php`
- `app/Jobs/NotifiactionJob.php`
- `app/Http/Controllers/Admin/NotificationController.php`
- Notification-related methods from `app/Http/Controllers/Api/UserController.php`

All references have been updated to use the new module namespace: `Modules\Notification\`

## Dependencies

- Firebase Admin SDK (for FCM)
- Pushok (for APNS)
- Google Client Library
