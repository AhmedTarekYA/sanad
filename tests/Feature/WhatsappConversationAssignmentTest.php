<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappConversationAssignmentTest extends TestCase
{
    use RefreshDatabase;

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
