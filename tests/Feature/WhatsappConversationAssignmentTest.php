<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Services\Sanad\WhatsappChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class WhatsappConversationAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
    }

    #[TestWith(['text'])]
    #[TestWith(['media'])]
    public function test_successful_employee_reply_assigns_and_reassigns_the_conversation(string $type): void
    {
        Storage::fake('public');
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create(['permissions' => ['whatsapp_chat']]);
        $account = WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'is_active' => true, 'api_version' => 'v23.0',
            'phone_number_id' => 'phone', 'access_token' => 'test',
        ]);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000007', 'whatsapp_business_setting_id' => $account->id,
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id,
            'direction' => 'in', 'body' => 'Hi', 'wa_timestamp' => now(),
        ]);
        $provider = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $provider->shouldReceive('sendMessage')->twice()->andReturn(
            ['messages' => [['id' => 'wamid.first-reply']]],
            ['messages' => [['id' => 'wamid.second-reply']]],
        );
        if ($type === 'media') {
            $provider->shouldReceive('uploadMedia')->twice()->andReturn(['id' => 'media-id']);
        }

        foreach ([$employee, $owner] as $sender) {
            $this->actingAs($sender, 'crm');
            if ($type === 'media') {
                $this->postJson(route('crm.whatsapp_chat.media'), [
                    'account_id' => $account->id, 'to' => $conversation->wa_id,
                    'file' => UploadedFile::fake()->create('reply.pdf', 10, 'application/pdf'),
                ])->assertOk()->assertJsonPath('code', 201);
            } else {
                $this->postJson(route('crm.whatsapp_chat.store'), [
                    'account_id' => $account->id, 'to' => $conversation->wa_id, 'message' => 'Reply',
                ])->assertOk()->assertJsonPath('code', 201);
            }
            $this->assertEquals($sender->id, $conversation->fresh()->assigned_crm_user_id);
            $this->getJson(route('crm.whatsapp_chat.meta', $conversation->id))
                ->assertOk()->assertJsonPath('data.conversation.assigned_crm_user_id', $sender->id);
        }
        $this->assertDatabaseCount('whatsapp_conversation_assignment_events', 2);
    }

    public function test_failed_send_and_automated_reply_do_not_take_over_assignment(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $account = WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'is_active' => true, 'api_version' => 'v23.0',
            'phone_number_id' => 'phone', 'access_token' => 'test',
        ]);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000008',
            'whatsapp_business_setting_id' => $account->id, 'assigned_crm_user_id' => $owner->id,
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id,
            'direction' => 'in', 'body' => 'Hi', 'wa_timestamp' => now(),
        ]);
        $provider = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $provider->shouldReceive('sendMessage')->once()->andThrow(new RuntimeException('Send failed'));
        $this->actingAs($employee, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'account_id' => $account->id, 'to' => $conversation->wa_id, 'message' => 'Reply',
        ])->assertUnprocessable();
        $this->assertEquals($owner->id, $conversation->fresh()->assigned_crm_user_id);

        $provider->shouldReceive('sendMessage')->once()->andReturn(['messages' => [['id' => 'wamid.automatic']]]);
        app(WhatsappChatService::class)->sendTextMessage($owner->id, $conversation->wa_id, 'Automatic reply', $account->id);
        $this->assertEquals($owner->id, $conversation->fresh()->assigned_crm_user_id);
        $this->assertDatabaseCount('whatsapp_conversation_assignment_events', 0);
    }

    public function test_conversation_can_be_assigned_reassigned_and_unassigned_with_audit_history(): void
    {
        $owner = CrmUser::factory()->create(['name' => 'Ahmed', 'role' => 'admin']);
        $firstEmployee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Ali']);
        $secondEmployee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Mona']);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000001',
        ]);

        $this->actingAs($owner, 'crm')
            ->putJson(route('crm.whatsapp_chat.assignment.update', $conversation->id), ['assigned_crm_user_id' => $firstEmployee->id])
            ->assertOk()
            ->assertJsonPath('data.changed', true)
            ->assertJsonPath('data.events.0.message', __('whatsapp_assignment_event_assigned', ['actor' => 'Ahmed', 'assignee' => 'Ali']));

        $this->putJson(route('crm.whatsapp_chat.assignment.update', $conversation->id), ['assigned_crm_user_id' => $secondEmployee->id])
            ->assertOk()
            ->assertJsonPath('data.events.1.message', __('whatsapp_assignment_event_reassigned', ['actor' => 'Ahmed', 'from' => 'Ali', 'to' => 'Mona']));

        $this->putJson(route('crm.whatsapp_chat.assignment.update', $conversation->id), ['assigned_crm_user_id' => null])
            ->assertOk()
            ->assertJsonPath('data.events.2.message', __('whatsapp_assignment_event_unassigned', ['actor' => 'Ahmed', 'assignee' => 'Mona']));

        $this->assertNull($conversation->fresh()->assigned_crm_user_id);
        $this->assertDatabaseCount('whatsapp_conversation_assignment_events', 3);
    }

    public function test_conversation_list_can_be_filtered_by_employee_or_unassigned_status_and_renders_assignee(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $employee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Conversation owner']);
        $assigned = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'assigned_crm_user_id' => $employee->id,
            'wa_id' => '201000000002',
        ]);
        $unassigned = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000003',
        ]);

        $this->actingAs($owner, 'crm')
            ->getJson(route('crm.whatsapp_chat.conversations', ['assigned_to' => $employee->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $assigned->id)
            ->assertJsonPath('data.items.0.assigned_to.name', 'Conversation owner');

        $this->getJson(route('crm.whatsapp_chat.conversations', ['assigned_to' => 'unassigned']))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $unassigned->id);

        $this->get(route('crm.whatsapp_chat', ['conversation_id' => $assigned->id]))
            ->assertOk()
            ->assertSee('Conversation owner')
            ->assertSee('wb-assignee-filter', false)
            ->assertSee('wb-assignee-select', false);
    }

    public function test_assignment_and_history_are_limited_to_the_current_tenant(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $otherOwner = CrmUser::factory()->create(['role' => 'admin']);
        $foreignEmployee = CrmUser::factory()->inTenant($otherOwner)->create();
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000004',
        ]);
        $foreignConversation = WhatsappConversation::query()->create([
            'crm_user_id' => $otherOwner->id,
            'wa_id' => '201000000005',
        ]);

        $this->actingAs($owner, 'crm')
            ->putJson(route('crm.whatsapp_chat.assignment.update', $conversation->id), ['assigned_crm_user_id' => $foreignEmployee->id])
            ->assertUnprocessable();

        $this->getJson(route('crm.whatsapp_chat.assignments', $foreignConversation->id))->assertNotFound();
        $this->putJson(route('crm.whatsapp_chat.assignment.update', $foreignConversation->id), ['assigned_crm_user_id' => null])->assertNotFound();
        $this->assertNull($conversation->fresh()->assigned_crm_user_id);
        $this->assertDatabaseCount('whatsapp_conversation_assignment_events', 0);
    }

    public function test_assignment_requires_whatsapp_chat_permission(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000006',
        ]);
        $restrictedUser = CrmUser::factory()->inTenant($owner)->create(['role' => 'user', 'permissions' => []]);

        $this->actingAs($restrictedUser, 'crm')
            ->putJson(route('crm.whatsapp_chat.assignment.update', $conversation->id), ['assigned_crm_user_id' => $employee->id])
            ->assertForbidden();

        $this->assertNull($conversation->fresh()->assigned_crm_user_id);
    }
}
