<?php

namespace App\Jobs;

use App\Models\Admin;
use App\Models\Broadcast;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

class SendBroadcast implements ShouldQueue
{
    use Queueable;

    public function __construct(public Broadcast $broadcast) {}

    public function handle(): void
    {
        $notification = new GeneralNotification(
            $this->broadcast->title,
            $this->broadcast->body,
            $this->broadcast->channels ?? [],
        );

        $count = 0;

        foreach ($this->audiences() as $query) {
            $query->chunkById(200, function ($recipients) use ($notification, &$count) {
                foreach ($recipients as $recipient) {
                    $recipient->notify($notification);
                    $count++;
                }
            });
        }

        $this->broadcast->update(['recipients_count' => $count, 'sent_at' => now()]);
    }

    /**
     * @return array<int, \Illuminate\Database\Eloquent\Builder<*>>
     */
    private function audiences(): array
    {
        $audience = $this->broadcast->audience;
        $queries = [];

        if (in_array($audience, [Broadcast::AUDIENCE_USERS, Broadcast::AUDIENCE_ALL], true)) {
            $queries[] = User::query()->where('is_active', 'active');
        }

        if (in_array($audience, [Broadcast::AUDIENCE_ADMINS, Broadcast::AUDIENCE_ALL], true)) {
            $queries[] = Admin::query()->where('is_active', 'active');
        }

        $filter = $this->broadcast->audience_filter ?? [];

        if ($audience === Broadcast::AUDIENCE_ADMIN_ROLES) {
            $queries[] = Admin::query()->where('is_active', 'active')->role($filter, 'admin');
        }

        if ($audience === Broadcast::AUDIENCE_ADMIN_PERMISSIONS) {
            $queries[] = $this->adminsWithPermissions($filter);
        }

        return $queries;
    }

    /**
     * Admins holding any of the permissions; `super admin` passes every permission (Gate::before).
     *
     * @param  array<int, string>  $permissions
     * @return Builder<Admin>
     */
    private function adminsWithPermissions(array $permissions)
    {
        return Admin::query()->where('is_active', 'active')->where(function ($query) use ($permissions) {
            $query->role('super admin', 'admin')
                ->orWhereHas('roles.permissions', fn ($q) => $q->whereIn('name', $permissions)->where('guard_name', 'admin'))
                ->orWhereHas('permissions', fn ($q) => $q->whereIn('name', $permissions)->where('guard_name', 'admin'));
        });
    }
}
