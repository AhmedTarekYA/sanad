<?php

namespace Tests\Feature;

use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrmTeamMemberNameTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string}> */
    public static function duplicateNames(): array
    {
        return [
            'same name' => ['أحمد محمد'],
            'surrounding whitespace' => ['  أحمد محمد  '],
        ];
    }

    #[DataProvider('duplicateNames')]
    public function test_duplicate_names_in_the_same_account_are_rejected_with_a_clear_message(string $name): void
    {
        $user = CrmUser::factory()->create();
        $this->createMember($user, 'أحمد محمد');

        $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'ar'])
            ->postJson(route('crm.team.store'), ['name' => $name, 'session_duration' => 30])
            ->assertUnprocessable()
            ->assertJsonPath('data.name.0', 'يوجد عضو في الفريق بهذا الاسم بالفعل. يرجى استخدام اسم مختلف.');

        $this->assertDatabaseCount('crm_team_members', 1);
    }

    public function test_the_same_name_is_allowed_in_another_account(): void
    {
        $otherUser = CrmUser::factory()->create();
        $this->createMember($otherUser, 'أحمد محمد');
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->postJson(route('crm.team.store'), [
            'name' => 'أحمد محمد', 'session_duration' => 30,
        ])->assertCreated();

        $this->assertDatabaseHas('crm_team_members', ['crm_user_id' => $user->id, 'name' => 'أحمد محمد']);
        $this->assertDatabaseCount('crm_team_members', 2);
    }

    public function test_a_member_can_be_edited_without_changing_their_name(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user, 'أحمد محمد');

        $this->actingAs($user, 'crm')->putJson(route('crm.team.update', $member), [
            'name' => 'أحمد محمد', 'session_duration' => 45,
        ])->assertOk();

        $this->assertDatabaseHas('crm_team_members', ['id' => $member->id, 'name' => 'أحمد محمد', 'session_duration' => 45]);
    }

    public function test_renaming_a_member_to_an_existing_name_in_the_account_is_rejected(): void
    {
        $user = CrmUser::factory()->create();
        $this->createMember($user, 'أحمد محمد');
        $member = $this->createMember($user, 'علي حسن');

        $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'ar'])
            ->putJson(route('crm.team.update', $member), ['name' => 'أحمد محمد', 'session_duration' => 30])
            ->assertUnprocessable()
            ->assertJsonPath('data.name.0', 'يوجد عضو في الفريق بهذا الاسم بالفعل. يرجى استخدام اسم مختلف.');

        $this->assertDatabaseHas('crm_team_members', ['id' => $member->id, 'name' => 'علي حسن']);
        $this->assertDatabaseCount('crm_team_members', 2);
    }

    public function test_forged_owner_or_id_fields_do_not_bypass_duplicate_validation_on_creation(): void
    {
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user, 'أحمد محمد');
        $otherUser = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->postJson(route('crm.team.store'), [
            'name' => 'أحمد محمد', 'session_duration' => 30,
            'crm_user_id' => $otherUser->id, 'id' => $member->id,
        ])->assertUnprocessable();

        $this->assertDatabaseCount('crm_team_members', 1);
    }

    public function test_a_member_can_be_renamed_to_a_name_used_only_in_another_account(): void
    {
        $otherUser = CrmUser::factory()->create();
        $this->createMember($otherUser, 'أحمد محمد');
        $user = CrmUser::factory()->create();
        $member = $this->createMember($user, 'علي حسن');

        $this->actingAs($user, 'crm')->putJson(route('crm.team.update', $member), [
            'name' => 'أحمد محمد', 'session_duration' => 30,
        ])->assertOk();

        $this->assertDatabaseHas('crm_team_members', ['id' => $member->id, 'name' => 'أحمد محمد']);
    }

    private function createMember(CrmUser $user, string $name): CrmTeamMember
    {
        return CrmTeamMember::query()->create([
            'crm_user_id' => $user->id, 'name' => $name, 'session_duration' => 30,
        ]);
    }
}
