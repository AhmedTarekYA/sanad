<?php

namespace Tests\Feature;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmContactNote;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappConversationNote;
use App\Models\CRM\WhatsappMessage;
use Gemini\Exceptions\ErrorException;
use Gemini\Laravel\Facades\Gemini;
use Gemini\Resources\GenerativeModel;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class WhatsappReplySuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_gets_draft_using_company_customer_history_and_active_team_only(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->create(['tenant_owner_id' => $owner->id, 'permissions' => ['whatsapp_chat']]);
        $other = CrmUser::factory()->create();
        CrmAiAssistant::factory()->create(['crm_user_id' => $owner->id, 'description' => 'شركة النور. رد بالمصري ولا تقدم خصومات.']);
        CrmAiAssistant::factory()->create(['crm_user_id' => $other->id, 'description' => 'Other tenant secret']);
        $conversation = $this->conversation($owner);
        $conversation->update(['ai_summary' => 'العميل مهتم بتصميم موقع']);
        $contact = WhatsappContact::query()->create(['crm_user_id' => $owner->id, 'wa_id' => $conversation->wa_id, 'name' => 'عميلنا أحمد', 'note' => 'يفضل التواصل مساء', 'custom_fields' => ['budget' => '5000']]);
        WhatsappContact::query()->create(['crm_user_id' => $other->id, 'wa_id' => $conversation->wa_id, 'name' => 'Private customer']);
        CrmContactNote::query()->create(['whatsapp_contact_id' => $contact->id, 'crm_user_id' => $member->id, 'note' => 'يحتاج متجر إلكتروني']);
        WhatsappConversationNote::query()->create(['conversation_id' => $conversation->id, 'crm_user_id' => $member->id, 'body' => 'متابعة مع فريق التصميم']);
        foreach ([[$owner, true, 'منى'], [$owner, false, 'Inactive employee'], [$other, true, 'Private employee']] as [$tenant, $active, $name]) {
            CrmTeamMember::query()->create(['crm_user_id' => $tenant->id, 'name' => $name, 'specialty' => 'تصميم المواقع', 'is_active' => $active]);
        }
        for ($i = 1; $i <= 8; $i++) {
            $this->message($owner, $conversation, 'رسالة '.$i);
        }
        $this->message($other, $conversation, 'Foreign message');
        $fake = Gemini::fake([GenerateContentResponse::fake(['candidates' => [['content' => ['parts' => [['text' => 'أهلًا أحمد، محتاج المتجر فيه إيه؟']], 'role' => 'model']]]])]);

        $this->actingAs($member, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))
            ->assertOk()->assertJsonPath('data.reply', 'أهلًا أحمد، محتاج المتجر فيه إيه؟');

        $fake->assertSent(GenerativeModel::class, config('gemini.reply_model'), function (string $method, array $args): bool {
            $payload = json_decode($args[0], true);
            $this->assertSame('عميلنا أحمد', $payload['customer']['name']);
            $this->assertSame('5000', $payload['customer']['custom_fields']['budget']);
            $this->assertSame(['يحتاج متجر إلكتروني'], $payload['internal_notes']['customer']);
            $this->assertSame(['متابعة مع فريق التصميم'], $payload['internal_notes']['conversation']);
            $this->assertSame('العميل مهتم بتصميم موقع', $payload['conversation_summary']);
            $this->assertCount(8, $payload['recent_messages_oldest_first']);
            $this->assertSame('رسالة 1', $payload['recent_messages_oldest_first'][0]['body']);
            $this->assertSame(['منى'], array_column($payload['active_team'], 'name'));

            return true;
        });
        $fake->assertFunctionCalled(GenerativeModel::class, config('gemini.reply_model'), function (string $method, array $args): bool {
            if ($method !== 'withSystemInstruction') {
                return false;
            }
            $instructions = $args[0]->parts[0]->text;
            $this->assertStringContainsString('شركة النور. رد بالمصري ولا تقدم خصومات.', $instructions);
            $this->assertStringNotContainsString('Other tenant secret', $instructions);

            return true;
        });
        $this->assertDatabaseCount('whatsapp_messages', 9);
    }

    public function test_other_tenant_conversation_returns_404_without_contacting_ai(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin']);
        $conversation = $this->conversation(CrmUser::factory()->create());
        $fake = Gemini::fake();

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))->assertNotFound();

        $fake->assertNothingSent();
    }

    public function test_chat_permission_is_required(): void
    {
        $user = CrmUser::factory()->create(['role' => 'user', 'permissions' => ['ai_assistant']]);
        $conversation = $this->conversation($user);
        $fake = Gemini::fake();

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))->assertForbidden();

        $fake->assertNothingSent();
    }

    public function test_empty_conversation_does_not_contact_ai(): void
    {
        $user = CrmUser::factory()->create();
        $conversation = $this->conversation($user);
        $fake = Gemini::fake();

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))
            ->assertUnprocessable()->assertJsonPath('message', __('whatsapp_ai_suggest_failed'));

        $fake->assertNothingSent();
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_provider_errors_and_empty_responses_return_safe_error(bool $emptyResponse): void
    {
        $user = CrmUser::factory()->create();
        $conversation = $this->conversation($user);
        $this->message($user, $conversation, 'ممكن تفاصيل؟');
        $response = $emptyResponse
            ? GenerateContentResponse::fake(['candidates' => [['content' => ['parts' => [['text' => '  ']], 'role' => 'model']]]])
            : new RuntimeException('Private provider credentials');
        $fake = Gemini::fake([$response]);

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))
            ->assertUnprocessable()->assertJsonPath('message', __('whatsapp_ai_suggest_failed'))->assertDontSee('Private provider credentials');

        $fake->assertSent(GenerativeModel::class, config('gemini.reply_model'));
        $this->assertDatabaseCount('whatsapp_messages', 1);
    }

    #[TestWith([400, 'crm_ai.reply_configuration_error'])]
    #[TestWith([403, 'crm_ai.reply_configuration_error'])]
    #[TestWith([404, 'crm_ai.reply_model_unavailable'])]
    #[TestWith([429, 'crm_ai.reply_quota_exceeded'])]
    #[TestWith([503, 'crm_ai.reply_provider_unavailable'])]
    public function test_provider_failures_return_actionable_messages_without_private_details(int $code, string $messageKey): void
    {
        $user = CrmUser::factory()->create();
        $conversation = $this->conversation($user);
        $this->message($user, $conversation, 'Hello');
        $fake = Gemini::fake([new ErrorException([
            'code' => $code, 'status' => 'PROVIDER_ERROR', 'message' => 'Private provider credentials',
        ])]);

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))
            ->assertUnprocessable()->assertJsonPath('message', __($messageKey))->assertDontSee('Private provider credentials');

        $fake->assertSent(GenerativeModel::class, config('gemini.reply_model'));
    }

    public function test_old_cached_configuration_without_reply_model_still_generates_a_draft(): void
    {
        config(['gemini.reply_model' => null]);
        $user = CrmUser::factory()->create();
        $conversation = $this->conversation($user);
        $this->message($user, $conversation, 'Hello');
        $fake = Gemini::fake([GenerateContentResponse::fake()]);

        $this->actingAs($user, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))
            ->assertOk()->assertJsonStructure(['data' => ['reply']]);

        $fake->assertSent(GenerativeModel::class, 'gemini-3.6-flash');
    }

    private function conversation(CrmUser $owner): WhatsappConversation
    {
        return WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001', 'display_name' => 'Customer', 'status' => 'open']);
    }

    private function message(CrmUser $owner, WhatsappConversation $conversation, string $body): void
    {
        WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'type' => 'text', 'body' => $body]);
    }
}
