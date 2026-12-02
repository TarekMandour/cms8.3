<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiBehaviourTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'me' => ['get', '/api/v1/me'],
            'update me' => ['put', '/api/v1/me'],
            'password' => ['put', '/api/v1/me/password'],
            'delete me' => ['delete', '/api/v1/me'],
            'notifications' => ['get', '/api/v1/notifications'],
            'unread' => ['get', '/api/v1/notifications/unread-count'],
            'read all' => ['post', '/api/v1/notifications/read-all'],
            'read one' => ['post', '/api/v1/notifications/abc/read'],
            'add device' => ['post', '/api/v1/devices'],
            'remove device' => ['delete', '/api/v1/devices'],
            'logout' => ['post', '/api/v1/auth/logout'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_route_rejects_requests_without_a_token(string $method, string $url): void
    {
        $this->json($method, $url)->assertUnauthorized()->assertJsonPath('data', null);
    }

    public function test_token_of_an_account_deactivated_later_stops_working(): void
    {
        $user = User::factory()->create(['phone' => '0100000001', 'phone_verified_at' => now()]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $user->update(['is_active' => 'suspended']);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_validation_errors_use_the_common_shape(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertStatus(422)
            ->assertJsonPath('status', 422)
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'errors' => ['name', 'phone', 'email']]);
    }

    public function test_messages_follow_the_accept_language_header(): void
    {
        $this->getJson('/api/v1/pages/none', ['Accept-Language' => 'ar'])->assertNotFound()->assertJsonPath('message', 'غير موجود');
        $this->getJson('/api/v1/pages/none', ['Accept-Language' => 'en'])->assertNotFound()->assertJsonPath('message', 'Not found');
    }

    public function test_unsupported_language_falls_back_to_the_default_one(): void
    {
        $this->seed(SettingSeeder::class);

        $this->getJson('/api/v1/settings', ['Accept-Language' => 'fr'])->assertJsonPath('data.name', 'نظام تجريبي');
    }

    public function test_a_disabled_language_is_not_served(): void
    {
        $this->seed(SettingSeeder::class);
        Setting::where('key', 'locales')->update(['value' => 'en']);
        Setting::where('key', 'default_locale')->update(['value' => 'en']);

        $this->getJson('/api/v1/settings', ['Accept-Language' => 'ar'])
            ->assertJsonPath('data.name', 'Demo System')
            ->assertJsonPath('data.locales', ['en']);
    }

    public function test_unknown_api_route_answers_with_json(): void
    {
        $this->getJson('/api/v1/nothing-here')->assertNotFound()->assertJsonPath('status', 404);
    }

    public function test_notifications_are_paginated(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 20) as $number) {
            $user->notify(new GeneralNotification("N{$number}", 'x'));
        }

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 20);
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications?page=2')->assertJsonCount(5, 'data');
    }

    public function test_otp_codes_are_hashed_replaced_and_consumed_once(): void
    {
        $first = OtpCode::issue('0100000001');
        $second = OtpCode::issue('0100000001');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $first);
        $this->assertDatabaseCount('otp_codes', 1);
        $this->assertNotSame($second, OtpCode::first()->code);

        if ($first !== $second) {
            $this->assertFalse(OtpCode::check('0100000001', $first));
        }

        $this->assertTrue(OtpCode::check('0100000001', $second));
        $this->assertFalse(OtpCode::check('0100000001', $second));
    }

    public function test_otp_purposes_do_not_mix(): void
    {
        $code = OtpCode::issue('0100000001', OtpCode::PURPOSE_LOGIN);

        $this->assertFalse(OtpCode::check('0100000001', $code, OtpCode::PURPOSE_RESET));
        $this->assertTrue(OtpCode::check('0100000001', $code, OtpCode::PURPOSE_LOGIN));
    }

    public function test_login_identifiers_are_normalized(): void
    {
        $this->assertSame('0100123456', User::normalizeLogin(' 0100-123 456 '));
        $this->assertSame('+201001234567', User::normalizeLogin('+20 (100) 123-4567'));
        $this->assertSame('a@example.com', User::normalizeLogin(' A@Example.COM '));
        $this->assertSame('email', User::loginColumn('a@example.com'));
        $this->assertSame('phone', User::loginColumn('0100123456'));
    }

    public function test_user_can_be_found_by_either_identifier(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com', 'phone' => '0100123456']);

        $this->assertTrue($user->is(User::findByLogin('A@example.com')));
        $this->assertTrue($user->is(User::findByLogin('0100 123 456')));
        $this->assertNull(User::findByLogin('nobody@example.com'));
    }

    public function test_registering_with_both_phone_and_email_replaces_an_unverified_duplicate_of_either(): void
    {
        User::factory()->create(['phone' => '0100000001', 'email' => null, 'email_verified_at' => null, 'phone_verified_at' => null]);
        User::factory()->create(['phone' => null, 'email' => 'a@example.com', 'email_verified_at' => null]);

        $this->postJson('/api/v1/auth/register', ['name' => 'Both', 'phone' => '0100000001', 'email' => 'a@example.com'])->assertCreated();

        $this->assertSame(1, User::count());
        $this->assertSame('Both', User::first()->name);
    }
}
