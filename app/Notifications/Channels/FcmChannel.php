<?php

namespace App\Notifications\Channels;

use App\Notifications\GeneralNotification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/**
 * Sends a push message to every device token of the notifiable.
 *
 * It needs the optional `kreait/laravel-firebase` package; until a project
 * installs it the channel only logs and does nothing.
 */
class FcmChannel
{
    public function send(object $notifiable, GeneralNotification $notification): void
    {
        $tokens = $notifiable->routeNotificationFor('fcm', $notification);

        if (empty($tokens)) {
            return;
        }

        $messaging = Messaging::class;

        if (! interface_exists($messaging)) {
            Log::warning('FCM is enabled but kreait/laravel-firebase is not installed.');

            return;
        }

        $message = CloudMessage::new()
            ->withNotification(Notification::create($notification->title, $notification->plainBody()))
            ->withData(array_filter(['url' => $notification->url]));

        $report = app($messaging)->sendMulticast($message, $tokens);

        if ($report->hasFailures()) {
            $notifiable->devices()->whereIn('token', $report->invalidTokens())->delete();
        }
    }
}
