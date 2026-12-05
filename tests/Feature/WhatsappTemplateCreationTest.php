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

    public function test_chat_displays_template_creation_and_review_status_controls(): void
    {
        [$owner, $conversation] = $this->fixture();

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', ['conversation' => $conversation->id]))
            ->assertOk()->assertSee('id="wb-template-create-form"', false)
            ->assertSee('id="wb-template-create-body"', false)->assertSee('id="wb-template-statuses"', false);
    }

    public function test_member_creates_tenant_template_for_meta_review_without_sending_customer_message(): void
    {
        [$owner, $conversation] = $this->fixture();
        $member = CrmUser::factory()->inTenant($owner)->create(['permissions' => ['whatsapp_chat']]);
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates' => Http::response(['id' => 'template-id', 'status' => 'PENDING', 'category' => 'MARKETING'])]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id), $this->payload())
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

        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id),
            array_merge($this->payload(), ['body' => 'Hello, can we help you?', 'examples' => []]))->assertOk();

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

        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id),
            array_merge($this->payload(), [$field => $value]))->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_other_tenants_and_users_without_chat_permission_cannot_create_templates(): void
    {
        [$owner, $conversation] = $this->fixture();
        $other = CrmUser::factory()->create(['role' => 'admin']);
        Http::preventStrayRequests();
        $this->actingAs($other, 'crm')->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id), $this->payload())->assertNotFound();
        $member = CrmUser::factory()->inTenant($owner)->create(['role' => 'user', 'permissions' => []]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id), $this->payload())->assertForbidden();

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

        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_chat.templates.index', $conversation->id))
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

        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_chat.templates.index', $conversation->id))
            ->assertUnprocessable()->assertJsonPath('message', __($translation))->assertDontSee('private-trace')->assertDontSee('secret');
        $this->postJson(route('crm.whatsapp_chat.templates.create', $conversation->id), $this->payload())
            ->assertUnprocessable()->assertJsonPath('message', __($translation));

        Http::assertSentCount(2);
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
    private function payload(): array
    {
        return ['name' => 'customer_followup', 'language' => 'ar', 'category' => 'MARKETING', 'body' => 'Hello {{1}}, can we help you?', 'examples' => ['Ahmed']];
    }
}
