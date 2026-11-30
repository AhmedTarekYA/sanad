<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmUser;
use App\Models\Sanad\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CrmSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00', 'UTC'));
    }

    public function test_header_displays_remaining_days_and_expiry_date(): void
    {
        $user = CrmUser::factory()->create(['subscription_ends_at' => now()->addDays(2)->addHours(3)]);

        $this->actingAs($user, 'crm')
            ->get(route('crm.dashboard'))
            ->assertSee(trans_choice('crm_subscription.days_remaining', 3, ['count' => 3]))
            ->assertSee('datetime="2026-12-03T15:00:00+00:00"', false)
            ->assertSee('2026/12/03')
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_final_partial_day_is_displayed_as_one_day(): void
    {
        $user = CrmUser::factory()->create(['subscription_ends_at' => now()->addHour()]);

        $this->actingAs($user, 'crm')->getJson(route('crm.subscription.status'))
            ->assertJsonPath('remaining_days', 1)
            ->assertJsonPath('expired', false);
    }

    public function test_accounts_without_an_expiry_keep_access_and_display_no_expiry(): void
    {
        $user = CrmUser::factory()->create(['subscription_ends_at' => null]);

        $this->actingAs($user, 'crm')->get(route('crm.dashboard'))
            ->assertSee(__('crm_subscription.unlimited'));

        $this->getJson(route('crm.subscription.status'))
            ->assertJsonPath('remaining_days', null)
            ->assertJsonPath('ends_at', null)
            ->assertJsonPath('expired', false);
    }

    public function test_open_sessions_lose_access_at_the_exact_expiry_even_for_admins(): void
    {
        $user = CrmUser::factory()->create([
            'role' => 'admin',
            'subscription_ends_at' => now()->addSecond(),
        ]);

        $this->actingAs($user, 'crm')->get(route('crm.dashboard'))->assertOk();
        $this->travel(1)->seconds();

        $this->get(route('crm.dashboard'))->assertRedirect(route('crm.subscription.expired'));
        $this->getJson(route('crm.whatsapp_chat.conversations'))
            ->assertPaymentRequired()
            ->assertJsonPath('code', 'subscription_expired')
            ->assertJsonPath('redirect_url', route('crm.subscription.expired'));
        $this->postJson(route('crm.crm_sales.store'), ['customer_name' => 'Blocked sale'])
            ->assertPaymentRequired();
        $this->assertDatabaseCount('crm_sales', 0);
        $this->getJson(route('crm.subscription.status'))
            ->assertJsonPath('remaining_days', 0)
            ->assertJsonPath('expired', true);
    }

    public function test_expired_accounts_with_restricted_permissions_can_view_renewal_and_logout(): void
    {
        $user = CrmUser::factory()->expired()->create(['permissions' => []]);

        $this->actingAs($user, 'crm')->get(route('crm.subscription.expired'))
            ->assertViewIs('crm.subscription-expired')
            ->assertSee(__('crm_subscription.contact_support'))
            ->assertSee(__('crm_subscription.encouragement'))
            ->assertDontSee('class="pc-sidebar', false);

        $this->post(route('crm.logout'))->assertRedirect('/login');
        $this->assertGuest('crm');
    }

    public function test_expired_accounts_receive_renewal_destination_after_valid_json_login(): void
    {
        $user = CrmUser::factory()->expired()->create();

        $this->postJson(route('crm.login.attempt'), ['email' => $user->email, 'password' => 'password'])
            ->assertJsonPath('data.url', route('crm.subscription.expired'));
        $this->assertAuthenticatedAs($user, 'crm');
        $this->get(route('crm.whatsapp_contacts'))->assertRedirect(route('crm.subscription.expired'));
    }

    public function test_expired_account_password_is_still_required(): void
    {
        $user = CrmUser::factory()->expired()->create();

        $this->postJson(route('crm.login.attempt'), ['email' => $user->email, 'password' => 'incorrect'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->assertGuest('crm');
    }

    public function test_updating_the_subscription_restores_access_for_the_same_session(): void
    {
        $user = CrmUser::factory()->expired()->create();
        $this->actingAs($user, 'crm')->get(route('crm.dashboard'))
            ->assertRedirect(route('crm.subscription.expired'));

        $user->update(['subscription_ends_at' => now()->addDays(30)]);

        $this->get(route('crm.subscription.expired', ['check' => 1]))->assertRedirect(route('crm.dashboard'));
        $this->get(route('crm.dashboard'))->assertOk();
        $this->getJson(route('crm.subscription.status'))->assertJsonPath('remaining_days', 30);
    }

    public function test_shortening_the_expiry_from_admin_settings_blocks_an_existing_session(): void
    {
        $user = CrmUser::factory()->create();
        $this->actingAs($user, 'crm')->get(route('crm.dashboard'))->assertOk();

        $user->update(['subscription_ends_at' => now()->subMinute()]);

        $this->get(route('crm.whatsapp_chat'))->assertRedirect(route('crm.subscription.expired'));
    }

    public function test_renewal_uses_support_contacts_from_the_main_settings(): void
    {
        Setting::query()->create(['whatsapp' => '+20 100 000 0000', 'email' => 'support@example.test']);
        $user = CrmUser::factory()->expired()->create();

        $this->actingAs($user, 'crm')->get(route('crm.subscription.expired'))
            ->assertSee('https://wa.me/201000000000?text=', false)
            ->assertSee('mailto:support@example.test', false)
            ->assertSee(rawurlencode($user->email), false);
    }

    public function test_renewal_falls_back_to_email_and_explains_when_renewal_is_pending(): void
    {
        Setting::query()->create(['whatsapp' => '#', 'email' => 'billing@example.test']);
        $user = CrmUser::factory()->expired()->create();

        $this->actingAs($user, 'crm')->get(route('crm.subscription.expired', ['check' => 1]))
            ->assertSee('mailto:billing@example.test?subject=', false)
            ->assertSee(__('crm_subscription.renewal_pending'));
    }

    public function test_subscription_routes_require_authentication(): void
    {
        $this->get(route('crm.subscription.expired'))->assertRedirect(route('crm.login'));
        $this->getJson(route('crm.subscription.status'))->assertUnauthorized();
    }

    public function test_inactive_sessions_cannot_bypass_access_checks_through_subscription_status(): void
    {
        $user = CrmUser::factory()->inactive()->create();

        $this->actingAs($user, 'crm')->getJson(route('crm.subscription.status'))->assertUnauthorized();
        $this->assertGuest('crm');
    }

    public function test_active_accounts_are_redirected_away_from_the_expired_page(): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->get(route('crm.subscription.expired'))->assertRedirect(route('crm.dashboard'));
    }
}
