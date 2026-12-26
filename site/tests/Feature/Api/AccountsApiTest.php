<?php

namespace Tests\Feature\Api;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\ChangeLog;
use App\Models\DeviceToken;
use App\Models\User;
use App\Shop\AdminLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountsApiTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'a-long-new-password';

    private User $admin;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->owner()->create(['email' => 'admin@florista.test']);
        $this->token = $this->admin->createToken('phone', ['ops'])->plainTextToken;
    }

    public function test_the_admin_panel_needs_the_password_again_and_locks_after_ten_idle_minutes(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/admin/accounts')->assertStatus(423);
        $this->postJson('/api/v1/admin/unlock', ['email' => $this->admin->email, 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/v1/admin/unlock', ['email' => 'other@florista.test', 'password' => 'password'])->assertUnprocessable();

        $this->unlock();
        $this->getJson('/api/v1/admin/accounts')->assertOk()->assertJsonCount(11, 'permissions');

        $this->travel(9)->minutes();
        $this->getJson('/api/v1/admin/accounts')->assertOk();
        $this->travel(9)->minutes();
        $this->getJson('/api/v1/admin/accounts')->assertOk();
        $this->travel(11)->minutes();
        $this->getJson('/api/v1/admin/accounts')->assertStatus(423);
    }

    public function test_the_unlock_belongs_to_one_phone_and_can_be_closed(): void
    {
        $this->unlock();
        $other = $this->admin->createToken('other phone', ['ops'])->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/admin/accounts')->assertStatus(423);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->deleteJson('/api/v1/admin/unlock')->assertNoContent();
        $this->getJson('/api/v1/admin/accounts')->assertStatus(423);
    }

    public function test_unlock_attempts_are_limited(): void
    {
        $this->withToken($this->token);
        for ($n = 0; $n < 5; $n++) {
            $this->postJson('/api/v1/admin/unlock', ['email' => $this->admin->email, 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/v1/admin/unlock', ['email' => $this->admin->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_a_new_account_starts_with_nothing_and_gets_what_is_switched_on(): void
    {
        $this->unlock();
        $this->postJson('/api/v1/admin/accounts', ['name' => 'Sara', 'email' => 'Sara@florista.test', 'role' => 'staff', 'password' => 'short'])->assertUnprocessable();

        $id = $this->postJson('/api/v1/admin/accounts', ['name' => 'Sara', 'email' => 'Sara@florista.test', 'role' => 'staff', 'password' => self::NEW_PASSWORD])
            ->assertCreated()->assertJsonPath('data.permissions', [])->assertJsonPath('data.email', 'sara@florista.test')->json('data.id');

        // Changing prices needs seeing the products
        $this->putJson("/api/v1/admin/accounts/{$id}", ['name' => 'Sara', 'email' => 'sara@florista.test', 'role' => 'staff', 'permissions' => ['products.price']])
            ->assertOk()->assertJsonPath('data.permissions', ['products.view', 'products.price']);
        $this->putJson("/api/v1/admin/accounts/{$id}", ['name' => 'Sara', 'email' => 'sara@florista.test', 'role' => 'staff', 'permissions' => ['everything']])->assertUnprocessable();

        $this->assertTrue(User::find($id)->allows(Permission::ProductsPrice));
        $this->assertFalse(User::find($id)->allows(Permission::ProductsStock));
    }

    public function test_staff_cannot_promote_themselves_in_any_way(): void
    {
        $staff = User::factory()->allowedTo(...Permission::cases())->create();
        $this->withToken($staff->createToken('phone', ['ops'])->plainTextToken);

        $this->postJson('/api/v1/admin/unlock', ['email' => $staff->email, 'password' => 'password'])->assertForbidden();
        $this->getJson('/api/v1/admin/accounts')->assertForbidden();
        $this->postJson('/api/v1/admin/accounts', ['name' => 'x', 'email' => 'x@florista.test', 'role' => 'owner', 'password' => self::NEW_PASSWORD])->assertForbidden();
        $this->putJson("/api/v1/admin/accounts/{$staff->id}", ['name' => 'x', 'email' => $staff->email, 'role' => 'owner'])->assertForbidden();
        $this->postJson("/api/v1/admin/accounts/{$this->admin->id}/disable")->assertForbidden();

        $this->assertSame(UserRole::Staff, $staff->fresh()->role);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_the_last_admin_cannot_be_disabled_downgraded_or_removed(): void
    {
        $this->unlock();
        $me = ['name' => 'Admin', 'email' => $this->admin->email, 'role' => 'staff'];
        $this->putJson("/api/v1/admin/accounts/{$this->admin->id}", $me)->assertUnprocessable();
        $this->postJson("/api/v1/admin/accounts/{$this->admin->id}/disable")->assertUnprocessable();

        // Nor from anywhere else: the model itself refuses
        foreach ([fn (User $user) => $user->update(['role' => 'staff']), fn (User $user) => $user->forceFill(['disabled_at' => now()])->save(), fn (User $user) => $user->delete()] as $attempt) {
            try {
                $attempt($this->admin->fresh());
                $this->fail('The last admin was removed.');
            } catch (ValidationException) {
                $this->assertTrue($this->admin->fresh()->isOwner());
            }
        }

        // A disabled admin does not count as another one
        User::factory()->owner()->disabled()->create();
        $this->assertTrue($this->admin->fresh()->isLastOwner());

        $second = User::factory()->owner()->create();
        $this->postJson("/api/v1/admin/accounts/{$second->id}/disable")->assertOk()->assertJsonPath('data.disabled', true);
    }

    public function test_a_disabled_account_is_signed_out_and_gets_no_more_pushes(): void
    {
        $staff = User::factory()->staff()->create();
        $staffToken = $staff->createToken('phone', ['ops'])->plainTextToken;
        DeviceToken::factory()->for($staff)->create();

        $this->unlock();
        $this->postJson("/api/v1/admin/accounts/{$staff->id}/disable")->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $staff->id]);
        $this->assertDatabaseMissing('device_tokens', ['user_id' => $staff->id]);

        $this->app['auth']->forgetGuards();
        $this->withToken($staffToken)->getJson('/api/v1/live')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $staff->email, 'password' => 'password', 'device_name' => 'phone'])->assertUnprocessable();
        $this->actingAs($staff->fresh(), 'web')->get(route('ops.board'))->assertForbidden();
        $this->actingAs($staff->fresh(), 'web')->get('/admin')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($this->token)->postJson("/api/v1/admin/accounts/{$staff->id}/enable")->assertOk()->assertJsonPath('data.disabled', false);
    }

    public function test_a_password_reset_signs_the_account_out_and_is_logged_without_the_password(): void
    {
        $staff = User::factory()->staff()->create();
        $staff->createToken('phone', ['ops']);

        $this->unlock();
        $this->putJson("/api/v1/admin/accounts/{$staff->id}/password", ['password' => 'elevenchars'])->assertUnprocessable();
        $answer = $this->putJson("/api/v1/admin/accounts/{$staff->id}/password", ['password' => self::NEW_PASSWORD])->assertOk();

        $this->assertStringNotContainsString(self::NEW_PASSWORD, $answer->getContent());
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $staff->fresh()->password));
        $this->assertSame(0, $staff->tokens()->count());

        $logged = ChangeLog::all()->toJson();
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $logged);
        $this->assertStringNotContainsString($staff->fresh()->password, $logged);
        $this->assertStringNotContainsString('$2y$', $logged);

        $this->getJson('/api/v1/admin/changes')->assertOk()
            ->assertJsonPath('data.0.by', $this->admin->name)
            ->assertJsonPath('data.0.subject', 'user')
            ->assertJsonPath('data.0.changes.password', [null, 'changed']);
    }

    public function test_the_admin_command_asks_for_a_long_password_and_never_prints_it(): void
    {
        $this->artisan('shop:admin', ['email' => 'boss@florista.test'])
            ->expectsQuestion('Name', 'Boss')
            ->expectsQuestion('Password (hidden, at least 12 characters)', 'short')
            ->expectsQuestion('The same password again', 'short')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'boss@florista.test']);

        $this->artisan('shop:admin', ['email' => 'boss@florista.test'])
            ->expectsQuestion('Name', 'Boss')
            ->expectsQuestion('Password (hidden, at least 12 characters)', self::NEW_PASSWORD)
            ->expectsQuestion('The same password again', self::NEW_PASSWORD)
            ->doesntExpectOutputToContain(self::NEW_PASSWORD)
            ->assertSuccessful();

        $boss = User::where('email', 'boss@florista.test')->sole();
        $this->assertTrue($boss->isOwner() && Hash::check(self::NEW_PASSWORD, $boss->password));
    }

    private function unlock(): void
    {
        $secret = $this->withToken($this->token)
            ->postJson('/api/v1/admin/unlock', ['email' => $this->admin->email, 'password' => 'password'])
            ->assertCreated()->assertJsonPath('minutes', 10)->json('unlock');
        $this->withHeader(AdminLock::HEADER, $secret);
    }
}
