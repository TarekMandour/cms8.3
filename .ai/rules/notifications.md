---
paths:
  - app/Notifications/**
  - app/Jobs/**
  - app/Models/Broadcast.php
  - app/Models/Device.php
  - app/Models/Concerns/**
  - app/Http/Controllers/Admin/BroadcastsController.php
  - app/Http/Controllers/Admin/InboxController.php
  - config/notifications.php
  - resources/views/admin/notifications/**
  - resources/views/admin/layout/bell.blade.php
---

# Notifications

## Vocabulary (do not mix these up)
- **Notification** = one message in one person's inbox: Laravel's standard `notifications` table (`$user->notify(...)`, `$user->notifications`). Both `Admin` and `User` are `Notifiable`.
- **Broadcast** = a message an admin composes in the dashboard section named "Notifications" (table `broadcasts`, model `Broadcast`, controller `BroadcastsController`; routes/permissions keep the names `admin.notifications.*` / `notifications view|create|delete`). Sending one creates a `Notification` per recipient.
- **Device** = a push token of a user's phone (`devices`, polymorphic `owner`, unique `token`, `platform` android|ios|web). Use the `HasDevices` trait on any notifiable model.

## Channels
| Channel | When | Switch |
| --- | --- | --- |
| Dashboard bell / `database` | **always** | none (core feature) |
| Email (`mail`) | only if the sender ticks it **and** `NOTIFICATIONS_MAIL=true` **and** the recipient has an email | `config('notifications.mail_enabled')` |
| Push (`FcmChannel`) | only if ticked **and** `NOTIFICATIONS_FCM=true` | `config('notifications.fcm_enabled')` |

The checkboxes for mail/push appear in the broadcast form only when enabled. `GeneralNotification::via()` is the single place that decides channels.

## Sending
- Broadcast store -> `SendBroadcast` queued job -> chunks `User`/`Admin` (only `is_active = active`) by audience `users|admins|all|admin_roles|admin_permissions` -> `notify(new GeneralNotification(title, body, channels))`, then stores `recipients_count` and `sent_at`.
- `admin_roles` / `admin_permissions` narrow the admin audience: the chosen names are validated against the `admin` guard (`role_names[]` / `permission_names[]`) and stored in `broadcasts.audience_filter` (JSON). Permission targeting matches permissions held via a role or directly, and always includes `super admin` (it passes every permission through `Gate::before`). Both are admin-only; app users have no roles.
- `GeneralNotification` is queued (`ShouldQueue`): production needs `php artisan queue:work`. Tests use `QUEUE_CONNECTION=sync`.
- The stored notification `data` is plain text (`title`, `body` without HTML, optional `url`); the HTML body is only kept on the `Broadcast`.
- For application events (e.g. "order shipped") write a new `Notification` class modelled on `GeneralNotification`; do not abuse broadcasts.

## Bell
`InboxController` (`admin.inbox.*`, JSON) serves the signed-in admin's own notifications only; `layout/bell.blade.php` polls it every 60 s. Keep it free of permissions (every admin has a bell).

## Firebase (FCM) is installed per project
`FcmChannel` already exists but needs `composer require kreait/laravel-firebase` and `FIREBASE_CREDENTIALS=<service-account.json path>`. Until the package is installed the channel only logs a warning. When installing it: keep `routeNotificationForFcm` (in `HasDevices`) returning all tokens, and keep the cleanup of invalid tokens in the channel.
