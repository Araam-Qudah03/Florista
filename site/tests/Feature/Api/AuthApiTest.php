<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_a_team_member_gets_a_token_for_the_device(): void
    {
        $user = User::factory()->staff()->create(['email' => 'staff@florista.test']);

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'staff@florista.test', 'password' => 'password', 'device_name' => 'Kitchen tablet'])
            ->assertCreated()
            ->assertJsonPath('user.role', 'staff')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role', 'role_label', 'locale']]);

        $this->assertSame('Kitchen tablet', $user->tokens()->first()->name);

        $this->withToken($response->json('token'))->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'staff@florista.test');
    }

    public function test_wrong_passwords_and_customer_accounts_are_refused(): void
    {
        User::factory()->staff()->create(['email' => 'staff@florista.test']);
        User::factory()->create(['email' => 'nobody@florista.test']);

        $this->postJson('/api/v1/auth/login', ['email' => 'staff@florista.test', 'password' => 'wrong', 'device_name' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@florista.test', 'password' => 'password', 'device_name' => 'x'])
            ->assertUnprocessable();
    }

    public function test_sign_in_is_limited_to_5_tries_a_minute(): void
    {
        User::factory()->staff()->create(['email' => 'staff@florista.test']);

        foreach (range(1, 5) as $try) {
            $this->postJson('/api/v1/auth/login', ['email' => 'staff@florista.test', 'password' => 'wrong', 'device_name' => 'x'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'staff@florista.test', 'password' => 'password', 'device_name' => 'x'])->assertStatus(429);
    }

    public function test_logout_revokes_only_this_device(): void
    {
        $user = User::factory()->staff()->create();
        $phone = $user->createToken('phone')->plainTextToken;
        $user->createToken('tablet');

        $this->withToken($phone)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertSame(['tablet'], $user->tokens()->pluck('name')->all());
    }

    public function test_every_endpoint_needs_a_team_token(): void
    {
        $this->getJson('/api/v1/live')->assertUnauthorized();
        $this->get('/api/v1/live')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/live')->assertForbidden();
    }

    public function test_a_removed_account_loses_its_tokens(): void
    {
        $user = User::factory()->staff()->create();
        $token = $user->createToken('phone')->plainTextToken;

        $user->delete();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_labels_are_arabic_unless_the_app_asks_for_english(): void
    {
        Sanctum::actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/me', ['Accept-Language' => 'ar'])->assertJsonPath('data.role_label', 'المالك');
        $this->getJson('/api/v1/me', ['Accept-Language' => 'en-US'])->assertJsonPath('data.role_label', 'Owner');
    }
}
