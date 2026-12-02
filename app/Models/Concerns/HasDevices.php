<?php

namespace App\Models\Concerns;

use App\Models\Device;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\Notification;

/**
 * For models that receive push notifications (users and admins).
 */
trait HasDevices
{
    public function devices(): MorphMany
    {
        return $this->morphMany(Device::class, 'owner');
    }

    /**
     * Routing used by the FCM channel: every device token this owner has.
     *
     * @return array<int, string>
     */
    public function routeNotificationForFcm(?Notification $notification = null): array
    {
        return $this->devices()->pluck('token')->all();
    }
}
