<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappConversationContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_saves_current_conversation_number_and_name_in_tenant_contacts_without_duplicates(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'Ahmed'])
            ->assertOk()->assertJsonPath('data.contact.wa_id', $conversation->wa_id)->assertJsonPath('data.contact.name', 'Ahmed');
        $this->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'Ahmed Updated'])->assertOk();
        $this->assertDatabaseCount('whatsapp_contacts', 1);
        $this->assertDatabaseHas('whatsapp_contacts', ['crm_user_id' => $owner->id, 'wa_id' => $conversation->wa_id, 'name' => 'Ahmed Updated']);
        $this->assertSame('Ahmed Updated', $conversation->fresh()->display_name);
    }

    public function test_existing_contact_details_are_preserved(): void
    {
        $owner = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        $contact = WhatsappContact::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => $conversation->wa_id,
            'name' => 'Old', 'email' => 'customer@example.test', 'note' => 'Private note', 'source' => 'import',
            'profile_pic' => '/avatar.png', 'custom_fields' => ['city' => 'Cairo'],
        ]);
        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'Saved customer'])->assertOk();
        $this->assertSame('customer@example.test', $contact->fresh()->email);
        $this->assertSame('Private note', $contact->fresh()->note);
        $this->assertSame('import', $contact->fresh()->source);
        $this->assertSame('/avatar.png', $contact->fresh()->profile_pic);
        $this->assertSame(['city' => 'Cairo'], $contact->fresh()->custom_fields);
        $this->assertDatabaseCount('whatsapp_contacts', 1);
    }

    public function test_cross_tenant_contact_save_and_missing_permissions_are_rejected(): void
    {
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        $this->actingAs($other, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'Invalid'])->assertNotFound();
        $member = CrmUser::factory()->inTenant($owner)->create(['role' => 'user', 'permissions' => ['whatsapp_chat']]);
        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'Invalid'])->assertForbidden();
        $this->assertDatabaseCount('whatsapp_contacts', 0);
    }

    public function test_a_new_incoming_message_does_not_overwrite_the_saved_contact_name(): void
    {
        $owner = CrmUser::factory()->create();
        $account = WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'phone_number_id' => 'contact-phone', 'is_active' => true,
            'api_version' => 'v23.0', 'access_token' => 'secret',
        ]);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => '201000000020', 'whatsapp_business_setting_id' => $account->id,
        ]);
        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => 'My saved customer'])->assertOk();
        $this->postJson(route('crm.whatsapp.webhook.receive'), ['entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => 'contact-phone'],
            'contacts' => [['wa_id' => $conversation->wa_id, 'profile' => ['name' => 'WhatsApp profile name']]],
            'messages' => [['id' => 'wamid.contact-preserve', 'from' => $conversation->wa_id, 'type' => 'text', 'text' => ['body' => 'Hello'], 'timestamp' => (string) now()->timestamp]],
        ]]]]]])->assertOk();
        $this->assertDatabaseHas('whatsapp_contacts', ['crm_user_id' => $owner->id, 'name' => 'My saved customer']);
        $this->assertSame('My saved customer', $conversation->fresh()->display_name);
    }

    public function test_add_contact_button_is_hidden_when_current_tenant_already_has_the_number(): void
    {
        $owner = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        WhatsappContact::query()->create(['crm_user_id' => CrmUser::factory()->create()->id, 'wa_id' => $conversation->wa_id, 'name' => 'Other tenant']);
        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', ['conversation' => $conversation->id]))
            ->assertOk()->assertSee('id="wb-save-contact-btn" hidden', false);
        $this->getJson(route('crm.whatsapp_chat.meta', $conversation->id))
            ->assertOk()->assertJsonPath('data.contact_id', null);
        $contact = WhatsappContact::query()->create(['crm_user_id' => $owner->id, 'wa_id' => $conversation->wa_id, 'name' => 'Saved customer']);
        $this->get(route('crm.whatsapp_chat', ['conversation' => $conversation->id]))
            ->assertOk()->assertSee('id="wb-save-contact-btn" hidden', false);
        $this->getJson(route('crm.whatsapp_chat.meta', $conversation->id))
            ->assertOk()->assertJsonPath('data.contact_id', $contact->id);
    }

    public function test_customer_name_is_required_and_save_button_is_visible_in_chat(): void
    {
        $owner = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.contact.store', $conversation->id), ['name' => '   '])->assertUnprocessable();
        $this->get(route('crm.whatsapp_chat', ['conversation' => $conversation->id]))
            ->assertOk()->assertSee('id="wb-save-contact-btn"', false)->assertSee(__('whatsapp_window.contact_save'));
        $this->assertDatabaseCount('whatsapp_contacts', 0);
    }
}
