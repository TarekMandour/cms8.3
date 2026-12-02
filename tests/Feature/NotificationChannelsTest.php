<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Broadcast;
use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\GeneralNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class NotificationChannelsTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    public function test_broadcast_uses_mail_and_push_only_when_asked_and_enabled(): void
    {
        config(['notifications.mail_enabled' => true, 'notifications.fcm_enabled' => true]);
        Notification::fake();
        $user = User::factory()->create(['email' => 'u@example.com']);
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'T', 'body' => 'B', 'audience' => 'users', 'channels' => ['mail', 'fcm'],
        ])->assertRedirect();

        Notification::assertSentTo($user, GeneralNotification::class, function ($notification, array $channels) {
            return $channels === ['database', 'mail', FcmChannel::class];
        });
    }

    public function test_unknown_channel_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'T', 'body' => 'B', 'audience' => 'users', 'channels' => ['sms'],
        ])->assertSessionHasErrors('channels.0');
    }

    public function test_users_without_an_email_are_skipped_by_the_mail_channel(): void
    {
        config(['notifications.mail_enabled' => true]);
        $user = User::factory()->create(['email' => null, 'phone' => '0100000001']);

        $this->assertSame(['database'], (new GeneralNotification('T', 'B', ['mail']))->via($user));
    }

    public function test_push_channel_does_nothing_without_the_firebase_package_or_tokens(): void
    {
        Log::spy();
        $user = User::factory()->create();
        $notification = new GeneralNotification('T', 'B', ['fcm']);

        (new FcmChannel)->send($user, $notification);
        Log::shouldNotHaveReceived('warning');

        $user->devices()->create(['token' => 'tok']);
        (new FcmChannel)->send($user, $notification);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_notification_text_is_stored_without_html(): void
    {
        $notification = new GeneralNotification('T', '<p>Hello&nbsp;<b>world</b></p>');

        $this->assertSame('Hello world', str_replace("\u{a0}", ' ', $notification->plainBody()));
    }

    public function test_broadcast_can_be_exported_and_deleted(): void
    {
        $admin = $this->createAdmin();
        $broadcast = Broadcast::create([
            'title' => 'Old', 'body' => 'x', 'audience' => 'all', 'channels' => [], 'admin_id' => $admin->id,
        ]);

        $this->actingAs($admin, 'admin')->get('/en/admin/notifications/export')->assertOk()->assertDownload('notifications.xlsx');
        $this->actingAs($admin, 'admin')
            ->get('/en/admin/notifications', $this->ajaxHeaders())
            ->assertOk()->assertJsonPath('data.0.audience_label', 'Everyone');
        $this->actingAs($admin, 'admin')
            ->post('/en/admin/notifications/delete', ['id' => [$broadcast->id]], $this->ajaxHeaders())
            ->assertJson(['message' => 'success']);
        $this->assertDatabaseCount('broadcasts', 0);
    }

    public function test_broadcast_to_everyone_reaches_users_and_admins_but_not_inactive_ones(): void
    {
        $admin = $this->createAdmin();
        $activeUser = User::factory()->create();
        User::factory()->create(['is_active' => 'suspended']);
        $inactiveAdmin = Admin::factory()->create(['is_active' => 'inactive']);

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'T', 'body' => 'B', 'audience' => 'all',
        ])->assertRedirect();

        $this->assertSame(1, $activeUser->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $inactiveAdmin->notifications()->count());
        $this->assertSame(2, Broadcast::first()->recipients_count);
    }
}
