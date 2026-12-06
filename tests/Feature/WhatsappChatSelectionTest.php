<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsappChatSelectionTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['conversation_id'])]
    #[TestWith(['conversation'])]
    public function test_refresh_restores_the_selected_tenant_conversation_and_messages(string $parameter): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000017', 'display_name' => 'Selected customer',
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'direction' => 'in',
            'type' => 'text', 'body' => 'Message in the selected conversation',
        ]);
        $url = route('crm.whatsapp_chat', [$parameter => $conversation->id]);
        $this->actingAs($member, 'crm');
        foreach ([1, 2] as $refresh) {
            $this->get($url)->assertOk()
                ->assertViewHas('activeConversation', fn ($active) => $active->id === $conversation->id)
                ->assertSee('data-active-conversation-id="'.$conversation->id.'"', false)
                ->assertSee('Message in the selected conversation')
                ->assertDontSee('class="wb-chat is-empty"', false);
        }
    }

    public function test_current_parameter_takes_precedence_over_legacy_parameter(): void
    {
        $owner = CrmUser::factory()->create();
        $selected = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000017']);
        $legacy = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', [
            'conversation_id' => $selected->id, 'conversation' => $legacy->id,
        ]))->assertOk()->assertViewHas('activeConversation', fn ($active) => $active->id === $selected->id);
    }

    public function test_refresh_cannot_open_another_tenants_conversation(): void
    {
        $other = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $other->id, 'wa_id' => '201000000017']);
        $this->actingAs(CrmUser::factory()->create(), 'crm')->get(route('crm.whatsapp_chat', ['conversation_id' => $conversation->id]))->assertNotFound();
    }

    public function test_new_message_opens_an_existing_account_conversation_without_creating_a_duplicate(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $account = WhatsappBusinessSetting::query()->create(['crm_user_id' => $owner->id]);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000017',
            'whatsapp_business_setting_id' => $account->id,
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id,
            'direction' => 'in', 'type' => 'text', 'body' => 'Existing conversation history',
        ]);

        $this->actingAs($member, 'crm')->get(route('crm.whatsapp_chat', ['wa_id' => '+20 100 000 0017']))
            ->assertOk()->assertViewHas('activeConversation', fn ($active): bool => $active->id === $conversation->id)
            ->assertSee('Existing conversation history');

        $this->assertDatabaseCount('whatsapp_conversations', 1);
    }

    public function test_new_message_respects_the_selected_account_and_tenant(): void
    {
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create();
        $firstAccount = WhatsappBusinessSetting::query()->create(['crm_user_id' => $owner->id]);
        $selectedAccount = WhatsappBusinessSetting::query()->create(['crm_user_id' => $owner->id]);
        foreach ([[$owner->id, $firstAccount->id], [$other->id, null]] as [$tenantId, $accountId]) {
            WhatsappConversation::query()->create([
                'crm_user_id' => $tenantId, 'wa_id' => '201000000017',
                'whatsapp_business_setting_id' => $accountId,
            ]);
        }
        $selected = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000017',
            'whatsapp_business_setting_id' => $selectedAccount->id,
        ]);

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', [
            'wa_id' => '201000000017', 'account_id' => $selectedAccount->id,
        ]))->assertOk()->assertViewHas('activeConversation', fn ($active): bool => $active->id === $selected->id);

        $this->assertDatabaseCount('whatsapp_conversations', 3);
    }

    public function test_new_message_creates_a_tenant_conversation_when_only_another_tenant_has_the_number(): void
    {
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create();
        WhatsappConversation::query()->create(['crm_user_id' => $other->id, 'wa_id' => '201000000017']);

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', ['wa_id' => '201000000017']))
            ->assertOk()->assertViewHas('activeConversation', fn ($active): bool => $active->crm_user_id === $owner->id);

        $this->assertDatabaseCount('whatsapp_conversations', 2);
        $this->assertDatabaseHas('whatsapp_conversations', ['crm_user_id' => $owner->id, 'wa_id' => '201000000017']);
    }

    public function test_no_selected_conversation_keeps_the_empty_inbox(): void
    {
        $this->actingAs(CrmUser::factory()->create(), 'crm')->get(route('crm.whatsapp_chat'))
            ->assertOk()->assertViewHas('activeConversation', null)->assertSee('class="wb-chat is-empty"', false);
    }
}
