<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Broadcast;
use App\Models\Device;
use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\GeneralNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    private function send(array $data = []): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', $data + [
            'title' => 'Hello', 'body' => '<p>World</p>', 'audience' => 'users',
        ])->assertRedirect();
    }

    public function test_broadcast_reaches_the_dashboard_bell_of_every_active_user(): void
    {
        $users = User::factory()->count(2)->create();
        User::factory()->create(['is_active' => 'inactive']);

        $this->send();

        $this->assertSame(2, Broadcast::first()->recipients_count);
        $this->assertNotNull(Broadcast::first()->sent_at);
        $this->assertCount(1, $users[0]->fresh()->notifications);
        $this->assertSame('World', $users[0]->notifications->first()->data['body']);
    }

    public function test_broadcast_can_target_admins(): void
    {
        $other = Admin::factory()->create();
        $this->send(['audience' => 'admins']);

        $this->assertSame(1, $other->notifications()->count());
    }

    public function test_invalid_audience_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'x', 'body' => 'y', 'audience' => 'nobody',
        ])->assertSessionHasErrors('audience');
    }

    public function test_optional_channels_are_used_only_when_enabled(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);
        $notification = new GeneralNotification('T', 'B', ['mail', 'fcm']);

        $this->assertSame(['database'], $notification->via($user));

        config(['notifications.mail_enabled' => true, 'notifications.fcm_enabled' => true]);

        $this->assertSame(['database', 'mail', FcmChannel::class], $notification->via($user));
        $this->assertInstanceOf(MailMessage::class, $notification->toMail($user));
        $this->assertSame(['database'], (new GeneralNotification('T', 'B'))->via($user));
    }

    public function test_devices_are_routed_to_the_fcm_channel(): void
    {
        $user = User::factory()->create();
        Device::create(['owner_id' => $user->id, 'owner_type' => $user->getMorphClass(), 'token' => 'tok-1']);
        $user->devices()->create(['token' => 'tok-2']);

        $this->assertSame(['tok-1', 'tok-2'], $user->routeNotificationFor('fcm'));
    }

    public function test_bell_lists_and_marks_own_notifications_as_read(): void
    {
        $admin = $this->createAdmin();
        Notification::send($admin, new GeneralNotification('Hi', '<b>there</b>'));
        $other = Admin::factory()->create();
        $other->notify(new GeneralNotification('Private', 'x'));

        $feed = $this->actingAs($admin, 'admin')->getJson('/en/admin/inbox')->assertOk();
        $feed->assertJsonPath('unread', 1)->assertJsonCount(1, 'items')->assertJsonPath('items.0.body', 'there');

        $id = $admin->notifications()->first()->id;
        $this->actingAs($admin, 'admin')->postJson('/en/admin/inbox/read/'.$other->notifications()->first()->id)->assertOk();
        $this->assertSame(1, $other->unreadNotifications()->count());

        $this->actingAs($admin, 'admin')->postJson('/en/admin/inbox/read/'.$id)->assertOk();
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_read_all_marks_everything_read(): void
    {
        $admin = $this->createAdmin();
        Notification::send($admin, new GeneralNotification('A', 'a'));
        Notification::send($admin, new GeneralNotification('B', 'b'));

        $this->actingAs($admin, 'admin')->postJson('/en/admin/inbox/read-all')->assertOk();

        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_bell_requires_an_admin_session(): void
    {
        $this->getJson('/en/admin/inbox')->assertRedirect();
    }
}
