<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Models\CRM\WhatsappQuickReply;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Services\Sanad\WhatsappContactService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CrmTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
        Http::preventStrayRequests();
    }

    public function test_a_user_created_by_an_admin_logs_in_as_themselves_and_sees_the_tenant_products(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $otherOwner = CrmUser::factory()->create(['role' => 'admin']);
        $product = CrmOffer::factory()->for($owner, 'crmUser')->create();
        $privateProduct = CrmOffer::factory()->for($otherOwner, 'crmUser')->create();

        $response = $this->actingAs($owner, 'crm')->postJson(route('crm.users.store'), [
            'name' => 'Tenant employee',
            'email' => 'employee@example.test',
            'password' => 'secret-password',
            'is_active' => true,
            'permissions' => ['crm_offers'],
            'tenant_owner_id' => $otherOwner->id,
            'role' => 'admin',
        ])->assertJsonPath('code', 201);
        $memberId = $response->json('data.user.id');
        $this->assertDatabaseHas('crm_users', ['id' => $memberId, 'tenant_owner_id' => $owner->id, 'role' => 'agent']);
        $this->post(route('crm.logout'));

        $this->postJson(route('crm.login.attempt'), [
            'email' => 'employee@example.test', 'password' => 'secret-password',
        ])->assertJsonPath('data.url', route('crm.dashboard'));

        $this->assertAuthenticatedAs(CrmUser::query()->findOrFail($memberId), 'crm');
        $this->get(route('crm.dashboard'))->assertOk();
        $this->getJson(route('crm.crm_offers.index'))
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $product->id)
            ->assertJsonMissing(['id' => $privateProduct->id]);
        $this->getJson(route('crm.crm_offers.show', $privateProduct))->assertNotFound();
        $this->postJson(route('crm.crm_offers.store'), [])->assertForbidden();
        $this->getJson(route('crm.users.index'))->assertForbidden();
    }

    public function test_admins_can_only_list_edit_and_delete_users_in_their_own_tenant(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create(['role' => 'admin']);
        $otherMember = CrmUser::factory()->inTenant($otherOwner)->create();

        $this->actingAs($owner, 'crm')->getJson(route('crm.users.index'))
            ->assertJsonCount(2, 'data.items')
            ->assertJsonFragment(['email' => $member->email])
            ->assertJsonMissing(['email' => $otherOwner->email])
            ->assertJsonMissing(['email' => $otherMember->email]);
        $this->getJson(route('crm.users.edit', $otherMember))->assertNotFound();
        $this->putJson(route('crm.users.update', $otherMember), [
            'name' => 'Tampered', 'email' => $otherMember->email, 'is_active' => true,
        ])->assertNotFound();
        $this->deleteJson(route('crm.users.destroy', $otherMember))->assertNotFound();
        $this->assertDatabaseHas('crm_users', ['id' => $otherMember->id, 'name' => $otherMember->name]);

        $this->putJson(route('crm.users.update', $member), [
            'name' => 'Renamed employee', 'email' => $member->email, 'is_active' => true,
            'tenant_owner_id' => $otherOwner->id, 'role' => 'admin',
        ])->assertJsonPath('data.user.name', 'Renamed employee');
        $this->assertDatabaseHas('crm_users', ['id' => $member->id, 'tenant_owner_id' => $owner->id, 'role' => 'agent']);
        $this->deleteJson(route('crm.users.destroy', $member))->assertSuccessful();
        $this->assertModelMissing($member);
    }

    public function test_a_tenant_admin_member_adds_users_to_the_root_tenant_and_cannot_delete_its_owner(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $admin = CrmUser::factory()->inTenant($owner)->create(['role' => 'admin']);

        $this->actingAs($admin, 'crm')->postJson(route('crm.users.store'), [
            'name' => 'Another colleague', 'email' => 'colleague@example.test',
            'password' => 'secret-password', 'is_active' => true,
        ])->assertJsonPath('data.user.tenant_owner_id', $owner->id);
        $this->assertDatabaseHas('crm_users', ['email' => 'colleague@example.test', 'tenant_owner_id' => $owner->id]);
        $this->deleteJson(route('crm.users.destroy', $owner))->assertUnprocessable();
        $this->assertModelExists($owner);
    }

    public function test_products_created_by_a_member_belong_to_the_shared_tenant(): void
    {
        Storage::fake('public');
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create(['permissions' => ['crm_offers_create']]);

        $response = $this->actingAs($member, 'crm')->postJson(route('crm.crm_offers.store'), [
            'name' => 'Shared product', 'is_offer' => false, 'price' => '100.00',
            'image' => UploadedFile::fake()->image('product.jpg'),
        ])->assertJsonPath('code', 201);

        $this->assertDatabaseHas('crm_offers', ['id' => $response->json('data.offer.id'), 'crm_user_id' => $owner->id]);
        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_offers.index'))
            ->assertJsonPath('data.items.0.name', 'Shared product');
    }

    public function test_sales_are_shared_inside_the_tenant_and_cannot_be_accessed_by_other_tenants(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($member, 'crm')->postJson(route('crm.crm_sales.store'), [
            'customer_name' => 'Shared customer', 'price' => 100,
        ])->assertSuccessful();
        $saleId = $response->json('data.sale.id');
        $this->assertDatabaseHas('crm_sales', ['id' => $saleId, 'crm_user_id' => $member->id]);
        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_sales.index'))
            ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $saleId);
        $this->getJson(route('crm.crm_sales.index', ['crm_user_id' => $member->id]))
            ->assertJsonPath('data.items.0.id', $saleId);

        $this->actingAs($otherOwner, 'crm')->getJson(route('crm.crm_sales.index'))
            ->assertJsonCount(0, 'data.items');
        $this->getJson(route('crm.crm_sales.index', ['crm_user_id' => $owner->id]))
            ->assertJsonCount(0, 'data.items');
        $this->getJson(route('crm.crm_sales.edit', $saleId))->assertNotFound();
        $this->putJson(route('crm.crm_sales.update', $saleId), ['customer_name' => 'Tampered'])->assertNotFound();
        $this->deleteJson(route('crm.crm_sales.destroy', $saleId))->assertNotFound();
        $this->assertDatabaseHas('crm_sales', ['id' => $saleId, 'customer_name' => 'Shared customer']);
    }

    public function test_a_member_sees_the_tenant_whatsapp_settings_and_replies(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create();
        $setting = $this->createSettings($owner, 'Tenant WhatsApp');
        $this->createSettings($otherOwner, 'Private WhatsApp');
        WhatsappQuickReply::query()->create(['crm_user_id' => $owner->id, 'title' => 'Shared reply', 'body' => 'Hello', 'is_active' => true]);
        WhatsappQuickReply::query()->create(['crm_user_id' => $otherOwner->id, 'title' => 'Private reply', 'body' => 'Secret', 'is_active' => true]);

        $this->actingAs($member, 'crm')->get(route('crm.whatsapp_setup'))
            ->assertSee('Tenant WhatsApp')->assertDontSee('Private WhatsApp')
            ->assertDontSee('id="add-whatsapp-account"', false);
        $this->get(route('crm.whatsapp_quick_replies'))->assertSee('Shared reply')->assertDontSee('Private reply');
        $this->assertSame([$setting->id], $member->whatsappBusinessSettings->modelKeys());
    }

    public function test_members_share_contacts_broadcasts_business_hours_and_team_records(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create();
        $account = $this->createSettings($owner);
        $account->update(['business_account_id' => 'waba']);
        Http::fake(['graph.facebook.com/*/waba/message_templates*' => Http::response(['data' => [[
            'name' => 'shared_campaign', 'language' => 'ar', 'category' => 'MARKETING', 'status' => 'APPROVED',
            'components' => [['type' => 'BODY', 'text' => 'Hello']],
        ]]])]);
        $this->actingAs($otherOwner, 'crm')->postJson(route('crm.whatsapp_contacts.store'), ['name' => 'Private customer', 'wa_id' => '201000000002']);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_contacts.store'), ['name' => 'Shared contact', 'wa_id' => '201000000001'])->assertSuccessful();
        $this->postJson(route('crm.whatsapp_broadcasts.store'), ['title' => 'Shared campaign', 'type' => 'template', 'account_id' => $account->id, 'template_name' => 'shared_campaign', 'template_language' => 'ar'])->assertSuccessful();
        $this->postJson(route('crm.team.store'), ['name' => 'Shared team member', 'session_duration' => 30])->assertSuccessful();
        $this->get(route('crm.whatsapp_business_hours'))->assertOk();

        $this->assertDatabaseHas('whatsapp_contacts', ['crm_user_id' => $owner->id, 'name' => 'Shared contact']);
        $this->assertDatabaseHas('whatsapp_broadcasts', ['crm_user_id' => $owner->id, 'title' => 'Shared campaign']);
        $this->assertDatabaseHas('crm_team_members', ['crm_user_id' => $owner->id, 'name' => 'Shared team member']);
        $this->assertDatabaseHas('whatsapp_business_hours_settings', ['crm_user_id' => $owner->id]);
        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_contacts'))
            ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.name', 'Shared contact');
        $this->get(route('crm.whatsapp_broadcasts'))->assertSee('Shared campaign');
        $this->getJson(route('crm.team.index'))->assertJsonPath('data.members.0.name', 'Shared team member');
        $this->actingAs($otherOwner, 'crm')->get(route('crm.whatsapp_broadcasts'))->assertDontSee('Shared campaign');
    }

    public function test_a_member_reads_tenant_conversations_and_cannot_read_another_tenants_thread(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001', 'display_name' => 'Shared conversation']);
        $privateConversation = WhatsappConversation::query()->create(['crm_user_id' => $otherOwner->id, 'wa_id' => '201000000002']);

        $this->actingAs($member, 'crm')->getJson(route('crm.whatsapp_chat.conversations'))
            ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $conversation->id);
        $this->getJson(route('crm.whatsapp_chat.messages', $conversation))->assertSuccessful();
        $this->getJson(route('crm.whatsapp_chat.messages', $privateConversation))->assertNotFound();
        $this->get(route('crm.whatsapp_chat'))->assertSee('Shared conversation');
    }

    public function test_members_can_send_using_tenant_accounts_and_quick_replies(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $setting = $this->createSettings($owner);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001', 'whatsapp_business_setting_id' => $setting->id]);
        WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hi', 'wa_timestamp' => now()]);
        $reply = WhatsappQuickReply::query()->create(['crm_user_id' => $owner->id, 'title' => 'Reply', 'body' => 'Hello', 'is_active' => true]);
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldReceive('sendMessage')->once()->andReturn(['messages' => [['id' => 'wamid.shared-tenant']]]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'to' => '201000000001', 'message' => $reply->body,
            'account_id' => $setting->id, 'quick_reply_id' => $reply->id,
        ])->assertJsonPath('code', 201);

        $this->assertDatabaseHas('whatsapp_messages', ['crm_user_id' => $owner->id, 'wamid' => 'wamid.shared-tenant']);
        $this->assertSame(1, $reply->fresh()->usage_count);
    }

    public function test_a_member_cannot_select_another_tenants_whatsapp_account(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $privateSetting = $this->createSettings(CrmUser::factory()->create());
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldNotReceive('sendMessage');

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'to' => '201000000001', 'message' => 'Hello', 'account_id' => $privateSetting->id,
        ])->assertUnprocessable();
        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_members_share_assistant_content_and_private_documents_only_with_their_tenant(): void
    {
        Storage::fake('local');
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create();
        $documentId = (string) Str::uuid();
        $path = 'crm/ai-assistant/'.$owner->id.'/reference.txt';
        Storage::disk('local')->put($path, 'Shared tenant reference');
        CrmAiAssistant::factory()->for($owner, 'crmUser')->create([
            'description' => 'Shared assistant',
            'documents' => [['id' => $documentId, 'name' => 'reference.txt', 'path' => $path, 'size' => 23, 'mime_type' => 'text/plain']],
        ]);

        $this->actingAs($member, 'crm')->get(route('crm.ai_assistant.index'))->assertSee('Shared assistant');
        $this->get(route('crm.ai_assistant.download', $documentId))->assertDownload('reference.txt');
        $this->postJson(route('crm.ai_assistant.store'), ['description' => 'Updated shared assistant'])->assertRedirect(route('crm.ai_assistant.index'));
        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $owner->id, 'description' => 'Updated shared assistant']);
        $this->assertDatabaseCount('crm_ai_assistants', 1);
        $this->actingAs($otherOwner, 'crm')->get(route('crm.ai_assistant.download', $documentId))->assertNotFound();
    }

    public function test_members_use_the_tenant_subscription_even_when_their_personal_expiry_is_different(): void
    {
        $owner = CrmUser::factory()->create(['subscription_ends_at' => now()->addDays(5)]);
        $member = CrmUser::factory()->inTenant($owner)->expired()->create();

        $this->actingAs($member, 'crm')->getJson(route('crm.subscription.status'))
            ->assertJsonPath('ends_at', $owner->subscription_ends_at->toIso8601String())->assertJsonPath('expired', false);
        $owner->update(['subscription_ends_at' => now()->subDay()]);
        $this->getJson(route('crm.crm_offers.index'))->assertPaymentRequired();
        $this->get(route('crm.subscription.expired'))->assertSee($owner->email);
    }

    public function test_disabling_the_tenant_owner_revokes_member_sessions_and_login(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $this->actingAs($member, 'crm')->getJson(route('crm.crm_offers.index'))->assertSuccessful();

        $owner->update(['is_active' => false]);

        $this->getJson(route('crm.crm_offers.index'))->assertUnauthorized();
        $this->assertGuest('crm');
        $this->postJson(route('crm.login.attempt'), ['email' => $member->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email']);
        $this->assertGuest('crm');
    }

    public function test_shared_conversation_and_contact_notes_keep_the_employee_author(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $otherOwner = CrmUser::factory()->create();
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001']);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_contacts.store'), [
            'name' => 'Customer', 'wa_id' => '201000000001',
        ])->assertSuccessful();
        $contactId = $this->getJson(route('crm.whatsapp_contacts'))->json('data.items.0.id');
        $note = app(WhatsappContactService::class)->storeContactNoteForUser($member, $contactId, 'Employee contact note');
        $this->postJson(route('crm.whatsapp_chat.notes.store', $conversation), ['body' => 'Employee conversation note'])->assertSuccessful();
        $this->assertDatabaseHas('crm_contact_notes', ['whatsapp_contact_id' => $contactId, 'crm_user_id' => $member->id]);
        $this->assertDatabaseHas('whatsapp_conversation_notes', ['conversation_id' => $conversation->id, 'crm_user_id' => $member->id]);

        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_contacts.notes.index', $contactId))
            ->assertJsonFragment(['note' => 'Employee contact note'])
            ->assertJsonFragment(['name' => $member->name]);
        $this->getJson(route('crm.whatsapp_chat.meta', $conversation))
            ->assertJsonPath('data.notes.0.body', 'Employee conversation note')
            ->assertJsonPath('data.notes.0.user.id', $member->id);
        $this->putJson(route('crm.whatsapp_contacts.notes.update', [$contactId, $note->id]), ['note' => 'Updated note'])->assertSuccessful();
        $this->assertDatabaseHas('crm_contact_notes', ['id' => $note->id, 'note' => 'Updated note', 'crm_user_id' => $member->id]);
        $this->actingAs($otherOwner, 'crm')->getJson(route('crm.whatsapp_contacts.notes.index', $contactId))->assertNotFound();
        $this->deleteJson(route('crm.whatsapp_contacts.notes.destroy', [$contactId, $note->id]))->assertNotFound();
    }

    public function test_sharing_a_tenant_does_not_grant_sales_edit_or_delete_permissions(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create(['permissions' => ['crm_sales']]);
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id, 'customer_name' => 'Customer']);

        $this->actingAs($member, 'crm')->getJson(route('crm.crm_sales.index'))->assertJsonPath('data.items.0.id', $sale->id);
        $this->putJson(route('crm.crm_sales.update', $sale), ['customer_name' => 'Tampered'])->assertForbidden();
        $this->deleteJson(route('crm.crm_sales.destroy', $sale))->assertForbidden();
        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'customer_name' => 'Customer']);
    }

    public function test_removing_a_member_keeps_their_sales_and_notes_in_the_tenant(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $member = CrmUser::factory()->inTenant($owner)->create();
        $sale = CrmSale::query()->create(['crm_user_id' => $member->id, 'customer_name' => 'Preserved customer']);
        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_contacts.store'), ['name' => 'Customer'])->assertSuccessful();
        $contactId = $this->getJson(route('crm.whatsapp_contacts'))->json('data.items.0.id');
        $note = app(WhatsappContactService::class)->storeContactNoteForUser($member, $contactId, 'Keep this note');

        $this->actingAs($owner, 'crm')->deleteJson(route('crm.users.destroy', $member))->assertSuccessful();

        $this->assertModelMissing($member);
        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'crm_user_id' => $owner->id, 'customer_name' => 'Preserved customer']);
        $this->assertDatabaseHas('crm_contact_notes', ['id' => $note->id, 'crm_user_id' => $owner->id, 'note' => 'Keep this note']);
    }

    private function createSettings(CrmUser $owner, string $name = 'WhatsApp'): WhatsappBusinessSetting
    {
        return WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'name' => $name, 'is_active' => true,
            'api_version' => 'v20.0', 'phone_number_id' => 'phone-'.$owner->id,
            'access_token' => 'test-token',
        ]);
    }
}
