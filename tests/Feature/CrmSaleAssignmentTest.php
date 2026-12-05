<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmTeamMemberSchedule;
use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrmSaleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
    }

    /** @return array<string, array{bool, ?string}> */
    public static function optionalAssignments(): array
    {
        return [
            'neither field' => [false, null],
            'team member only' => [true, null],
            'appointment only' => [false, '2026-12-10T12:30:00Z'],
            'both fields' => [true, '2026-12-10T12:30:00Z'],
        ];
    }

    #[DataProvider('optionalAssignments')]
    public function test_team_member_and_appointment_are_independently_optional(bool $assignTeamMember, ?string $appointment): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $teamMember = $this->teamMember($owner);
        if ($assignTeamMember && $appointment !== null) {
            $this->schedule($teamMember, 4);
        }
        $assignment = [];
        if ($assignTeamMember) {
            $assignment['team_member_id'] = $teamMember->id;
        }
        if ($appointment !== null) {
            $assignment['appointment_at'] = $appointment;
        }

        $response = $this->actingAs($employee, 'crm')->postJson(route('crm.crm_sales.store'), [
            'customer_name' => 'Customer', ...$assignment,
        ])->assertJsonPath('code', 201);

        $this->assertDatabaseHas('crm_sales', [
            'id' => $response->json('data.sale.id'),
            'crm_user_id' => $employee->id,
            'team_member_id' => $assignTeamMember ? $teamMember->id : null,
            'appointment_at' => $appointment === null ? null : '2026-12-10 12:30:00',
        ]);
    }

    public function test_assignments_can_be_changed_and_explicitly_cleared(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $first = $this->teamMember($owner, 'First specialist');
        $second = $this->teamMember($owner, 'Second specialist');
        $this->schedule($first, 4);
        $this->schedule($second, 5);
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id, 'team_member_id' => $first->id, 'appointment_at' => '2026-12-10 12:30:00']);

        $this->actingAs($employee, 'crm')->putJson(route('crm.crm_sales.update', $sale), [
            'team_member_id' => $second->id, 'appointment_at' => '2026-12-11T10:00:00Z',
        ])->assertJsonPath('data.sale.team_member.id', $second->id);
        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'team_member_id' => $second->id, 'appointment_at' => '2026-12-11 10:00:00']);

        $this->putJson(route('crm.crm_sales.update', $sale), ['team_member_id' => '', 'appointment_at' => ''])
            ->assertJsonPath('data.sale.team_member_id', null)->assertJsonPath('data.sale.appointment_at', null);
        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'team_member_id' => null, 'appointment_at' => null]);
    }

    public function test_edits_that_omit_the_optional_fields_preserve_the_existing_assignment(): void
    {
        $owner = CrmUser::factory()->create();
        $teamMember = $this->teamMember($owner);
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id, 'team_member_id' => $teamMember->id, 'appointment_at' => '2026-12-10 12:30:00']);

        $this->actingAs($owner, 'crm')->putJson(route('crm.crm_sales.update', $sale), ['customer_name' => 'Renamed customer'])
            ->assertJsonPath('data.sale.team_member_id', $teamMember->id);

        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'team_member_id' => $teamMember->id, 'appointment_at' => '2026-12-10 12:30:00']);
    }

    public function test_foreign_tenant_team_members_cannot_be_assigned_on_create_or_update(): void
    {
        $owner = CrmUser::factory()->create(['role' => 'admin']);
        $teamMember = $this->teamMember(CrmUser::factory()->create());
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id]);

        $this->actingAs($owner, 'crm')->postJson(route('crm.crm_sales.store'), ['team_member_id' => $teamMember->id])
            ->assertUnprocessable()->assertJsonStructure(['data' => ['team_member_id']]);
        $this->putJson(route('crm.crm_sales.update', $sale), ['team_member_id' => $teamMember->id])
            ->assertUnprocessable()->assertJsonStructure(['data' => ['team_member_id']]);
        $this->assertDatabaseCount('crm_sales', 1);
        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'team_member_id' => null]);
    }

    public function test_invalid_appointments_and_nonexistent_team_members_are_rejected(): void
    {
        $owner = CrmUser::factory()->create();

        $this->actingAs($owner, 'crm')->postJson(route('crm.crm_sales.store'), [
            'team_member_id' => 999999, 'appointment_at' => 'not-a-date',
        ])->assertUnprocessable()->assertJsonStructure(['data' => ['team_member_id', 'appointment_at']]);

        $this->assertDatabaseCount('crm_sales', 0);
    }

    public function test_sale_forms_only_offer_tenant_team_members_and_show_saved_values(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $teamMember = $this->teamMember($owner, 'Our specialist');
        $this->teamMember(CrmUser::factory()->create(), 'Private specialist');
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id, 'team_member_id' => $teamMember->id, 'appointment_at' => '2026-12-10 12:30:00']);

        $this->actingAs($employee, 'crm')->get(route('crm.crm_sales.create'))
            ->assertOk()->assertSee('Our specialist')->assertDontSee('Private specialist')
            ->assertSee('name="team_member_id"', false)->assertSee('name="appointment_at"', false);
        $this->get(route('crm.crm_sales.edit', $sale))
            ->assertOk()->assertSee('value="'.$teamMember->id.'" selected', false)
            ->assertSee('data-initial-appointment="2026-12-10T12:30:00+00:00"', false)
            ->assertDontSee('Private specialist');
    }

    public function test_sales_list_distinguishes_the_creator_assignee_appointment_and_creation_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5)->setTime(9, 0));
        $owner = CrmUser::factory()->create(['name' => 'Owner']);
        $employee = CrmUser::factory()->inTenant($owner)->create(['name' => 'Sales employee']);
        $teamMember = $this->teamMember($owner, 'Execution specialist');
        $sale = CrmSale::query()->create([
            'crm_user_id' => $employee->id, 'team_member_id' => $teamMember->id,
            'appointment_at' => '2026-12-10 12:30:00',
        ]);

        $this->actingAs($owner, 'crm')->getJson(route('crm.crm_sales.index'))
            ->assertJsonPath('data.items.0.id', $sale->id)
            ->assertJsonPath('data.items.0.crm_user.name', 'Sales employee')
            ->assertJsonPath('data.items.0.team_member.name', 'Execution specialist')
            ->assertJsonPath('data.items.0.appointment_at', '2026-12-10T12:30:00.000000Z')
            ->assertJsonPath('data.items.0.created_at', '2026-12-05T09:00:00.000000Z');
        $this->get(route('crm.crm_sales.index'))
            ->assertSee(__('crm_sales_fields.assignee'))->assertSee(__('crm_sales_fields.appointment_at'))->assertSee(__('created_at'));
    }

    public function test_appointment_offsets_are_normalized_to_utc(): void
    {
        $owner = CrmUser::factory()->create();

        $response = $this->actingAs($owner, 'crm')->postJson(route('crm.crm_sales.store'), [
            'appointment_at' => '2026-12-10T14:30:00+02:00',
        ])->assertJsonPath('data.sale.appointment_at', '2026-12-10T12:30:00.000000Z');

        $this->assertDatabaseHas('crm_sales', ['id' => $response->json('data.sale.id'), 'appointment_at' => '2026-12-10 12:30:00']);
    }

    public function test_assigned_appointments_only_use_the_team_members_scheduled_slots(): void
    {
        $owner = CrmUser::factory()->create();
        $employee = CrmUser::factory()->inTenant($owner)->create();
        $teamMember = $this->teamMember($owner);
        $this->schedule($teamMember, 4, '09:00', '10:00');

        $this->actingAs($employee, 'crm')->getJson(route('crm.team.appointment_slots', [
            'id' => $teamMember->id,
            'date' => '2026-12-10',
            'timezone' => 'Africa/Cairo',
        ]))->assertOk()
            ->assertJsonPath('data.slots.0.label', '09:00')
            ->assertJsonPath('data.slots.0.value', '2026-12-10T07:00:00+00:00')
            ->assertJsonPath('data.slots.1.label', '09:30')
            ->assertJsonCount(2, 'data.slots');

        $this->postJson(route('crm.crm_sales.store'), [
            'team_member_id' => $teamMember->id,
            'appointment_at' => '2026-12-10T08:00:00Z',
            'timezone' => 'Africa/Cairo',
        ])->assertUnprocessable()->assertJsonStructure(['data' => ['appointment_at']]);

        $this->postJson(route('crm.crm_sales.store'), [
            'team_member_id' => $teamMember->id,
            'appointment_at' => '2026-12-10T07:15:00Z',
            'timezone' => 'Africa/Cairo',
        ])->assertUnprocessable()->assertJsonStructure(['data' => ['appointment_at']]);

        $this->postJson(route('crm.crm_sales.store'), [
            'team_member_id' => $teamMember->id,
            'appointment_at' => '2026-12-10T07:30:00Z',
            'timezone' => 'Africa/Cairo',
        ])->assertJsonPath('code', 201);
    }

    public function test_deleting_an_assigned_team_member_keeps_the_sale_and_its_appointment(): void
    {
        $owner = CrmUser::factory()->create();
        $teamMember = $this->teamMember($owner);
        $sale = CrmSale::query()->create(['crm_user_id' => $owner->id, 'team_member_id' => $teamMember->id, 'appointment_at' => '2026-12-10 12:30:00']);

        $this->actingAs($owner, 'crm')->deleteJson(route('crm.team.destroy', $teamMember))->assertSuccessful();

        $this->assertDatabaseHas('crm_sales', ['id' => $sale->id, 'team_member_id' => null, 'appointment_at' => '2026-12-10 12:30:00']);
        $this->getJson(route('crm.crm_sales.index'))->assertJsonPath('data.items.0.team_member', null);
    }

    private function teamMember(CrmUser $owner, string $name = 'Specialist'): CrmTeamMember
    {
        return CrmTeamMember::query()->create(['crm_user_id' => $owner->id, 'name' => $name, 'is_active' => true, 'session_duration' => 30]);
    }

    private function schedule(CrmTeamMember $member, int $dayOfWeek, string $startTime = '09:00', string $endTime = '17:00'): void
    {
        CrmTeamMemberSchedule::query()->create([
            'team_member_id' => $member->id,
            'day_of_week' => $dayOfWeek,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_active' => true,
        ]);
    }
}
