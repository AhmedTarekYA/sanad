<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrmTeamPhotoTest extends TestCase
{
    use RefreshDatabase;

    private string $testStoragePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
        $this->testStoragePath = sys_get_temp_dir().'/sanad-team-photo-tests-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->testStoragePath);
        config(['filesystems.disks.public.root' => $this->testStoragePath.'/app/public']);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->testStoragePath);

        parent::tearDown();
    }

    public function test_uploaded_photo_is_shown_without_a_public_path_symlink(): void
    {
        $user = CrmUser::factory()->create();

        $response = $this->actingAs($user, 'crm')->post(route('crm.team.store'), [
            'name' => 'Photo test member',
            'session_duration' => 30,
            'photo' => UploadedFile::fake()->image('avatar.png'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $path = $response->json('member.photo');
        Storage::disk('public')->assertExists($path);
        $this->assertFileDoesNotExist(public_path('storage/'.$path));
        $response->assertJsonPath('member.photo_url', asset('storage/'.$path));
        $this->getJson(route('crm.team.index'))
            ->assertJsonPath('data.members.0.photo_url', asset('storage/'.$path));
    }

    public function test_replacing_a_photo_returns_the_new_photo_url(): void
    {
        $user = CrmUser::factory()->create();
        $member = CrmTeamMember::query()->create([
            'crm_user_id' => $user->id,
            'name' => 'Photo test member',
            'session_duration' => 30,
            'photo' => 'crm/team/original.png',
        ]);
        Storage::disk('public')->put($member->photo, 'original');

        $response = $this->actingAs($user, 'crm')->post(route('crm.team.update', $member), [
            '_method' => 'PUT',
            'name' => 'Photo test member',
            'session_duration' => 30,
            'photo' => UploadedFile::fake()->image('replacement.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $path = $response->json('member.photo');
        $this->assertNotSame('crm/team/original.png', $path);
        Storage::disk('public')->assertExists($path);
        $response->assertJsonPath('member.photo_url', asset('storage/'.$path));
    }

    public function test_editing_without_a_new_upload_preserves_the_photo(): void
    {
        $user = CrmUser::factory()->create();
        $member = CrmTeamMember::query()->create([
            'crm_user_id' => $user->id,
            'name' => 'Photo test member',
            'session_duration' => 30,
            'photo' => 'crm/team/existing.png',
        ]);
        Storage::disk('public')->put($member->photo, 'existing');

        $this->actingAs($user, 'crm')->putJson(route('crm.team.update', $member), [
            'name' => 'Updated member',
            'session_duration' => 30,
        ])->assertOk()
            ->assertJsonPath('member.photo', 'crm/team/existing.png')
            ->assertJsonPath('member.photo_url', asset('storage/crm/team/existing.png'));

        Storage::disk('public')->assertExists('crm/team/existing.png');
    }

    public function test_missing_photo_uses_the_existing_default_image(): void
    {
        $user = CrmUser::factory()->create();
        CrmTeamMember::query()->create([
            'crm_user_id' => $user->id,
            'name' => 'Photo test member',
            'photo' => 'crm/team/missing.png',
        ]);

        $this->actingAs($user, 'crm')->getJson(route('crm.team.index'))
            ->assertJsonPath('data.members.0.photo_url', asset('default/no_image.png'));
    }
}
