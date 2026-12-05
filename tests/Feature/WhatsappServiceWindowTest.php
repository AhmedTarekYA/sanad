<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Services\CRM\WhatsappServiceWindowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsappServiceWindowTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([86399, true])]
    #[TestWith([86400, false])]
    #[TestWith([86401, false])]
    public function test_window_expires_exactly_24_hours_after_last_customer_message(int $age, bool $open): void
    {
        $this->freezeTime();
        [$user, $setting, $conversation] = $this->fixture();
        $this->inbound($user, $conversation, now()->subSeconds($age));
        WhatsappMessage::query()->create(['crm_user_id' => $user->id, 'conversation_id' => $conversation->id, 'direction' => 'out', 'body' => 'Recent business reply', 'wa_timestamp' => now()]);

        $window = app(WhatsappServiceWindowService::class)->forConversation($user->id, $conversation->id);

        $this->assertSame($open, $window['is_open']);
        $this->assertSame(now()->subSeconds($age)->addHours(24)->toIso8601String(), $window['expires_at']);
    }

    public function test_new_inbound_reopens_window_but_other_accounts_do_not(): void
    {
        $this->freezeTime();
        [$user, $setting, $conversation] = $this->fixture();
        $this->inbound($user, $conversation, now()->subDays(2));
        $secondSetting = WhatsappBusinessSetting::query()->create(['crm_user_id' => $user->id, 'is_active' => true]);
        $secondConversation = WhatsappConversation::query()->create(['crm_user_id' => $user->id, 'wa_id' => $conversation->wa_id, 'whatsapp_business_setting_id' => $secondSetting->id]);
        $this->inbound($user, $secondConversation, now());
        $service = app(WhatsappServiceWindowService::class);
        $this->assertFalse($service->forConversation($user->id, $conversation->id)['is_open']);

        $this->inbound($user, $conversation, now()->subMinutes(1));

        $this->assertTrue($service->forConversation($user->id, $conversation->id)['is_open']);
    }

    #[TestWith([null])]
    #[TestWith([86400])]
    public function test_expired_and_never_contacted_recipients_cannot_send_free_form_messages(?int $age): void
    {
        $this->freezeTime();
        [$user, $setting, $conversation] = $this->fixture();
        if ($age !== null) {
            $this->inbound($user, $conversation, now()->subSeconds($age));
        }
        $this->mock(WhatsappBusinessRepositoryInterface::class)->shouldNotReceive('sendMessage');

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'account_id' => $setting->id, 'to' => $conversation->wa_id, 'message' => 'Hello',
        ])->assertUnprocessable()->assertJsonPath('message', __('whatsapp_window.closed_error'));

        $this->assertDatabaseCount('whatsapp_messages', $age !== null ? 1 : 0);
    }

    public function test_inbound_timestamp_falls_back_to_creation_time_and_meta_exposes_deadline(): void
    {
        $this->freezeTime();
        [$user, $setting, $conversation] = $this->fixture();
        WhatsappMessage::query()->forceCreate(['crm_user_id' => $user->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hi', 'created_at' => now()->subHours(2)]);

        $this->actingAs($user, 'crm')->getJson(route('crm.whatsapp_chat.meta', $conversation->id))
            ->assertOk()->assertJsonPath('data.service_window.is_open', true)
            ->assertJsonPath('data.service_window.expires_at', now()->addHours(22)->toIso8601String());
    }

    public function test_templates_require_confirmation_and_reject_other_tenants(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.templates.store', $conversation->id), [
            'template_name' => 'hello', 'language' => 'en_US',
        ])->assertUnprocessable()->assertJsonValidationErrors('confirm_charges', 'data');
        $other = CrmUser::factory()->create(['role' => 'admin']);

        $this->actingAs($other, 'crm')->getJson(route('crm.whatsapp_chat.templates.index', $conversation->id))->assertNotFound();
        $this->postJson(route('crm.whatsapp_chat.templates.store', $conversation->id), [
            'template_name' => 'hello', 'language' => 'en_US', 'confirm_charges' => 1,
        ])->assertNotFound();
    }

    public function test_approved_template_sends_cloud_api_payload_and_preserves_closed_window(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/waba/message_templates*' => Http::response(['data' => [
                $this->template(),
                array_merge($this->template(), ['name' => 'pending', 'status' => 'PENDING']),
            ]]),
            'graph.facebook.com/v23.0/phone/messages' => Http::response(['messages' => [['id' => 'wamid.template']]]),
        ]);
        $this->actingAs($user, 'crm')->getJson(route('crm.whatsapp_chat.templates.index', $conversation->id))
            ->assertOk()->assertJsonCount(1, 'data.items');

        $this->postJson(route('crm.whatsapp_chat.templates.store', $conversation->id), [
            'template_name' => 'hello', 'language' => 'en_US', 'parameters' => ['Ahmed'], 'confirm_charges' => 1,
        ])->assertOk()->assertJsonPath('code', 201);

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v23.0/phone/messages'
            && $request['type'] === 'template' && $request['to'] === $conversation->wa_id
            && $request['template']['components'][0]['parameters'][0]['text'] === 'Ahmed');
        $this->assertDatabaseHas('whatsapp_messages', ['type' => 'template', 'body' => 'Hello Ahmed', 'sent_by_crm_user_id' => $user->id]);
        $this->assertFalse(app(WhatsappServiceWindowService::class)->forConversation($user->id, $conversation->id)['is_open']);
    }

    public function test_unapproved_or_missing_parameters_never_send(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        Http::preventStrayRequests();
        Http::fake(['graph.facebook.com/v23.0/waba/message_templates*' => Http::response(['data' => [$this->template()]])]);
        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.templates.store', $conversation->id), [
            'template_name' => 'hello', 'language' => 'en_US', 'confirm_charges' => 1,
        ])->assertUnprocessable();
        $this->postJson(route('crm.whatsapp_chat.templates.store', $conversation->id), [
            'template_name' => 'unknown', 'language' => 'en_US', 'confirm_charges' => 1,
        ])->assertUnprocessable();

        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_expired_window_rejects_media_before_uploading(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldNotReceive('uploadMedia');
        $gateway->shouldNotReceive('sendMessage');

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.media'), [
            'account_id' => $setting->id, 'to' => $conversation->wa_id,
            'file' => UploadedFile::fake()->create('file.pdf', 5, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonPath('message', __('whatsapp_window.closed_error'));

        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_named_parameters_and_separate_header_and_body_variables_are_preserved(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        $template = array_merge($this->template(), [
            'parameter_format' => 'NAMED',
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hello {{name}}'],
                ['type' => 'BODY', 'text' => 'Offer for {{name}}: {{price}}'],
            ],
        ]);
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldReceive('getMessageTemplates')->once()->andReturn([$template]);

        $prepared = app(WhatsappServiceWindowService::class)->prepareTemplate($user->id, $conversation->id, [
            'template_name' => 'hello', 'language' => 'en_US', 'parameters' => ['Header', 'Body', '$15'],
        ]);

        $this->assertSame("Hello Header\nOffer for Body: $15", $prepared['preview']);
        $this->assertSame('name', $prepared['components'][0]['parameters'][0]['parameter_name']);
        $this->assertSame('Body', $prepared['components'][1]['parameters'][0]['text']);
        $this->assertSame('$15', $prepared['components'][1]['parameters'][1]['text']);
    }

    public function test_unsupported_media_and_dynamic_button_templates_are_excluded(): void
    {
        [$user, $setting, $conversation] = $this->fixture();
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldReceive('getMessageTemplates')->once()->andReturn([
            array_merge($this->template(), ['components' => [['type' => 'HEADER', 'format' => 'IMAGE']]]),
            array_merge($this->template(), ['components' => [['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'url' => 'https://example.com/{{1}}']]]]]),
            $this->template(),
        ]);

        $templates = app(WhatsappServiceWindowService::class)->templates($user->id, $conversation->id);

        $this->assertCount(1, $templates);
        $this->assertSame('hello', $templates[0]['name']);
    }

    /** @return array{CrmUser, WhatsappBusinessSetting, WhatsappConversation} */
    private function fixture(): array
    {
        $user = CrmUser::factory()->create();
        $setting = WhatsappBusinessSetting::query()->create(['crm_user_id' => $user->id, 'is_active' => true, 'api_version' => 'v23.0', 'phone_number_id' => 'phone', 'business_account_id' => 'waba', 'access_token' => 'test']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $user->id, 'wa_id' => '201000000001', 'whatsapp_business_setting_id' => $setting->id]);

        return [$user, $setting, $conversation];
    }

    private function inbound(CrmUser $user, WhatsappConversation $conversation, Carbon $at): void
    {
        WhatsappMessage::query()->create(['crm_user_id' => $user->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hi', 'wa_timestamp' => $at]);
    }

    /** @return array<string, mixed> */
    private function template(): array
    {
        return ['name' => 'hello', 'status' => 'APPROVED', 'language' => 'en_US', 'category' => 'UTILITY', 'components' => [['type' => 'BODY', 'text' => 'Hello {{1}}']]];
    }
}
