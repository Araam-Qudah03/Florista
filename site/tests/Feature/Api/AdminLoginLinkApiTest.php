<?php

namespace Tests\Feature\Api;

use App\Models\AdminLoginLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminLoginLinkApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_gets_a_one_time_link_that_signs_them_into_the_admin(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/v1/admin/login-link')->assertCreated()
            ->assertJsonPath('expires_in', 60)
            ->assertJsonStructure(['url', 'expires_at', 'expires_in']);

        $url = $response->json('url');
        $this->assertStringNotContainsString($token, $url, 'The API token must never be in the link.');

        $this->freshBrowser();
        $this->get($url)->assertRedirect('/admin');
        $this->assertTrue(auth('web')->check());
        $this->assertSame($owner->id, auth('web')->id());
    }

    public function test_staff_get_403_even_when_calling_the_endpoint_directly(): void
    {
        $staff = User::factory()->staff()->create();
        $token = $staff->createToken('phone')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/admin/login-link')->assertForbidden();
        $this->assertDatabaseCount('admin_login_links', 0);
    }

    public function test_the_endpoint_needs_a_token(): void
    {
        $this->postJson('/api/v1/admin/login-link')->assertUnauthorized();
    }

    public function test_a_used_link_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;
        $url = $this->withToken($token)->postJson('/api/v1/admin/login-link')->json('url');

        $this->freshBrowser();
        $this->get($url)->assertRedirect('/admin');

        $this->freshBrowser();
        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
        $this->assertFalse(auth('web')->check());
    }

    public function test_a_link_opens_a_settings_page_and_nowhere_else(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['settings/loyalty' => '/admin/settings/loyalty', 'guide' => '/admin/guide', 'https://example.com' => '/admin', '../orders' => '/admin'] as $to => $page) {
            ['secret' => $secret] = AdminLoginLink::issueFor($owner);
            $this->freshBrowser();
            $this->get(route('admin.app-login', ['token' => $secret, 'to' => $to]))->assertRedirect($page);
        }
    }

    public function test_a_page_opened_from_the_app_shows_without_the_panels_menu(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['settings/delivery' => true, null => false] as $to => $alone) {
            $this->freshBrowser();
            $this->get(route('admin.app-login', ['token' => AdminLoginLink::issueFor($owner)['secret'], 'to' => $to]));
            $page = $this->get('/admin/settings/delivery')->assertOk();
            $alone ? $page->assertSee('.fi-sidebar,', false) : $page->assertDontSee('.fi-sidebar,', false);
        }
    }

    public function test_an_expired_link_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $secret = str_repeat('a', 64);
        AdminLoginLink::factory()->expired()->for($owner)->create(['token_hash' => AdminLoginLink::hashOf($secret)]);

        $this->freshBrowser();
        $this->get(route('admin.app-login', ['token' => $secret]))->assertRedirect(route('filament.admin.auth.login'));
        $this->assertFalse(auth('web')->check());
    }

    public function test_a_link_expires_sixty_seconds_after_it_is_issued(): void
    {
        Carbon::setTestNow('2026-12-26 12:00:00');
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;
        $url = $this->withToken($token)->postJson('/api/v1/admin/login-link')->json('url');

        Carbon::setTestNow('2026-12-26 12:01:01');
        $this->freshBrowser();
        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
        $this->assertFalse(auth('web')->check());

        Carbon::setTestNow();
    }

    public function test_a_link_for_someone_who_is_no_longer_owner_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;
        $url = $this->withToken($token)->postJson('/api/v1/admin/login-link')->json('url');

        User::factory()->owner()->create();
        $owner->update(['role' => 'staff']);

        $this->freshBrowser();
        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
        $this->assertFalse(auth('web')->check());
    }

    public function test_a_new_link_replaces_the_unused_one(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/admin/login-link')->assertCreated();
        $this->withToken($token)->postJson('/api/v1/admin/login-link')->assertCreated();

        $this->assertDatabaseCount('admin_login_links', 1);
    }

    public function test_the_database_keeps_only_a_hash_of_the_link(): void
    {
        $owner = User::factory()->owner()->create();
        $token = $owner->createToken('phone')->plainTextToken;
        $url = $this->withToken($token)->postJson('/api/v1/admin/login-link')->json('url');
        $secret = basename($url);

        $this->assertDatabaseMissing('admin_login_links', ['token_hash' => $secret]);
        $this->assertDatabaseHas('admin_login_links', ['token_hash' => AdminLoginLink::hashOf($secret)]);
    }

    /** A new browser: no session and no signed-in user. */
    private function freshBrowser(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }
}
