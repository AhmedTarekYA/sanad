<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsappTemplateCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_page_has_sidebar_link_and_creation_controls_while_chat_only_sends_templates(): void
    {
        [$owner, $conversation] = $this->fixture();
        Http::fake(['graph.facebook.com/*' => Http::response(['data' => []])]);

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat.templates.manage'))
            ->assertOk()->assertSee('id="wb-template-create-form"', false)
            ->assertSee('id="template-manager-account"', false)->assertSee('id="template-manager-list"', false)
            ->assertSee(__('whatsapp_window.manage_title'));
        $this->get(route('crm.whatsapp_chat', ['conversation' => $conversation->id]))
            ->assertOk()->assertDontSee('id="wb-template-create-form"', false)
            ->assertSee('id="wb-template-form"', false)->assertSee(route('crm.whatsapp_chat.templates.manage'));
    }

    public function test_member_creates_tenant_template_for_meta_review_without_sending_customer_message(): void
    {
        [$owner, $conversation] = $this->fixture();
        $member = CrmUser::factory()->inTenant($owner)->create(['permissions' => ['whatsapp_chat']]);
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates' => Http::response(['id' => 'template-id', 'status' => 'PENDING', 'category' => 'MARKETING'])]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.templates.manage.store'), $this->payload($conversation->whatsapp_business_setting_id))
            ->assertOk()->assertJsonPath('code', 201)->assertJsonPath('data.status', 'PENDING');

        Http::assertSent(fn ($request) => $request->method() === 'POST' && $request['name'] === 'customer_followup'
            && $request['components'][0]['text'] === 'Hello {{1}}, can we help you?'
            && $request['components'][0]['example']['body_text'] === [['Ahmed']]
            && $request['parameter_format'] === 'POSITIONAL' && $request->hasHeader('Authorization', 'Bearer secret'));
        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_static_template_can_be_created_without_examples(): void
    {
        [$owner, $conversation] = $this->fixture();
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates' => Http::response(['id' => 'id', 'status' => 'PENDING'])]);

        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.templates.manage.store'),
            array_merge($this->payload($conversation->whatsapp_business_setting_id), ['body' => 'Hello, can we help you?', 'examples' => []]))->assertOk();

        Http::assertSent(fn ($request) => ! isset($request['components'][0]['example']));
    }

    #[TestWith(['name', 'Invalid Name'])]
    #[TestWith(['category', 'AUTHENTICATION'])]
    #[TestWith(['language', 'invalid'])]
    #[TestWith(['body', ''])]
    #[TestWith(['body', 'Hello {{2}}, can we help?'])]
    #[TestWith(['body', 'Hello {{name}}, can we help?'])]
    #[TestWith(['examples', []])]
    public function test_invalid_creation_input_never_reaches_meta(string $field, mixed $value): void
    {
        [$owner, $conversation] = $this->fixture();
        Http::preventStrayRequests();

        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.templates.manage.store'),
            array_merge($this->payload($conversation->whatsapp_business_setting_id), [$field => $value]))->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_other_tenants_and_users_without_chat_permission_cannot_create_templates(): void
    {
        [$owner, $conversation] = $this->fixture();
        $other = CrmUser::factory()->create(['role' => 'admin']);
        Http::preventStrayRequests();
        $this->actingAs($other, 'crm')->postJson(route('crm.whatsapp_chat.templates.manage.store'), $this->payload($conversation->whatsapp_business_setting_id))->assertNotFound();
        $member = CrmUser::factory()->inTenant($owner)->create(['role' => 'user', 'permissions' => []]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.templates.manage.store'), $this->payload($conversation->whatsapp_business_setting_id))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_pending_and_rejected_templates_are_visible_as_statuses_but_not_sendable_options(): void
    {
        [$owner, $conversation] = $this->fixture();
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates*' => Http::response(['data' => [
            ['name' => 'pending', 'language' => 'ar', 'status' => 'PENDING', 'category' => 'MARKETING'],
            ['name' => 'rejected', 'language' => 'ar', 'status' => 'REJECTED', 'category' => 'MARKETING'],
        ]])]);

        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_chat.templates.manage.catalog', ['account_id' => $conversation->whatsapp_business_setting_id]))
            ->assertOk()->assertJsonCount(0, 'data.items')->assertJsonCount(2, 'data.statuses')
            ->assertJsonPath('data.statuses.0.status', 'PENDING');

        Http::assertSentCount(1);
    }

    #[TestWith([100, 'Tried accessing nonexisting field (message_templates) on node type (Business)', 'whatsapp_window.invalid_waba'])]
    #[TestWith([190, 'Invalid access token secret', 'whatsapp_window.template_permissions'])]
    #[TestWith([100, 'Invalid parameter secret', 'whatsapp_window.template_api_error'])]
    public function test_meta_errors_are_actionable_and_do_not_expose_raw_provider_response(int $code, string $message, string $translation): void
    {
        [$owner, $conversation] = $this->fixture();
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates*' => Http::response(['error' => ['code' => $code, 'message' => $message, 'fbtrace_id' => 'private-trace']], 400)]);

        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_chat.templates.manage.catalog', ['account_id' => $conversation->whatsapp_business_setting_id]))
            ->assertUnprocessable()->assertJsonPath('message', __($translation))->assertDontSee('private-trace')->assertDontSee('secret');
        $this->postJson(route('crm.whatsapp_chat.templates.manage.store'), $this->payload($conversation->whatsapp_business_setting_id))
            ->assertUnprocessable()->assertJsonPath('message', __($translation));

        Http::assertSentCount(2);
    }

    public function test_template_management_lists_only_tenant_accounts_and_works_without_conversations(): void
    {
        [$owner, $conversation] = $this->fixture();
        $accountId = $conversation->whatsapp_business_setting_id;
        $conversation->delete();
        $other = CrmUser::factory()->create();
        $private = WhatsappBusinessSetting::query()->create(['crm_user_id' => $other->id, 'name' => 'Private account', 'is_active' => true]);
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates*' => Http::response(['data' => []])]);

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat.templates.manage'))
            ->assertOk()->assertDontSee('Private account');
        $this->getJson(route('crm.whatsapp_chat.templates.manage.catalog', ['account_id' => $accountId]))->assertOk();
        $this->getJson(route('crm.whatsapp_chat.templates.manage.catalog', ['account_id' => $private->id]))->assertNotFound();
        $this->postJson(route('crm.whatsapp_chat.templates.manage.store'), $this->payload($accountId))->assertOk();

        Http::assertSentCount(4);
    }

    public function test_management_requires_chat_permission_and_handles_no_accounts(): void
    {
        $owner = CrmUser::factory()->create(['permissions' => ['whatsapp_chat']]);
        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat.templates.manage'))
            ->assertOk()->assertSee(__('whatsapp_window.no_accounts'));
        $member = CrmUser::factory()->inTenant($owner)->create(['permissions' => []]);

        $this->actingAs($member, 'crm')->getJson(route('crm.whatsapp_chat.templates.manage'))->assertForbidden();
        $this->getJson(route('crm.whatsapp_chat.templates.manage.catalog', ['account_id' => 1]))->assertForbidden();
    }

    /** @return array{CrmUser, WhatsappConversation} */
    private function fixture(): array
    {
        $user = CrmUser::factory()->create();
        $setting = WhatsappBusinessSetting::query()->create(['crm_user_id' => $user->id, 'is_active' => true, 'api_version' => 'v23.0', 'business_account_id' => 'waba', 'phone_number_id' => 'phone', 'access_token' => 'secret']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $user->id, 'wa_id' => '201000000001', 'whatsapp_business_setting_id' => $setting->id]);

        return [$user, $conversation];
    }

    /** @return array<string, mixed> */
    private function payload(int $accountId): array
    {
        return ['account_id' => $accountId, 'name' => 'customer_followup', 'language' => 'ar', 'category' => 'MARKETING', 'body' => 'Hello {{1}}, can we help you?', 'examples' => ['Ahmed']];
    }
}
