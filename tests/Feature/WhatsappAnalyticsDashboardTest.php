<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Services\Sanad\WhatsappAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WhatsappAnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_tenant_scoped_response_metrics_and_filtered_reports(): void
    {
        $owner = CrmUser::factory()->create();
        $fastResponder = CrmUser::factory()->inTenant($owner)->create(['name' => 'Fast responder']);
        $otherResponder = CrmUser::factory()->inTenant($owner)->create(['name' => 'Other responder']);
        $otherOwner = CrmUser::factory()->create();
        $privateResponder = CrmUser::factory()->inTenant($otherOwner)->create(['name' => 'Private responder']);

        $conversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000001',
            'last_message_at' => now(),
        ]);
        $this->message($owner, $conversation, 'in', now()->subMinutes(10));
        $this->message($owner, $conversation, 'out', now()->subMinutes(5), $fastResponder);
        $this->message($owner, $conversation, 'out', now()->subMinutes(4), $fastResponder);
        $this->message($owner, $conversation, 'out', now()->subMinutes(3), $otherResponder);

        $oldConversation = WhatsappConversation::query()->create([
            'crm_user_id' => $owner->id,
            'wa_id' => '201000000002',
            'last_message_at' => now()->subDays(8),
        ]);
        $oldConversation->forceFill(['created_at' => now()->subDays(8), 'updated_at' => now()->subDays(8)])->save();
        $this->message($owner, $oldConversation, 'in', now()->subDays(8));
        $this->message($owner, $oldConversation, 'out', now()->subDays(8)->addMinutes(2), $privateResponder);

        $sevenDayReport = app(WhatsappAnalyticsService::class)->summaryForUser($owner, 7);
        $this->assertSame('Fast responder', $sevenDayReport['topResponder']['name']);
        $this->assertSame(2, $sevenDayReport['topResponder']['replies']);
        $this->assertSame(5.0, $sevenDayReport['avgResponseMinutes']);
        $this->assertCount(7, $sevenDayReport['trend']['counts']);
        $this->assertSame(1, array_sum($sevenDayReport['trend']['counts']));

        $thirtyDayReport = app(WhatsappAnalyticsService::class)->summaryForUser($owner, 30);
        $this->assertCount(5, $thirtyDayReport['trend']['counts']);
        $this->assertSame(2, array_sum($thirtyDayReport['trend']['counts']));

        $this->actingAs($owner, 'crm')->get(route('crm.dashboard', ['days' => 7]))
            ->assertOk()
            ->assertSee('Fast responder')
            ->assertSee(__('crm_dashboard.top_responder'))
            ->assertSee(__('crm_dashboard.reports_title'));

        $this->get(route('crm.whatsapp_analytics', ['days' => 7]))
            ->assertOk()
            ->assertSee('whatsapp-analytics-root', false)
            ->assertSee('wa-trend', false);

        $this->getJson(route('crm.whatsapp_analytics', ['days' => 7]))
            ->assertJsonPath('data.topResponder.name', 'Fast responder')
            ->assertJsonPath('data.topResponder.replies', 2)
            ->assertJsonPath('data.avgResponseHuman', '5m')
            ->assertJsonMissing(['name' => 'Private responder']);
    }

    private function message(CrmUser $tenantOwner, WhatsappConversation $conversation, string $direction, Carbon $timestamp, ?CrmUser $sender = null): WhatsappMessage
    {
        return WhatsappMessage::query()->create([
            'conversation_id' => $conversation->id,
            'crm_user_id' => $tenantOwner->id,
            'sent_by_crm_user_id' => $sender?->id,
            'direction' => $direction,
            'wa_timestamp' => $timestamp,
        ]);
    }
}
