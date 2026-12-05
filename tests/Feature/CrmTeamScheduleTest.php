<?php

namespace Tests\Feature;

use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmTeamScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_schedule_can_be_saved_and_updated_as_json(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);
        $schedules = array_map(fn (int $day): array => [
            'day_of_week' => $day,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_active' => $day < 5,
        ], range(0, 6));

        $this->actingAs($user, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => $schedules])
            ->assertOk();

        $this->assertDatabaseCount('crm_team_member_schedules', 5);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id,
            'day_of_week' => 0,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_active' => true,
        ]);

        $schedules[0]['start_time'] = '10:00';
        $schedules[0]['is_active'] = false;
        $this->putJson(route('crm.team.schedule.update', $member), ['schedules' => $schedules])
            ->assertOk();

        $this->assertDatabaseCount('crm_team_member_schedules', 5);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id,
            'day_of_week' => 0,
            'start_time' => '09:00',
            'is_active' => false,
        ]);
    }

    public function test_missing_schedule_has_a_readable_arabic_error(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);

        $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'ar'])
            ->putJson(route('crm.team.schedule.update', $member), [])
            ->assertUnprocessable()
            ->assertJsonPath('data.schedules.0', 'تعذر قراءة جدول المواعيد. حدّث الصفحة وحاول الحفظ مرة أخرى.');

        $this->assertDatabaseCount('crm_team_member_schedules', 0);
    }

    public function test_end_time_before_start_time_has_a_readable_arabic_error(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);

        $response = $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'ar'])
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [[
                'day_of_week' => 0,
                'start_time' => '17:00',
                'end_time' => '09:00',
                'is_active' => true,
            ]]]);

        $response->assertUnprocessable()
            ->assertJsonFragment([
                'schedules.0.end_time' => ['يجب أن يكون وقت الانتهاء ليوم الأحد بعد وقت البدء.'],
            ]);
        $this->assertDatabaseCount('crm_team_member_schedules', 0);
    }

    public function test_another_users_schedule_cannot_be_changed(): void
    {
        $owner = CrmUser::factory()->create();
        $member = $this->createMember($owner);
        $otherUser = CrmUser::factory()->create();

        $this->actingAs($otherUser, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [[
                'day_of_week' => 0,
                'start_time' => '09:00',
                'end_time' => '17:00',
                'is_active' => true,
            ]]])
            ->assertNotFound();

        $this->assertDatabaseCount('crm_team_member_schedules', 0);
    }

    public function test_only_two_selected_days_can_be_saved_without_other_days(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);

        $this->actingAs($user, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [
                ['day_of_week' => 0, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true],
                ['day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '16:00', 'is_active' => true],
            ]])->assertOk();

        $this->assertDatabaseCount('crm_team_member_schedules', 2);
        $this->get(route('crm.team.schedule', $member))->assertOk()
            ->assertSee('id="crm-schedule-day-0"', false)
            ->assertSee('id="crm-schedule-day-1"', false);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 0, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 1, 'is_active' => true,
        ]);
    }

    public function test_unselected_previously_working_days_are_disabled(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);
        $member->schedules()->create([
            'day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true,
        ]);

        $this->actingAs($user, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [
                ['day_of_week' => 0, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true],
            ]])->assertOk();

        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 2, 'is_active' => false,
        ]);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 0, 'is_active' => true,
        ]);
    }

    public function test_all_days_can_be_disabled_with_an_empty_schedule(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);
        $member->schedules()->create([
            'day_of_week' => 0, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true,
        ]);

        $this->actingAs($user, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => []])
            ->assertOk();

        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 0, 'is_active' => false,
        ]);
    }

    public function test_disabled_days_do_not_require_valid_hours(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);

        $this->actingAs($user, 'crm')
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [
                ['day_of_week' => 0, 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true],
                ['day_of_week' => 1, 'is_active' => false],
                ['day_of_week' => 2, 'start_time' => 'invalid', 'end_time' => null, 'is_active' => false],
            ]])->assertOk();

        $this->assertDatabaseCount('crm_team_member_schedules', 1);
        $this->assertDatabaseHas('crm_team_member_schedules', [
            'team_member_id' => $member->id, 'day_of_week' => 0, 'is_active' => true,
        ]);
    }

    public function test_missing_active_day_hours_identifies_the_day_in_arabic(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user);

        $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'ar'])
            ->putJson(route('crm.team.schedule.update', $member), ['schedules' => [
                ['day_of_week' => 1, 'start_time' => '', 'end_time' => '', 'is_active' => true],
            ]])->assertUnprocessable()->assertJsonFragment([
                'schedules.0.start_time' => ['يرجى إدخال وقت البدء ليوم الاثنين.'],
                'schedules.0.end_time' => ['يرجى إدخال وقت الانتهاء ليوم الاثنين.'],
            ]);

        $this->assertDatabaseCount('crm_team_member_schedules', 0);
    }

    private function createMember(CrmUser $user): CrmTeamMember
    {
        return CrmTeamMember::query()->create([
            'crm_user_id' => $user->id,
            'name' => 'Schedule test member',
            'session_duration' => 30,
            'is_active' => true,
        ]);
    }
}
