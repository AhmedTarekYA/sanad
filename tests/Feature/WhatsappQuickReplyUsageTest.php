<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Models\CRM\WhatsappQuickReply;
use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use App\Services\Sanad\WhatsappQuickReplyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WhatsappQuickReplyUsageTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_shows_owned_reply_usage_and_usage_sort_options(): void
    {
        $user = CrmUser::factory()->create();
        $reply = $this->createReply($user, 'Owned reply');
        $otherReply = $this->createReply(CrmUser::factory()->create(), 'Private reply');
        $service = app(WhatsappQuickReplyService::class);
        $service->recordUsage($user->id, $reply->id);
        $service->recordUsage($user->id, $reply->id);
        $service->recordUsage($user->id, $otherReply->id);

        $this->actingAs($user, 'crm')->get(route('crm.whatsapp_quick_replies'))
            ->assertOk()
            ->assertSee('Owned reply')
            ->assertDontSee('Private reply')
            ->assertSee('<td>2</td>', false)
            ->assertSee('value="most_used"', false)
            ->assertSee('value="least_used"', false);

        $this->assertSame(0, $otherReply->fresh()->usage_count);
    }

    public function test_successful_quick_reply_sends_increment_usage_each_time(): void
    {
        $user = CrmUser::factory()->create();
        $reply = $this->createReply($user);
        $this->createSettings($user);
        $gateway = $this->mock(WhatsappBusinessRepositoryInterface::class);
        $gateway->shouldReceive('sendMessage')->twice()->andReturn(
            ['messages' => [['id' => 'wamid.quick-one']]],
            ['messages' => [['id' => 'wamid.quick-two']]],
        );

        $this->actingAs($user, 'crm');
        for ($send = 0; $send < 2; $send++) {
            $this->postJson(route('crm.whatsapp_chat.store'), [
                'to' => '201000000001',
                'message' => $reply->body,
                'quick_reply_id' => $reply->id,
            ])->assertOk()->assertJsonPath('code', 201);
        }

        $this->assertSame(2, $reply->fresh()->usage_count);
        $this->assertDatabaseCount('whatsapp_messages', 3);
        $this->assertDatabaseHas('whatsapp_messages', ['crm_user_id' => $user->id, 'sent_by_crm_user_id' => $user->id]);
    }

    public function test_normal_messages_do_not_count_as_quick_reply_usage(): void
    {
        $user = CrmUser::factory()->create();
        $reply = $this->createReply($user);
        $this->createSettings($user);
        $this->mock(WhatsappBusinessRepositoryInterface::class)
            ->shouldReceive('sendMessage')->once()
            ->andReturn(['messages' => [['id' => 'wamid.normal']]]);

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'to' => '201000000001',
            'message' => $reply->body,
        ])->assertOk()->assertJsonPath('code', 201);

        $this->assertSame(0, $reply->fresh()->usage_count);
    }

    public function test_failed_sends_do_not_increment_usage(): void
    {
        $user = CrmUser::factory()->create();
        $reply = $this->createReply($user);
        $this->createSettings($user);
        $this->mock(WhatsappBusinessRepositoryInterface::class)
            ->shouldReceive('sendMessage')->once()
            ->andThrow(new RuntimeException('Sending failed'));

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.store'), [
            'to' => '201000000001',
            'message' => $reply->body,
            'quick_reply_id' => $reply->id,
        ])->assertUnprocessable()->assertJsonPath('message', 'Sending failed');

        $this->assertSame(0, $reply->fresh()->usage_count);
        $this->assertDatabaseCount('whatsapp_messages', 1);
    }

    public function test_other_accounts_and_inactive_replies_cannot_be_counted(): void
    {
        $user = CrmUser::factory()->create();
        $otherReply = $this->createReply(CrmUser::factory()->create());
        $inactiveReply = $this->createReply($user, 'Inactive reply', false);
        $this->mock(WhatsappBusinessRepositoryInterface::class)->shouldNotReceive('sendMessage');

        $this->actingAs($user, 'crm');
        foreach ([$otherReply, $inactiveReply] as $reply) {
            $this->postJson(route('crm.whatsapp_chat.store'), [
                'to' => '201000000001',
                'message' => $reply->body,
                'quick_reply_id' => $reply->id,
            ])->assertUnprocessable()->assertJsonValidationErrors('quick_reply_id', 'data');

            $this->assertSame(0, $reply->fresh()->usage_count);
        }
        $this->assertDatabaseCount('whatsapp_messages', 0);
    }

    public function test_editing_reply_preserves_usage_and_does_not_accept_client_counters(): void
    {
        $user = CrmUser::factory()->create();
        $reply = $this->createReply($user);
        app(WhatsappQuickReplyService::class)->recordUsage($user->id, $reply->id);

        $this->actingAs($user, 'crm')->putJson(route('crm.whatsapp_quick_replies.update', $reply->id), [
            'title' => 'Edited reply',
            'body' => 'Edited body',
            'is_active' => true,
            'usage_count' => 999,
        ])->assertOk();

        $this->assertSame('Edited reply', $reply->fresh()->title);
        $this->assertSame(1, $reply->fresh()->usage_count);
    }

    private function createReply(CrmUser $user, string $title = 'Quick reply', bool $isActive = true): WhatsappQuickReply
    {
        return app(WhatsappQuickReplyService::class)->storeForUser($user, [
            'title' => $title,
            'body' => 'Thanks for contacting us',
            'is_active' => $isActive,
        ]);
    }

    private function createSettings(CrmUser $user): void
    {
        $setting = WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $user->id,
            'name' => 'Test account',
            'is_active' => true,
            'api_version' => 'v20.0',
            'phone_number_id' => '123456789',
            'access_token' => 'test-token',
        ]);
        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $user->id, 'wa_id' => '201000000001', 'whatsapp_business_setting_id' => $setting->id,
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $user->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'body' => 'Hello', 'wa_timestamp' => now(),
        ]);
    }
}
