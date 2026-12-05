<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappChatTag;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappContactTag;
use App\Models\CRM\WhatsappConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    private string $baseUrl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->baseUrl = rtrim(route('crm.dashboard'), '/');
    }

    public function test_crm_login_page_renders(): void
    {
        $this->get($this->baseUrl.'/login')->assertOk();
    }

    public function test_crm_user_can_login_and_reach_dashboard_with_whatsapp_pages(): void
    {
        $user = CrmUser::factory()->create([
            'email' => 'crm@test.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post($this->baseUrl.'/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('crm.dashboard'));

        $this->actingAs($user, 'crm')
            ->get($this->baseUrl.'/')
            ->assertOk()
            ->assertDontSee(route('crm.whatsapp_business_settings'))
            ->assertSee(route('crm.whatsapp_setup'))
            ->assertSee(route('crm.whatsapp_chat'))
            ->assertSee(route('crm.whatsapp_broadcasts'))
            ->assertSee(route('crm.whatsapp_contacts'))
            ->assertSee(route('crm.whatsapp_labels'))
            ->assertSee(route('crm.whatsapp_quick_replies'))
            ->assertSee(route('crm.whatsapp_business_hours'))
            ->assertSee(route('crm.whatsapp_analytics'));

        foreach ([
            'crm.whatsapp_setup',
            'crm.whatsapp_chat',
            'crm.whatsapp_broadcasts',
            'crm.whatsapp_contacts',
            'crm.whatsapp_labels',
            'crm.whatsapp_quick_replies',
            'crm.whatsapp_business_hours',
            'crm.whatsapp_analytics',
        ] as $routeName) {
            $this->actingAs($user, 'crm')
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_whatsapp_labels_page_can_create_its_first_label(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')
            ->get(route('crm.whatsapp_labels'))
            ->assertOk()
            ->assertSee('data-bs-target="#wb-create-label-modal"', false)
            ->assertSee('action="'.route('crm.whatsapp_chat.tags.store').'"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="color"', false);

        $this->postJson(route('crm.whatsapp_chat.tags.store'), [
            'name' => 'New customer',
            'color' => '#128c7e',
        ])->assertSuccessful();

        $this->assertDatabaseHas('whatsapp_chat_tags', [
            'crm_user_id' => $user->id,
            'name' => 'New customer',
            'color' => '#128c7e',
        ]);

        $this->get(route('crm.whatsapp_labels'))
            ->assertOk()
            ->assertSee('New customer')
            ->assertSee('data-bs-target="#wb-create-label-modal"', false);
    }

    public function test_whatsapp_setup_combines_account_settings_and_connection_guide(): void
    {
        $this->withoutMiddleware(TrackVisitor::class);

        $user = CrmUser::factory()->create();
        $otherUser = CrmUser::factory()->create();

        $this->actingAs($otherUser, 'crm')
            ->postJson(route('crm.whatsapp_business_settings.store'), [
                'accounts' => [['name' => 'Private WhatsApp account', 'phone_number_id' => '999999']],
            ])->assertSuccessful();

        $this->actingAs($user, 'crm')
            ->postJson(route('crm.whatsapp_business_settings.store'), [
                'accounts' => [[
                    'name' => 'My WhatsApp account',
                    'is_active' => true,
                    'phone_number_id' => '123456789',
                    'access_token' => 'test-access-token',
                    'webhook_verify_token' => 'test-verify-token',
                ]],
            ])->assertSuccessful();

        $this->get(route('crm.whatsapp_setup'))
            ->assertOk()
            ->assertSee('id="whatsapp-account-settings"', false)
            ->assertSee('id="whatsapp-settings-tab"', false)
            ->assertSee('id="whatsapp-guide-tab"', false)
            ->assertSee('data-bs-target="#whatsapp-settings-panel"', false)
            ->assertSee('aria-labelledby="whatsapp-guide-tab"', false)
            ->assertSee('id="whatsapp-connection-guide"', false)
            ->assertSee('My WhatsApp account')
            ->assertSee('123456789')
            ->assertSee('test-access-token')
            ->assertDontSee('id="add-whatsapp-account"', false)
            ->assertSee('function cardMarkup(index)', false)
            ->assertSee('data-copy-btn=', false)
            ->assertDontSee('Private WhatsApp account')
            ->assertDontSee('999999');
    }

    public function test_setup_shows_add_account_when_only_another_customer_has_an_account(): void
    {
        $this->withoutMiddleware(TrackVisitor::class);

        $user = CrmUser::factory()->create();
        $otherUser = CrmUser::factory()->create();

        $this->actingAs($otherUser, 'crm')
            ->postJson(route('crm.whatsapp_business_settings.store'), [
                'accounts' => [['name' => 'Other customer account', 'phone_number_id' => '999999']],
            ])->assertSuccessful();

        $this->actingAs($user, 'crm')->get(route('crm.whatsapp_setup'))
            ->assertOk()
            ->assertSee('id="add-whatsapp-account"', false)
            ->assertDontSee('Other customer account');
    }

    public function test_new_broadcast_hides_account_selection_and_can_be_saved_without_an_account_choice(): void
    {
        $this->withoutMiddleware(TrackVisitor::class);

        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->get(route('crm.whatsapp_broadcasts'))
            ->assertOk()
            ->assertSee('id="wa-bc-account-wrap" hidden', false);

        $this->postJson(route('crm.whatsapp_broadcasts.store'), [
            'title' => 'Customer campaign',
            'type' => 'immediate',
            'message_body' => 'Campaign message',
        ])->assertSuccessful();

        $this->assertDatabaseHas('whatsapp_broadcasts', [
            'crm_user_id' => $user->id,
            'title' => 'Customer campaign',
            'whatsapp_business_setting_id' => null,
            'status' => 'draft',
        ]);
    }

    public function test_old_whatsapp_settings_page_redirects_to_setup(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')
            ->get(route('crm.whatsapp_business_settings'))
            ->assertRedirect(route('crm.whatsapp_setup'));
    }

    public function test_settings_only_users_can_access_the_combined_setup_page(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['whatsapp_business_settings']]);

        $this->actingAs($user, 'crm')
            ->get(route('crm.whatsapp_business_settings'))
            ->assertRedirect(route('crm.whatsapp_setup'));

        $this->get(route('crm.whatsapp_setup'))
            ->assertOk()
            ->assertSee('id="whatsapp-account-settings"', false)
            ->assertSee('id="whatsapp-settings-tab"', false)
            ->assertSee('id="whatsapp-guide-tab"', false)
            ->assertSee('data-bs-target="#whatsapp-settings-panel"', false)
            ->assertSee('aria-labelledby="whatsapp-guide-tab"', false)
            ->assertSee('id="whatsapp-connection-guide"', false);

        $this->get(route('crm.dashboard'))
            ->assertSee(route('crm.whatsapp_setup'))
            ->assertDontSee(route('crm.whatsapp_business_settings'));
    }

    public function test_setup_only_users_can_read_the_guide_but_cannot_edit_accounts(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['whatsapp_setup']]);

        $this->actingAs($user, 'crm')
            ->get(route('crm.whatsapp_setup'))
            ->assertOk()
            ->assertSee('id="whatsapp-connection-guide"', false)
            ->assertDontSee('id="whatsapp-account-settings"', false);

        $this->postJson(route('crm.whatsapp_business_settings.store'), [
            'accounts' => [['name' => 'Forbidden account']],
        ])->assertForbidden();

        $this->assertDatabaseCount('whatsapp_business_settings', 0);
    }

    public function test_inactive_accounts_cannot_login_and_expired_accounts_are_sent_to_renewal(): void
    {
        $inactive = CrmUser::factory()->inactive()->create([
            'email' => 'inactive@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->post($this->baseUrl.'/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $expired = CrmUser::factory()->expired()->create([
            'email' => 'expired@test.com',
            'password' => bcrypt('password'),
        ]);

        $this->post($this->baseUrl.'/login', [
            'email' => $expired->email,
            'password' => 'password',
        ])->assertRedirect(route('crm.subscription.expired'));
    }

    public function test_customer_tag_filter_only_shows_owned_matching_conversations(): void
    {
        $crmUser = CrmUser::factory()->create();
        $otherCrmUser = CrmUser::factory()->create();

        $customerTag = WhatsappContactTag::query()->create([
            'crm_user_id' => $crmUser->id,
            'name' => 'Interested',
        ]);
        $otherCustomerTag = WhatsappContactTag::query()->create([
            'crm_user_id' => $otherCrmUser->id,
            'name' => 'Private tag',
        ]);

        $matchingContact = WhatsappContact::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => '201000000001',
        ]);
        $untaggedContact = WhatsappContact::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => '201000000002',
        ]);
        $otherUserContact = WhatsappContact::query()->create([
            'crm_user_id' => $otherCrmUser->id,
            'wa_id' => '201000000003',
        ]);
        $matchingContact->tags()->attach($customerTag->id);
        $otherUserContact->tags()->attach($otherCustomerTag->id);

        $matchingConversation = WhatsappConversation::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => $matchingContact->wa_id,
        ]);
        WhatsappConversation::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => $untaggedContact->wa_id,
        ]);
        WhatsappConversation::query()->create([
            'crm_user_id' => $otherCrmUser->id,
            'wa_id' => $otherUserContact->wa_id,
        ]);

        $this->actingAs($crmUser, 'crm')
            ->get($this->baseUrl.'/whatsapp-chat')
            ->assertSee('data-contact-tag-filter="'.$customerTag->id.'"', false)
            ->assertDontSee($otherCustomerTag->name);

        $this->getJson($this->baseUrl.'/whatsapp-chat/conversations?customer_tag_id='.$customerTag->id)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $matchingConversation->id);

        $this->getJson($this->baseUrl.'/whatsapp-chat/conversations?customer_tag_id='.$otherCustomerTag->id)
            ->assertJsonCount(0, 'data.items');
    }

    public function test_chat_tag_filter_only_shows_owned_matching_conversations(): void
    {
        $crmUser = CrmUser::factory()->create();
        $otherCrmUser = CrmUser::factory()->create();

        $chatTag = WhatsappChatTag::query()->create([
            'crm_user_id' => $crmUser->id,
            'name' => 'VIP',
        ]);
        $otherChatTag = WhatsappChatTag::query()->create([
            'crm_user_id' => $otherCrmUser->id,
            'name' => 'Private chat tag',
        ]);

        $matchingConversation = WhatsappConversation::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => '201000000011',
        ]);
        WhatsappConversation::query()->create([
            'crm_user_id' => $crmUser->id,
            'wa_id' => '201000000012',
        ]);
        $matchingConversation->tags()->attach($chatTag->id);

        $this->actingAs($crmUser, 'crm')
            ->get($this->baseUrl.'/whatsapp-chat')
            ->assertSee('data-tag-filter="'.$chatTag->id.'"', false)
            ->assertDontSee($otherChatTag->name);

        $this->getJson($this->baseUrl.'/whatsapp-chat/conversations?tag_id='.$chatTag->id)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $matchingConversation->id);

        $this->getJson($this->baseUrl.'/whatsapp-chat/conversations?tag_id='.$otherChatTag->id)
            ->assertJsonCount(0, 'data.items');
    }
}
