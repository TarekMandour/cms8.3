<?php

namespace Tests\Feature;

use App\Contracts\OtpSender;
use App\Models\Device;
use App\Models\Page;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private object $sender;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sender = new class implements OtpSender
        {
            /** @var array<string, string> */
            public array $codes = [];

            public function send(string $identifier, string $code): void
            {
                $this->codes[$identifier] = $code;
            }
        };

        $this->app->instance(OtpSender::class, $this->sender);
    }

    private function verifiedUser(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['phone' => '0100000001', 'phone_verified_at' => now()]);
    }

    public function test_register_then_verify_otp_returns_a_token(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Sara', 'phone' => '0100 000 002'])
            ->assertCreated()
            ->assertJsonPath('data.login', '0100000002');

        $this->postJson('/api/v1/auth/otp/verify', ['login' => '0100000002', 'code' => $this->sender->codes['0100000002']])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Sara')
            ->assertJsonPath('data.user.verified', true)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_unverified_account_cannot_log_in_with_a_password(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertCreated();

        $this->postJson('/api/v1/auth/login', ['login' => 'sara@example.com', 'password' => 'secret123'])
            ->assertForbidden();
    }

    public function test_verified_phone_cannot_be_registered_again(): void
    {
        $this->verifiedUser();

        $this->postJson('/api/v1/auth/register', ['name' => 'X', 'phone' => '0100000001'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_unverified_registration_can_be_retried(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'A', 'phone' => '0100000003'])->assertCreated();
        $this->postJson('/api/v1/auth/register', ['name' => 'B', 'phone' => '0100000003'])->assertCreated();

        $this->assertSame(1, User::where('phone', '0100000003')->count());
        $this->assertSame('B', User::where('phone', '0100000003')->first()->name);
    }

    public function test_password_login_works_and_wrong_password_is_rejected(): void
    {
        $this->verifiedUser(['password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', ['login' => '0100000001', 'password' => 'nope'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['login' => '0100000001', 'password' => 'secret123'])
            ->assertOk()->assertJsonStructure(['data' => ['token', 'user']]);
    }

    public function test_otp_only_user_has_no_password_login(): void
    {
        $this->verifiedUser(['password' => null]);

        $this->postJson('/api/v1/auth/login', ['login' => '0100000001', 'password' => 'anything'])->assertUnauthorized();
    }

    public function test_passwordless_login_with_otp(): void
    {
        $this->verifiedUser();

        $this->postJson('/api/v1/auth/otp/request', ['login' => '0100000001'])->assertOk();
        $this->postJson('/api/v1/auth/otp/verify', ['login' => '0100000001', 'code' => $this->sender->codes['0100000001']])
            ->assertOk()->assertJsonStructure(['data' => ['token']]);
    }

    public function test_otp_request_for_unknown_account_does_not_reveal_it(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['login' => '0199999999'])->assertOk();

        $this->assertSame([], $this->sender->codes);
    }

    public function test_wrong_otp_is_rejected_and_burned_after_too_many_attempts(): void
    {
        $this->verifiedUser();
        $this->postJson('/api/v1/auth/otp/request', ['login' => '0100000001']);
        $code = $this->sender->codes['0100000001'];

        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/v1/auth/otp/verify', ['login' => '0100000001', 'code' => '000000'])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/otp/verify', ['login' => '0100000001', 'code' => $code])->assertStatus(422);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $this->verifiedUser();
        $this->postJson('/api/v1/auth/otp/request', ['login' => '0100000001']);

        $this->travel(10)->minutes();

        $this->postJson('/api/v1/auth/otp/verify', ['login' => '0100000001', 'code' => $this->sender->codes['0100000001']])
            ->assertStatus(422);
    }

    public function test_inactive_account_cannot_sign_in(): void
    {
        $this->verifiedUser(['is_active' => 'suspended', 'password' => 'secret123']);

        $this->postJson('/api/v1/auth/login', ['login' => '0100000001', 'password' => 'secret123'])->assertForbidden();
    }

    public function test_password_can_be_reset_with_an_otp(): void
    {
        $user = $this->verifiedUser(['password' => 'oldpassword']);
        $user->createToken('mobile');

        $this->postJson('/api/v1/auth/password/forgot', ['login' => '0100000001'])->assertOk();
        $this->postJson('/api/v1/auth/password/reset', [
            'login' => '0100000001', 'code' => $this->sender->codes['0100000001'],
            'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/v1/auth/login', ['login' => '0100000001', 'password' => 'newpassword1'])->assertOk();
    }

    public function test_login_code_cannot_be_used_to_reset_a_password(): void
    {
        $this->verifiedUser();
        $this->postJson('/api/v1/auth/otp/request', ['login' => '0100000001']);

        $this->postJson('/api/v1/auth/password/reset', [
            'login' => '0100000001', 'code' => $this->sender->codes['0100000001'],
            'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertStatus(422);
    }

    public function test_protected_routes_need_a_token_and_answer_in_json(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('status', 401);
    }

    public function test_profile_can_be_read_and_updated(): void
    {
        $user = $this->verifiedUser();
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.phone', '0100000001');
        $this->putJson('/api/v1/me', ['name' => 'New Name'])->assertOk();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_password_can_be_set_or_changed(): void
    {
        $user = $this->verifiedUser(['password' => null]);
        $this->actingAs($user, 'sanctum');

        $this->putJson('/api/v1/me/password', ['password' => 'firstpass1', 'password_confirmation' => 'firstpass1'])->assertOk();
        $this->putJson('/api/v1/me/password', ['current_password' => 'wrong', 'password' => 'secondpass1', 'password_confirmation' => 'secondpass1'])->assertStatus(422);
        $this->putJson('/api/v1/me/password', ['current_password' => 'firstpass1', 'password' => 'secondpass1', 'password_confirmation' => 'secondpass1'])->assertOk();
    }

    public function test_account_deletion_requires_the_password_and_removes_the_data(): void
    {
        $user = $this->verifiedUser(['password' => 'secret123']);
        $user->devices()->create(['token' => 'tok']);
        $user->notify(new GeneralNotification('Hi', 'there'));
        $this->actingAs($user, 'sanctum');

        $this->deleteJson('/api/v1/me', ['password' => 'wrong'])->assertStatus(422);
        $this->deleteJson('/api/v1/me', ['password' => 'secret123'])->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(0, Device::count());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_logout_revokes_the_token_and_its_device(): void
    {
        $user = $this->verifiedUser();
        $user->devices()->create(['token' => 'tok']);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout', ['device_token' => 'tok'])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, $user->devices()->count());
    }

    public function test_user_sees_only_their_own_notifications(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser(['phone' => '0100000009']);
        $user->notify(new GeneralNotification('Mine', '<b>body</b>'));
        $other->notify(new GeneralNotification('Theirs', 'x'));
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mine')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.unread', 1);

        $this->postJson('/api/v1/notifications/'.$other->notifications()->first()->id.'/read')->assertNotFound();
        $this->postJson('/api/v1/notifications/'.$user->notifications()->first()->id.'/read')->assertOk();
        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.unread', 0);
    }

    public function test_devices_can_be_registered_and_moved_between_users(): void
    {
        $first = $this->verifiedUser();
        $second = $this->verifiedUser(['phone' => '0100000009']);

        $this->actingAs($first, 'sanctum')->postJson('/api/v1/devices', ['token' => 'tok', 'platform' => 'android'])->assertOk();
        $this->actingAs($second, 'sanctum')->postJson('/api/v1/devices', ['token' => 'tok', 'platform' => 'ios'])->assertOk();

        $this->assertSame(0, $first->devices()->count());
        $this->assertSame(1, $second->devices()->count());

        $this->actingAs($second, 'sanctum')->postJson('/api/v1/devices', ['token' => 't2', 'platform' => 'plan9'])->assertStatus(422);
        $this->actingAs($first, 'sanctum')->deleteJson('/api/v1/devices', ['token' => 'tok'])->assertOk();
        $this->assertSame(1, $second->devices()->count());
    }

    public function test_settings_and_pages_are_public_and_localized(): void
    {
        $this->seed(SettingSeeder::class);
        Page::create(['name' => 'About', 'slug' => 'about', 'type' => 'blank', 'description' => '<p>Hi</p>']);

        $this->getJson('/api/v1/settings', ['Accept-Language' => 'en'])->assertOk()
            ->assertJsonPath('data.name', 'Demo System')->assertJsonPath('data.locales', ['ar', 'en']);
        $this->getJson('/api/v1/settings', ['Accept-Language' => 'ar'])->assertJsonPath('data.name', 'نظام تجريبي');

        $this->getJson('/api/v1/pages')->assertOk()->assertJsonMissingPath('data.0.content');
        $this->getJson('/api/v1/pages/about')->assertOk()->assertJsonPath('data.content', '<p>Hi</p>');
        $this->getJson('/api/v1/pages/missing')->assertNotFound()->assertJsonPath('status', 404);
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/v1/auth/login', ['login' => 'x@example.com', 'password' => 'bad'])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['login' => 'x@example.com', 'password' => 'bad'])->assertStatus(429);
    }
}
