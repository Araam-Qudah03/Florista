<?php

namespace Tests\Feature\Api;

use App\Enums\Permission;
use App\Models\ChangeLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactMessagesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_reads_and_answers_messages(): void
    {
        $message = ContactMessage::factory()->create(['first_name' => 'ليلى', 'last_name' => 'أحمد', 'phone' => '0791234567']);
        $noPhone = ContactMessage::factory()->create(['phone' => null]);
        Sanctum::actingAs(User::factory()->owner()->create(['name' => 'Rana']), ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('messages_new', 2);
        $this->getJson('/api/v1/admin/messages')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $noPhone->id)->assertJsonPath('data.0.whatsapp', null)
            ->assertJsonPath('data.1.name', 'ليلى أحمد')->assertJsonPath('data.1.whatsapp', '962791234567')->assertJsonPath('data.1.new', true);

        $this->postJson("/api/v1/admin/messages/{$noPhone->id}/read")->assertOk()->assertJsonPath('data.new', false);
        $this->assertSame(0, ChangeLog::where('subject_type', 'contact_message')->count());

        $this->putJson("/api/v1/admin/messages/{$message->id}/reply", ['reply' => '  '])->assertUnprocessable();
        $this->putJson("/api/v1/admin/messages/{$message->id}/reply", ['reply' => 'أهلاً، نعم متوفر'])->assertOk()
            ->assertJsonPath('data.reply', 'أهلاً، نعم متوفر')->assertJsonPath('data.replied_by', 'Rana')->assertJsonPath('data.new', false);

        $this->getJson('/api/v1/live')->assertJsonPath('messages_new', 0);
        $this->getJson('/api/v1/admin/messages?status=new')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/admin/messages?status=replied')->assertJsonCount(1, 'data');
        $this->assertSame(1, ChangeLog::where('subject_type', 'contact_message')->count());

        $this->deleteJson("/api/v1/admin/messages/{$message->id}")->assertNoContent();
        $this->assertModelMissing($message);
    }

    public function test_an_account_the_admin_allows_answers_but_does_not_delete(): void
    {
        $message = ContactMessage::factory()->create();
        Sanctum::actingAs(User::factory()->allowedTo(Permission::MessagesManage)->create(), ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('messages_new', 1);
        $this->getJson('/api/v1/admin/messages')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/v1/admin/messages/{$message->id}/reply", ['reply' => 'أهلاً'])->assertOk();
        $this->deleteJson("/api/v1/admin/messages/{$message->id}")->assertForbidden();
        $this->assertModelExists($message);
    }

    public function test_the_rest_of_the_team_never_sees_them(): void
    {
        $message = ContactMessage::factory()->create();
        Sanctum::actingAs(User::factory()->allowedTo(...array_filter(Permission::cases(), fn (Permission $permission): bool => $permission !== Permission::MessagesManage))->create(), ['ops']);

        $this->getJson('/api/v1/live')->assertJsonPath('messages_new', 0);
        $this->getJson('/api/v1/admin/messages')->assertForbidden();
        $this->postJson("/api/v1/admin/messages/{$message->id}/read")->assertForbidden();
        $this->putJson("/api/v1/admin/messages/{$message->id}/reply", ['reply' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/admin/messages/{$message->id}")->assertForbidden();
        $this->assertModelExists($message);
    }
}
