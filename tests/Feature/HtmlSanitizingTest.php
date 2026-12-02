<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\Page;
use App\Models\User;
use App\Support\Html;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAdmin;
use Tests\TestCase;

class HtmlSanitizingTest extends TestCase
{
    use ActsAsAdmin, RefreshDatabase;

    public function test_scripts_handlers_and_unsafe_urls_are_removed(): void
    {
        $dirty = '<p onclick="x()">Hi <b>there</b></p><script>alert(1)</script>'
            .'<a href="javascript:alert(1)">bad</a><a href="https://example.com">ok</a>'
            .'<img src="x" onerror="alert(1)"><iframe src="https://evil.test"></iframe>';

        $clean = Html::clean($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringContainsString('<b>there</b>', $clean);
        $this->assertStringContainsString('href="https://example.com"', $clean);
    }

    public function test_normal_formatting_and_empty_values_survive(): void
    {
        $html = '<h2>Title</h2><ul><li>One</li></ul><table><tbody><tr><td>Cell</td></tr></tbody></table>';

        $this->assertSame($html, Html::clean($html));
        $this->assertNull(Html::clean(null));
        $this->assertSame('', Html::clean(''));
    }

    public function test_page_content_is_cleaned_when_saved_from_the_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->post('/en/admin/pages/store', [
            'name' => 'About', 'slug' => 'about', 'type' => 'blank',
            'description' => '<p>Safe</p><script>steal()</script>',
        ])->assertRedirect();

        $this->assertSame('<p>Safe</p>', Page::first()->description);
        $this->getJson('/api/v1/pages/about')->assertJsonPath('data.content', '<p>Safe</p>');
    }

    public function test_broadcast_body_is_cleaned_before_it_reaches_users(): void
    {
        $admin = $this->createAdmin();
        $user = User::factory()->create();

        $this->actingAs($admin, 'admin')->post('/en/admin/notifications/store', [
            'title' => 'T', 'body' => '<p>Hello</p><img src=x onerror=alert(1)>', 'audience' => 'users',
        ])->assertRedirect();

        $body = $user->notifications()->first()->data['body'];

        $this->assertSame('Hello', $body);
        $this->assertStringNotContainsString('onerror', Broadcast::first()->body);
    }
}
