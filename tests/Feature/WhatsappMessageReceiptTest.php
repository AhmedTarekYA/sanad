<?php

namespace Tests\Feature;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhatsappMessageReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_meta_status_callbacks_update_the_matching_tenant_message_without_regressing_read(): void
    {
        Http::preventStrayRequests();
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create();
        WhatsappBusinessSetting::query()->create([
            'crm_user_id' => $owner->id, 'phone_number_id' => 'receipt-phone', 'access_token' => 'secret',
            'api_version' => 'v23.0', 'is_active' => true,
        ]);
        $messages = [];
        foreach ([$owner, $other] as $user) {
            $conversation = WhatsappConversation::query()->create(['crm_user_id' => $user->id, 'wa_id' => '201000000001']);
            $messages[] = WhatsappMessage::query()->create([
                'crm_user_id' => $user->id, 'conversation_id' => $conversation->id, 'direction' => 'out',
                'type' => 'text', 'body' => 'Hello', 'wamid' => $user->id === $owner->id ? 'wamid.receipt' : 'wamid.other', 'message_status' => 'sent',
            ]);
        }
        foreach (['delivered' => 'delivered', 'read' => 'read', 'sent' => 'read'] as $incoming => $expected) {
            $this->postJson(route('crm.whatsapp.webhook.receive'), [
                'object' => 'whatsapp_business_account', 'entry' => [['changes' => [[
                    'field' => 'messages', 'value' => [
                        'metadata' => ['phone_number_id' => 'receipt-phone'],
                        'statuses' => [['id' => 'wamid.receipt', 'status' => $incoming, 'recipient_id' => '201000000001', 'timestamp' => (string) now()->timestamp]],
                    ],
                ]]]],
            ])->assertOk();
            $this->assertSame($expected, $messages[0]->fresh()->message_status);
            $this->assertSame('sent', $messages[1]->fresh()->message_status);
        }
        $this->assertSame('read', data_get($messages[0]->fresh()->raw, 'last_status_update.status'));
        Http::assertNothingSent();
    }

    public function test_chat_displays_saved_customer_photo_and_the_actual_employee_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profiles/employee.png', 'employee-image');
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Actual employee', 'image' => 'profiles/employee.png']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        WhatsappContact::query()->create([
            'crm_user_id' => $owner->id, 'wa_id' => $conversation->wa_id, 'name' => 'Customer', 'profile_pic' => '/customer-photo.png',
        ]);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'sent_by_crm_user_id' => $employee->id,
            'direction' => 'out', 'type' => 'text', 'body' => 'Employee message', 'message_status' => 'read',
        ]);
        $this->actingAs($owner, 'crm')->get(route('crm.whatsapp_chat', ['conversation_id' => $conversation->id]))
            ->assertOk()->assertSee('/customer-photo.png')->assertSee('profiles/employee.png')->assertSee('Actual employee');
        $this->getJson(route('crm.whatsapp_chat.messages', $conversation->id))
            ->assertOk()->assertJsonPath('data.items.0.sender.name', 'Actual employee')
            ->assertJsonPath('data.items.0.sender.image_url', $employee->image_url)
            ->assertJsonMissingPath('data.items.0.sender.email')->assertJsonMissingPath('data.items.0.sender.password');
        $this->getJson(route('crm.whatsapp_chat.meta', $conversation->id))
            ->assertOk()->assertJsonPath('data.conversation.profile_pic', '/customer-photo.png');
    }

    public function test_sender_profiles_from_another_tenant_are_never_exposed(): void
    {
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create(['name' => 'Private sender', 'image' => 'private-image.png']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000020']);
        WhatsappMessage::query()->create([
            'crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'sent_by_crm_user_id' => $other->id,
            'direction' => 'out', 'type' => 'text', 'body' => 'Test message',
        ]);
        $this->actingAs($owner, 'crm')->getJson(route('crm.whatsapp_chat.messages', $conversation->id))
            ->assertOk()->assertJsonPath('data.items.0.sender', null)->assertDontSee('Private sender')->assertDontSee('private-image.png');
    }

    public function test_only_read_receipts_render_the_customer_avatar(): void
    {
        foreach (['sending', 'sent', 'delivered', 'read', 'failed', null] as $status) {
            $view = $this->view('crm.whatsapp._message-status', [
                'status' => $status, 'contactAvatar' => '/customer-avatar.png', 'contactInitial' => 'A',
            ]);
            $label = __('whatsapp_window.receipt_'.($status ?? 'unknown'));
            $view->assertSee('<span class="wb-status-label">'.$label.'</span>', false);
            if ($status === 'read') {
                $view->assertSee('/customer-avatar.png')->assertSee(__('whatsapp_window.receipt_read'));
            } else {
                $view->assertDontSee('/customer-avatar.png')->assertDontSee('✓✓');
            }
        }
    }
}
