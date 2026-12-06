<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsappAiReply;
use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessHoursSetting;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Services\CRM\WhatsappAutoReplyService;
use App\Services\Sanad\WhatsappChatService;
use Gemini\Laravel\Facades\Gemini;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class WhatsappAutoReplyTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['disabled', '2026-12-07 22:00:00', 0])]
    #[TestWith(['suggestions', '2026-12-07 22:00:00', 0])]
    #[TestWith(['night_shift', '2026-12-07 12:00:00', 0])]
    #[TestWith(['night_shift', '2026-12-07 09:00:00', 0])]
    #[TestWith(['night_shift', '2026-12-07 17:00:00', 1])]
    #[TestWith(['night_shift', '2026-12-07 22:00:00', 1])]
    public function test_webhook_queues_only_new_out_of_hours_night_shift_messages(string $mode, string $time, int $jobs): void
    {
        $this->travelTo(Carbon::parse($time, 'Africa/Cairo'));
        Queue::fake([SendWhatsappAiReply::class]);
        [$owner, $message, $setting] = $this->incoming($mode);
        $message->delete();
        $payload = $this->payload($setting);
        $fake = Gemini::fake();

        $this->postJson(route('crm.whatsapp.webhook.receive'), $payload)->assertOk();
        $this->postJson(route('crm.whatsapp.webhook.receive'), $payload)->assertOk();

        Queue::assertPushed(SendWhatsappAiReply::class, $jobs);
        $fake->assertNothingSent();
        $this->assertDatabaseCount('whatsapp_messages', 1);
    }

    public function test_job_sends_a_real_reply_on_the_incoming_account_and_cannot_send_twice(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 22:00:00', 'Africa/Cairo'));
        [$owner, $message, $setting] = $this->incoming();
        $fake = Gemini::fake([GenerateContentResponse::fake(['candidates' => [['content' => ['parts' => [['text' => 'أهلًا، كيف نساعدك؟']], 'role' => 'model']]]])]);
        $this->mock(WhatsappBusinessRepositoryInterface::class)->shouldReceive('sendMessage')->once()
            ->with($setting->api_version, $setting->phone_number_id, $setting->access_token, \Mockery::on(fn (array $payload): bool => $payload['to'] === $message->from_wa_id
                && $payload['text']['body'] === 'أهلًا، كيف نساعدك؟' && $payload['context']['message_id'] === $message->wamid))
            ->andReturn(['messages' => [['id' => 'wamid.ai-reply']]]);
        $job = new SendWhatsappAiReply($message->id);

        $job->handle(app(WhatsappAutoReplyService::class), app(WhatsappChatService::class));
        $job->handle(app(WhatsappAutoReplyService::class), app(WhatsappChatService::class));

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $message->id, 'ai_reply_status' => 'sent']);
        $this->assertDatabaseHas('whatsapp_messages', ['wamid' => 'wamid.ai-reply', 'direction' => 'out', 'crm_user_id' => $owner->id, 'whatsapp_business_setting_id' => $setting->id]);
    }

    #[TestWith(['disabled'])]
    #[TestWith(['human_reply'])]
    #[TestWith(['new_customer_message'])]
    #[TestWith(['work_started'])]
    #[TestWith(['expired'])]
    #[TestWith(['inactive'])]
    #[TestWith(['inactive_account'])]
    #[TestWith(['wrong_tenant'])]
    #[TestWith(['unconfigured_hours'])]
    #[TestWith(['hours_disabled'])]
    public function test_job_rechecks_eligibility_and_skips_obsolete_replies(string $reason): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 08:59:00', 'Africa/Cairo'));
        [$owner, $message] = $this->incoming();
        if ($reason === 'disabled') {
            CrmAiAssistant::query()->where('crm_user_id', $owner->id)->update(['mode' => 'disabled']);
        } elseif (in_array($reason, ['human_reply', 'new_customer_message'], true)) {
            WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $message->conversation_id,
                'direction' => $reason === 'human_reply' ? 'out' : 'in', 'type' => 'text', 'body' => 'A newer message']);
        } elseif ($reason === 'work_started') {
            $this->travel(2)->minutes();
        } elseif ($reason === 'inactive_account') {
            $message->conversation->whatsappBusinessSetting->update(['is_active' => false]);
        } elseif ($reason === 'wrong_tenant') {
            $message->conversation->update(['crm_user_id' => CrmUser::factory()->create()->id]);
        } elseif ($reason === 'unconfigured_hours') {
            WhatsappBusinessHoursSetting::query()->where('crm_user_id', $owner->id)->delete();
        } elseif ($reason === 'hours_disabled') {
            WhatsappBusinessHoursSetting::query()->where('crm_user_id', $owner->id)->update(['business_hours_enabled' => false]);
        } elseif ($reason === 'expired') {
            $owner->update(['subscription_ends_at' => now()->subDay()]);
        } else {
            $owner->update(['is_active' => false]);
        }
        $fake = Gemini::fake();
        $this->mock(WhatsappBusinessRepositoryInterface::class)->shouldNotReceive('sendMessage');

        (new SendWhatsappAiReply($message->id))->handle(app(WhatsappAutoReplyService::class), app(WhatsappChatService::class));

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $message->id, 'ai_reply_status' => 'skipped']);
        $fake->assertNothingSent();
    }

    public function test_send_failure_is_recorded_without_retrying_an_uncertain_delivery(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 22:00:00', 'Africa/Cairo'));
        [, $message] = $this->incoming();
        Gemini::fake([GenerateContentResponse::fake()]);
        $this->mock(WhatsappBusinessRepositoryInterface::class)->shouldReceive('sendMessage')->once()->andThrow(new RuntimeException('Private provider error'));
        $job = new SendWhatsappAiReply($message->id);

        $job->handle(app(WhatsappAutoReplyService::class), app(WhatsappChatService::class));
        $job->handle(app(WhatsappAutoReplyService::class), app(WhatsappChatService::class));

        $this->assertDatabaseHas('whatsapp_messages', ['id' => $message->id, 'ai_reply_status' => 'failed']);
        $this->assertDatabaseCount('whatsapp_messages', 1);
    }

    #[TestWith(['2026-12-07 21:59:00', true])]
    #[TestWith(['2026-12-07 22:00:00', false])]
    #[TestWith(['2026-12-08 01:00:00', false])]
    #[TestWith(['2026-12-08 02:00:00', true])]
    public function test_overnight_hours_and_boundaries_are_evaluated_in_the_assistant_timezone(string $time, bool $outside): void
    {
        $assistant = new WhatsappBusinessHoursSetting(['business_hours_enabled' => true, 'timezone' => 'Africa/Cairo', 'hours' => [
            'mon' => ['enabled' => true, 'from' => '22:00', 'to' => '02:00'],
        ]]);

        $result = app(WhatsappAutoReplyService::class)->isOutsideBusinessHours($assistant, Carbon::parse($time, 'Africa/Cairo')->utc());

        $this->assertSame($outside, $result);
    }

    public function test_member_saves_shared_modes_and_schedule_without_touching_another_tenant(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $other = CrmAiAssistant::factory()->create(['mode' => 'disabled']);
        $data = ['description' => 'شركة النور', 'mode' => 'night_shift', 'timezone' => 'Africa/Cairo',
            'business_hours' => ['mon' => ['enabled' => '1', 'from' => '09:00', 'to' => '17:00']]];

        $this->actingAs($member, 'crm')->post(route('crm.ai_assistant.store'), $data)->assertRedirect(route('crm.ai_assistant.index'));

        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $owner->id, 'mode' => 'night_shift', 'timezone' => 'Africa/Cairo']);
        $this->assertSame('disabled', $other->fresh()->mode);
        $this->get(route('crm.ai_assistant.index'))->assertSee('value="night_shift"', false)->assertSee(__('crm_ai.manage_business_hours'));
    }

    #[TestWith(['mode', 'always'])]
    #[TestWith(['description', ''])]
    public function test_invalid_automation_settings_are_not_saved(string $field, mixed $value): void
    {
        $owner = CrmUser::factory()->create();
        $data = ['description' => 'شركة النور', 'mode' => 'night_shift', 'timezone' => 'Africa/Cairo',
            'business_hours' => ['mon' => ['enabled' => true, 'from' => '09:00', 'to' => '17:00']]];
        data_set($data, $field, $value);

        $this->actingAs($owner, 'crm')->post(route('crm.ai_assistant.store'), $data)->assertSessionHasErrors($field);

        $this->assertDatabaseCount('crm_ai_assistants', 0);
    }

    public function test_disabled_mode_hides_the_chat_button_and_blocks_suggestions(): void
    {
        [$owner, $message] = $this->incoming('disabled');
        $fake = Gemini::fake();

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', ['conversation_id' => $message->conversation_id]))
            ->assertOk()->assertDontSee('id="wb-ai-suggest-btn"', false);
        $this->postJson(route('crm.whatsapp_chat.suggestReply', $message->conversation_id))->assertUnprocessable();

        $fake->assertNothingSent();
    }

    public function test_business_hours_page_has_only_arab_countries_and_rejects_other_timezones(): void
    {
        $owner = CrmUser::factory()->create();

        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_business_hours'))
            ->assertOk()->assertSee('<select class="form-select" id="wb-timezone"', false)
            ->assertSee('value="Asia/Riyadh"', false)->assertDontSee('value="America/New_York"', false);
        $this->putJson(route('crm.whatsapp_business_hours.update'), ['timezone' => 'America/New_York'])
            ->assertUnprocessable();
        $this->putJson(route('crm.whatsapp_business_hours.update'), ['timezone' => 'Asia/Riyadh', 'business_hours_enabled' => true,
            'hours' => ['mon' => ['enabled' => true, 'from' => '09:00', 'to' => '17:00']]])->assertOk();

        $this->assertDatabaseHas('whatsapp_business_hours_settings', ['crm_user_id' => $owner->id, 'timezone' => 'Asia/Riyadh', 'business_hours_enabled' => true]);
    }

    public function test_assistant_schedule_is_ignored_in_favour_of_whatsapp_hours(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 22:00:00', 'Africa/Cairo'));
        Queue::fake([SendWhatsappAiReply::class]);
        [$owner, $message] = $this->incoming();
        CrmAiAssistant::query()->where('crm_user_id', $owner->id)->update(['business_hours' => null]);

        app(WhatsappAutoReplyService::class)->enqueue([$message->id]);

        Queue::assertPushed(SendWhatsappAiReply::class, 1);
        $this->actingAs($owner, 'crm')->get(route('crm.ai_assistant.index'))
            ->assertDontSee('id="ai-working-hours"', false)->assertSee(__('crm_ai.manage_business_hours'));
    }

    /** @return array{CrmUser, WhatsappMessage, WhatsappBusinessSetting} */
    private function incoming(string $mode = 'night_shift'): array
    {
        $owner = CrmUser::factory()->create();
        CrmAiAssistant::factory()->create(['crm_user_id' => $owner->id, 'mode' => $mode, 'description' => 'شركة النور',
            'timezone' => 'Africa/Cairo', 'business_hours' => ['mon' => ['enabled' => true, 'from' => '09:00', 'to' => '17:00']]]);
        WhatsappBusinessHoursSetting::query()->create(['crm_user_id' => $owner->id, 'business_hours_enabled' => true,
            'timezone' => 'Africa/Cairo', 'hours' => ['mon' => ['enabled' => true, 'from' => '09:00', 'to' => '17:00']]]);
        $setting = WhatsappBusinessSetting::query()->create(['crm_user_id' => $owner->id, 'phone_number_id' => 'ai-phone',
            'access_token' => 'test-token', 'api_version' => 'v23.0', 'is_active' => true]);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000017', 'whatsapp_business_setting_id' => $setting->id]);
        $message = WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $conversation->id,
            'whatsapp_business_setting_id' => $setting->id, 'wamid' => 'wamid.customer', 'direction' => 'in',
            'from_wa_id' => '201000000017', 'type' => 'text', 'body' => 'ممكن تفاصيل؟', 'wa_timestamp' => now()]);

        return [$owner, $message, $setting];
    }

    /** @return array<string, mixed> */
    private function payload(WhatsappBusinessSetting $setting): array
    {
        return ['entry' => [['changes' => [['value' => ['metadata' => ['phone_number_id' => $setting->phone_number_id],
            'contacts' => [['wa_id' => '201000000017', 'profile' => ['name' => 'Customer']]],
            'messages' => [['id' => 'wamid.customer', 'from' => '201000000017', 'type' => 'text',
                'timestamp' => (string) now()->timestamp, 'text' => ['body' => 'ممكن تفاصيل؟']]],
        ]]]]]];
    }
}
