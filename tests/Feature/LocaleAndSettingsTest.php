<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class LocaleAndSettingsTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    private function setLocales(string $locales, string $default): void
    {
        Setting::create(['type' => 'language', 'key' => 'locales', 'value' => $locales]);
        Setting::create(['type' => 'language', 'key' => 'default_locale', 'value' => $default]);
    }

    public function test_url_without_a_prefix_redirects_to_the_default_language(): void
    {
        $this->setLocales('ar,en', 'ar');

        $this->get('/admin/login')->assertRedirect('/ar/admin/login');
    }

    public function test_enabled_language_in_the_url_sets_the_locale(): void
    {
        $this->setLocales('ar,en', 'ar');

        $this->get('/en/admin/login')->assertOk();
        $this->assertSame('en', app()->getLocale());

        $this->get('/ar/admin/login')->assertOk();
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_disabled_language_redirects_to_the_default_language_keeping_the_path(): void
    {
        $this->setLocales('ar', 'ar');

        $this->get('/en/admin/login')->assertRedirect('/ar/admin/login');
        $this->get('/ar/admin/login')->assertOk();
        $this->assertSame('ar', app()->getLocale());
    }

    public function test_language_menu_is_hidden_with_a_single_language(): void
    {
        $this->setLocales('en', 'en');
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->get('/en/admin/dashboard')->assertOk()
            ->assertDontSee(__('lang.arabic'));
    }

    public function test_language_menu_is_shown_with_two_languages(): void
    {
        $this->setLocales('ar,en', 'en');
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->get('/en/admin/dashboard')->assertOk()
            ->assertSee(__('lang.arabic'));
    }

    public function test_settings_change_is_visible_immediately(): void
    {
        Setting::create(['type' => 'general', 'key' => 'name_en', 'value' => 'First']);
        $this->assertSame('First', setting('name_en'));

        Setting::where('key', 'name_en')->first()->update(['value' => 'Second']);

        $this->assertSame('Second', setting('name_en'));
    }

    public function test_languages_can_be_changed_from_the_settings_screen(): void
    {
        $this->setLocales('ar,en', 'ar');
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/settings/update', [
            'data' => ['locales' => ['en'], 'default_locale' => 'en'],
        ])->assertRedirect();

        $this->assertSame(['en'], supportedLocales());
        $this->assertSame('en', defaultLocale());
    }

    public function test_default_language_must_be_one_of_the_enabled_languages(): void
    {
        $this->setLocales('ar,en', 'ar');
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/settings/update', [
            'data' => ['locales' => ['en'], 'default_locale' => 'ar'],
        ])->assertSessionHasErrors('data.default_locale');

        $this->assertSame(['ar', 'en'], supportedLocales());
    }
}
