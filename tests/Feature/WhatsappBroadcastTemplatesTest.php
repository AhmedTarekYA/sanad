<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBroadcast;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WhatsappBroadcastTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_accounts_displays_template_management_link_and_no_campaign_form(): void
    {
        Http::preventStrayRequests();
        $this->actingAs(CrmUser::factory()->create(), 'crm')->get(route('crm.whatsapp_broadcasts'))
            ->assertOk()->assertSee(__('whatsapp_window.broadcast_empty_hint'))
            ->assertSee(route('crm.whatsapp_chat.templates.manage'))
            ->assertDontSee('id="wa-bc-add"', false)->assertDontSee('id="wa-bc-modal"', false);
        Http::assertNothingSent();
    }

    #[TestWith(['EMPTY', 'broadcast_empty_hint'])]
    #[TestWith(['PENDING', 'broadcast_pending'])]
    #[TestWith(['ERROR', 'broadcast_load_error'])]
    public function test_empty_pending_and_failed_catalogs_have_distinct_states(string $status, string $message): void
    {
        [$user] = $this->fixture($status);
        $this->actingAs($user, 'crm')->get(route('crm.whatsapp_broadcasts'))
            ->assertOk()->assertSee(__('whatsapp_window.'.$message))
            ->assertDontSee('id="wa-bc-add"', false);
    }

    public function test_member_selects_approved_tenant_templates_and_saves_parameters(): void
    {
        [$owner, $account] = $this->fixture();
        $member = CrmUser::factory()->inTenant($owner)->create();
        $this->actingAs($member, 'crm')->get(route('crm.whatsapp_broadcasts'))
            ->assertOk()->assertSee('id="wa-bc-template-choice"', false)->assertSee('customer_followup')
            ->assertDontSee('id="wa-bc-body"', false)->assertDontSee('secret');
        $this->postJson(route('crm.whatsapp_broadcasts.store'), $this->payload($account))
            ->assertSuccessful()->assertJsonPath('data.broadcast.template_parameters.0', 'Ahmed');
        $this->assertDatabaseHas('whatsapp_broadcasts', ['crm_user_id' => $owner->id, 'template_name' => 'customer_followup', 'message_body' => null]);
    }

    #[TestWith(['template_name', 'invented'])]
    #[TestWith(['template_language', 'en_US'])]
    #[TestWith(['template_parameters', []])]
    #[TestWith(['type', 'immediate'])]
    public function test_invalid_template_selection_is_rejected(string $field, mixed $value): void
    {
        [$user, $account] = $this->fixture();
        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_broadcasts.store'), array_replace($this->payload($account), [$field => $value]))->assertUnprocessable();
        $this->assertDatabaseCount('whatsapp_broadcasts', 0);
    }

    public function test_another_tenants_account_is_rejected_without_requesting_its_catalog(): void
    {
        [, $account] = $this->fixture();
        $this->actingAs(CrmUser::factory()->create(), 'crm')->postJson(route('crm.whatsapp_broadcasts.store'), $this->payload($account))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_scheduled_template_sends_parameters_and_preview_when_due(): void
    {
        [$owner, $account] = $this->fixture();
        WhatsappContact::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001', 'name' => 'Customer']);
        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_broadcasts.store'), $this->payload($account) + ['scheduled_at' => now()->addHour()->toDateTimeString()])->assertSuccessful();
        $campaign = WhatsappBroadcast::query()->firstOrFail();
        $this->putJson(route('crm.whatsapp_broadcasts.update', $campaign->id), array_replace($this->payload($account), [
            'type' => 'scheduled', 'scheduled_at' => now()->addHour()->toDateTimeString(),
        ]))->assertSuccessful()->assertJsonPath('data.broadcast.status', 'scheduled');
        $this->travel(61)->minutes();
        $this->artisan('whatsapp:send-due-broadcasts')->assertSuccessful();
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['template']['components'][0]['parameters'][0]['text'] === 'Ahmed'
            && $request['template']['name'] === 'customer_followup');
        $this->assertDatabaseHas('whatsapp_messages', ['body' => 'Hello Ahmed', 'type' => 'template']);
        $this->assertSame(1, $campaign->fresh()->delivered_count);
    }

    public function test_pending_templates_cannot_be_saved_and_revoked_templates_cannot_be_sent(): void
    {
        [$owner, $account] = $this->fixture('PENDING');
        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_broadcasts.store'), $this->payload($account))->assertUnprocessable();
        $this->assertDatabaseCount('whatsapp_broadcasts', 0);
        $campaign = WhatsappBroadcast::query()->create([
            'crm_user_id' => $owner->id, 'whatsapp_business_setting_id' => $account->id,
            'title' => 'Previously approved', 'type' => 'template', 'template_name' => 'customer_followup',
            'template_language' => 'ar', 'template_parameters' => ['Ahmed'], 'status' => 'draft',
        ]);
        $this->postJson(route('crm.whatsapp_broadcasts.send_now', $campaign->id))->assertUnprocessable();
        $this->assertSame('draft', $campaign->fresh()->status);
        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
    }

    public function test_users_without_broadcast_permission_cannot_access_or_create_campaigns(): void
    {
        [$owner, $account] = $this->fixture();
        $member = CrmUser::factory()->inTenant($owner)->create(['role' => 'user', 'permissions' => ['whatsapp_chat']]);
        $this->actingAs($member, 'crm')->getJson(route('crm.whatsapp_broadcasts'))->assertForbidden();
        $this->postJson(route('crm.whatsapp_broadcasts.store'), $this->payload($account))->assertForbidden();
        Http::assertNothingSent();
    }

    private function fixture(string $status = 'APPROVED'): array
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/v23.0/waba/message_templates*' => $status === 'ERROR'
                ? Http::response(['error' => ['code' => 190, 'message' => 'secret']], 400)
                : Http::response(['data' => $status === 'EMPTY' ? [] : [[
                    'name' => 'customer_followup', 'language' => 'ar', 'category' => 'MARKETING', 'status' => $status,
                    'components' => [['type' => 'BODY', 'text' => 'Hello {{1}}']],
                ]]]),
            'graph.facebook.com/v23.0/phone/messages' => Http::response(['messages' => [['id' => 'wamid.campaign']]]),
        ]);
        $owner = CrmUser::factory()->create();
        $account = WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'name' => 'Company account', 'is_active' => true,
            'api_version' => 'v23.0', 'phone_number_id' => 'phone', 'business_account_id' => 'waba', 'access_token' => 'secret',
        ]);

        return [$owner, $account];
    }

    private function payload(WhatsappBusinessSetting $account): array
    {
        return ['title' => 'Campaign', 'account_id' => $account->id, 'type' => 'template',
            'template_name' => 'customer_followup', 'template_language' => 'ar', 'template_parameters' => ['Ahmed']];
    }
}
