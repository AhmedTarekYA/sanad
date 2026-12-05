<?php

namespace Tests\Feature;

use App\Enums\AdminTypeisEnum;
use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBroadcast;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sanad\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class DashboardCrmUserProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            TrackVisitor::class,
            LaravelLocalizationRedirectFilter::class,
            LocaleSessionRedirect::class,
        ]);
        Http::preventStrayRequests();
    }

    public function test_the_dashboard_displays_the_fixed_crm_login_link_with_a_copy_button(): void
    {
        $this->actingAs($this->admin(), 'admin')->get(route('crm-users.index'))
            ->assertOk()
            ->assertSee('id="copy-crm-login-link"', false)
            ->assertSee(__('crm_user_profile.crm_link'))
            ->assertSee('readonly value="https://crm.sanadcx.com/login"', false)
            ->assertSee('id="crm-login-copy-status"', false);
    }

    public function test_the_dashboard_list_only_contains_primary_accounts_and_profile_links(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'agent']);
        $otherOwner = CrmUser::factory()->create(['role' => 'admin']);
        $member = CrmUser::factory()->inTenant($owner)->create(['role' => 'admin']);

        $response = $this->actingAs($this->admin(), 'admin')
            ->getJson(route('crm-users.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['email' => $member->email]);

        $rows = collect($response->json('data'))->keyBy('id');
        $this->assertStringContainsString(route('crm-users.show', $owner), $rows[$owner->id]['actions']);
        $this->assertStringContainsString(__('crm_user_profile.title'), $rows[$otherOwner->id]['actions']);
    }

    public function test_status_and_date_filters_remain_scoped_to_primary_accounts(): void
    {
        $owner = CrmUser::factory()->create(['created_at' => '2026-11-15 12:00:00']);
        CrmUser::factory()->inTenant($owner)->create(['created_at' => '2026-11-15 12:00:00']);
        CrmUser::factory()->inactive()->create(['created_at' => '2026-11-15 12:00:00']);
        CrmUser::factory()->create(['created_at' => '2026-10-01 12:00:00']);

        $this->actingAs($this->admin(), 'admin')->getJson(route('crm-users.index', [
            'status' => '1', 'date_from' => '2026-11-01', 'date_to' => '2026-11-30',
        ]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.id', $owner->id);
    }

    public function test_the_profile_aggregates_only_the_requested_tenant_including_member_sales(): void
    {
        $owner = CrmUser::factory()->create(['name' => 'Primary customer']);
        $member = CrmUser::factory()->inTenant($owner)->create(['name' => 'Tenant employee']);
        CrmUser::factory()->inTenant($owner)->inactive()->create();
        $otherOwner = CrmUser::factory()->create(['name' => 'Other primary customer']);
        $otherMember = CrmUser::factory()->inTenant($otherOwner)->create(['name' => 'Private employee']);
        $teamMember = CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Tenant specialist', 'session_duration' => 30, 'is_active' => true]);
        CrmTeamMember::query()->create(['crm_user_id' => $otherOwner->id, 'name' => 'Private specialist']);
        $teamMember->schedules()->create(['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true]);
        $teamMember->schedules()->create(['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => false]);
        WhatsappContact::query()->create(['crm_user_id' => $owner->id, 'name' => 'Tenant contact', 'wa_id' => '201000000001']);
        WhatsappContact::query()->create(['crm_user_id' => $otherOwner->id, 'wa_id' => '201000000002']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001', 'status' => 'open', 'unread_count' => 3]);
        $privateConversation = WhatsappConversation::query()->create(['crm_user_id' => $otherOwner->id, 'wa_id' => '201000000002']);
        foreach (['in', 'out'] as $direction) {
            WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'direction' => $direction]);
        }
        WhatsappMessage::query()->create(['crm_user_id' => $otherOwner->id, 'conversation_id' => $privateConversation->id, 'direction' => 'in']);
        CrmOffer::factory()->for($owner, 'crmUser')->create();
        CrmOffer::factory()->offer()->for($owner, 'crmUser')->create(['ends_at' => today()->subDay()]);
        CrmOffer::factory()->offer()->for($otherOwner, 'crmUser')->create();
        CrmSale::query()->create(['crm_user_id' => $owner->id, 'price' => '10.25']);
        CrmSale::query()->create(['crm_user_id' => $member->id, 'price' => '20.50']);
        CrmSale::query()->create(['crm_user_id' => $otherMember->id, 'price' => '999.00']);
        WhatsappBroadcast::query()->create(['crm_user_id' => $owner->id, 'title' => 'Tenant campaign', 'status' => 'sent']);
        WhatsappBroadcast::query()->create(['crm_user_id' => $otherOwner->id, 'title' => 'Private campaign', 'status' => 'sent']);
        WhatsappBusinessSetting::query()->create(['crm_user_id' => $owner->id, 'name' => 'Tenant connection', 'is_active' => true, 'access_token' => 'secret-access-token', 'app_secret' => 'secret-app-key']);
        WhatsappBusinessSetting::query()->create(['crm_user_id' => $otherOwner->id, 'name' => 'Private connection']);
        CrmAiAssistant::factory()->for($owner, 'crmUser')->create(['description' => 'Private assistant content', 'documents' => [['id' => 'test', 'name' => 'Secret document.pdf', 'path' => 'private/secret.pdf']]]);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('crm-users.show', $owner))
            ->assertOk()->assertViewIs('sanad.crm-users.show')
            ->assertSee('Primary customer')->assertSee('Tenant employee')->assertSee('Tenant specialist')->assertSee('Tenant connection')
            ->assertDontSee('Private employee')->assertDontSee('Private specialist')->assertDontSee('Private connection')
            ->assertDontSee('secret-access-token')->assertDontSee('secret-app-key')->assertDontSee('Private assistant content')->assertDontSee('Secret document.pdf');

        $this->assertSame(1, $response->viewData('teamMembers')->first()->schedules_count);
        $stats = $response->viewData('statistics');
        $this->assertSame(2, $stats['users']);
        $this->assertSame(1, $stats['active_users']);
        $this->assertSame(1, $stats['team']);
        $this->assertSame(1, $stats['active_team']);
        $this->assertSame(1, $stats['contacts']);
        $this->assertSame(2, $stats['messages']);
        $this->assertSame(1, $stats['inbound_messages']);
        $this->assertSame(1, $stats['outbound_messages']);
        $this->assertSame(3, $stats['unread_messages']);
        $this->assertSame(1, $stats['conversations']);
        $this->assertSame(1, $stats['products']);
        $this->assertSame(1, $stats['offers']);
        $this->assertSame(1, $stats['expired_offers']);
        $this->assertSame(2, $stats['sales']);
        $this->assertSame('30.75', $stats['sales_total']);
        $this->assertSame(1, $stats['broadcasts']);
        $this->assertSame(1, $stats['sent_broadcasts']);
        $this->assertSame(1, $stats['whatsapp_accounts']);
        $this->assertSame(1, $stats['active_whatsapp_accounts']);
        $this->assertSame(1, $stats['assistant_documents']);
    }

    public function test_empty_and_expired_primary_accounts_have_a_readable_profile(): void
    {
        $owner = CrmUser::factory()->expired()->create();

        $response = $this->actingAs($this->admin(), 'admin')->get(route('crm-users.show', $owner))
            ->assertOk()->assertSee(__('crm_user_profile.no_users'))->assertSee(__('crm_user_profile.no_team'))
            ->assertSee(__('crm_user_profile.no_accounts'))->assertSee(__('crm_user_profile.subscription_expired'));

        $this->assertSame(0, $response->viewData('statistics')['messages']);
        $this->assertSame(0, $response->viewData('statistics')['sales']);
        $this->assertTrue($response->viewData('subscription')['expired']);
    }

    public function test_staff_and_team_have_independent_pagination(): void
    {
        $owner = CrmUser::factory()->create();
        CrmUser::factory()->inTenant($owner)->count(16)->create();
        foreach (range(1, 16) as $number) {
            CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => 'Specialist '.$number]);
        }

        $response = $this->actingAs($this->admin(), 'admin')->get(route('crm-users.show', [$owner, 'users_page' => 2]))->assertOk();

        $this->assertSame(2, $response->viewData('tenantUsers')->currentPage());
        $this->assertSame(1, $response->viewData('tenantUsers')->count());
        $this->assertSame(1, $response->viewData('teamMembers')->currentPage());
        $this->assertSame(15, $response->viewData('teamMembers')->count());
        $response->assertSee('users_page=2', false)->assertSee('team_page=2', false);
    }

    public function test_employee_ids_cannot_be_used_as_primary_account_profiles_or_management_targets(): void
    {
        $owner = CrmUser::factory()->create();
        $member = CrmUser::factory()->inTenant($owner)->create();

        $this->actingAs($this->admin(), 'admin')->get(route('crm-users.show', $member))->assertNotFound();
        $this->getJson(route('crm-users.edit', $member), ['X-Requested-With' => 'XMLHttpRequest'])->assertNotFound();
        $this->deleteJson(route('crm-users.destroy', $member))->assertNotFound();
        $this->assertModelExists($member);
    }

    public function test_profiles_require_dashboard_authentication_and_read_permission(): void
    {
        $owner = CrmUser::factory()->create();
        $this->get(route('crm-users.show', $owner))->assertRedirect(route('admin.form.login'));
        $admin = $this->admin(AdminTypeisEnum::Employee);
        $this->actingAs($admin, 'admin')->get(route('crm-users.show', $owner))->assertForbidden();
        $this->getJson(route('crm-users.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_read_only_dashboard_admins_can_open_profiles_without_edit_or_delete_buttons(): void
    {
        $owner = CrmUser::factory()->create();
        $admin = $this->admin(AdminTypeisEnum::Employee);
        $role = Role::query()->create(['name' => 'crm-reader']);
        $permission = Permission::query()->create(['name' => 'crm-users-read']);
        $role->permissions()->attach($permission->id);
        $admin->assignRole($role->id);

        $this->actingAs($admin, 'admin')->get(route('crm-users.show', $owner))->assertOk();
        $response = $this->getJson(route('crm-users.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $actions = $response->json('data.0.actions');
        $this->assertStringContainsString(route('crm-users.show', $owner), $actions);
        $this->assertStringNotContainsString('editButton', $actions);
        $this->assertStringNotContainsString('deleteButton', $actions);
    }

    public function test_profile_names_are_escaped(): void
    {
        $name = '<script>alert("profile")</script>';
        $owner = CrmUser::factory()->create(['name' => $name]);
        CrmUser::factory()->inTenant($owner)->create(['name' => '<script>alert("employee")</script>']);

        $this->actingAs($this->admin(), 'admin')->get(route('crm-users.show', $owner))
            ->assertSee($name)->assertDontSee($name, false)
            ->assertDontSee('<script>alert("employee")</script>', false);
    }

    public function test_platform_created_accounts_are_primary_tenant_administrators(): void
    {
        $this->actingAs($this->admin(), 'admin')->postJson(route('crm-users.store'), [
            'name' => 'New tenant', 'email' => 'new-tenant@example.test', 'password' => 'secret-password', 'is_active' => true,
        ])->assertSuccessful();

        $this->assertDatabaseHas('crm_users', ['email' => 'new-tenant@example.test', 'tenant_owner_id' => null, 'role' => 'admin']);
    }

    private function admin(AdminTypeisEnum $type = AdminTypeisEnum::Developer): Admin
    {
        return Admin::query()->create([
            'name' => 'Platform admin', 'email' => fake()->unique()->safeEmail(), 'phone' => fake()->unique()->numerify('010########'),
            'password' => bcrypt('password'), 'admin_type' => $type->value,
        ]);
    }
}
