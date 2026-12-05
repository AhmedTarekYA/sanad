<?php

namespace Tests\Feature;

use App\Http\Middleware\TrackVisitor;
use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use Database\Seeders\CrmAiAssistantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CrmAiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(TrackVisitor::class);
    }

    public function test_page_shows_large_description_brand_icon_and_permission_without_creating_a_record(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin']);

        $this->actingAs($user, 'crm')->get(route('crm.ai_assistant.index'))
            ->assertSee(__('crm_ai.title'))->assertSee('rows="50"', false)
            ->assertSee('brand/ai-icon.png')->assertSee('id="ai-strength"', false)
            ->assertSee(__('crm_ai.knowledge_note'));
        $this->get(route('crm.users.create'))->assertSee('value="ai_assistant"', false);
        $this->assertDatabaseCount('crm_ai_assistants', 0);
    }

    public function test_description_is_saved_only_to_the_authenticated_account_and_can_be_cleared(): void
    {
        $user = CrmUser::factory()->create(['permissions' => ['ai_assistant']]);
        $other = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), [
            'description' => '  نحن نقدم خدمات الدعم للعملاء باللغة العربية.  ',
            'crm_user_id' => $other->id,
            'documents_metadata' => [['path' => '/etc/passwd']],
        ])->assertRedirect(route('crm.ai_assistant.index'))->assertSessionHas('assistant_saved', __('crm_ai.saved'));

        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $user->id, 'description' => 'نحن نقدم خدمات الدعم للعملاء باللغة العربية.']);
        $this->assertDatabaseMissing('crm_ai_assistants', ['crm_user_id' => $other->id]);
        $this->post(route('crm.ai_assistant.store'), ['description' => 'Updated information'])->assertRedirect();
        $this->assertDatabaseCount('crm_ai_assistants', 1);
        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $user->id, 'description' => 'Updated information']);
        $this->post(route('crm.ai_assistant.store'), ['description' => ''])->assertRedirect();
        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $user->id, 'description' => null]);
    }

    /** @return array<string, array{string, string}> */
    public static function allowedDocuments(): array
    {
        return [
            'PDF' => ['catalog.pdf', 'application/pdf'],
            'Word' => ['guide.doc', 'application/msword'],
            'Word OpenXML' => ['guide.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'Excel' => ['prices.xls', 'application/vnd.ms-excel'],
            'Excel OpenXML' => ['prices.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];
    }

    #[DataProvider('allowedDocuments')]
    public function test_supported_documents_are_stored_privately_and_downloadable_without_a_description(string $name, string $mime): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), [
            'description' => '', 'documents' => [UploadedFile::fake()->create($name, 10, $mime)],
        ])->assertRedirect(route('crm.ai_assistant.index'));

        $assistant = CrmAiAssistant::query()->where('crm_user_id', $user->id)->firstOrFail();
        $this->assertNull($assistant->description);
        $this->assertCount(1, $assistant->documents);
        $document = $assistant->documents[0];
        $this->assertSame($name, $document['name']);
        $this->assertSame($mime, $document['mime_type']);
        Storage::disk('local')->assertExists($document['path']);
        $this->assertStringStartsWith('crm/ai-assistant/'.$user->id.'/', $document['path']);
        $this->get(route('crm.ai_assistant.download', $document['id']))
            ->assertDownload($name)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('crm.ai_assistant.index'))->assertSee($name)->assertDontSee($document['path']);
    }

    public function test_existing_files_survive_updates_and_only_selected_files_are_removed(): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();
        $documents = [$this->document('keep.pdf'), $this->document('remove.pdf')];
        $assistant = CrmAiAssistant::factory()->for($user, 'crmUser')->create(['documents' => $documents]);
        foreach ($documents as $document) {
            Storage::disk('local')->put($document['path'], 'private file');
        }

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), ['description' => 'First update'])->assertRedirect();
        $this->assertSame($documents, $assistant->fresh()->documents);
        $this->post(route('crm.ai_assistant.store'), [
            'description' => 'Second update', 'remove_documents' => [$documents[1]['id']],
            'documents' => [UploadedFile::fake()->create('new.pdf', 10, 'application/pdf')],
        ])->assertRedirect();

        $updated = $assistant->fresh()->documents;
        $this->assertSame(['keep.pdf', 'new.pdf'], array_column($updated, 'name'));
        Storage::disk('local')->assertExists($documents[0]['path']);
        Storage::disk('local')->assertMissing($documents[1]['path']);
        Storage::disk('local')->assertExists($updated[1]['path']);
        $this->get(route('crm.ai_assistant.download', $documents[1]['id']))->assertNotFound();
    }

    public function test_other_account_information_and_documents_are_inaccessible_even_to_an_admin(): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create(['role' => 'admin']);
        $document = $this->document('confidential.pdf');
        $other = CrmAiAssistant::factory()->create(['description' => 'Private business details', 'documents' => [$document]]);
        Storage::disk('local')->put($document['path'], 'confidential file');

        $this->actingAs($user, 'crm')->get(route('crm.ai_assistant.index'))
            ->assertDontSee('Private business details')->assertDontSee('confidential.pdf');
        $this->get(route('crm.ai_assistant.download', $document['id']))->assertNotFound();
        $this->postJson(route('crm.ai_assistant.store'), ['description' => 'Tampered', 'remove_documents' => [$document['id']]])->assertNotFound();

        $this->assertSame([$document], $other->fresh()->documents);
        $this->assertDatabaseMissing('crm_ai_assistants', ['crm_user_id' => $user->id]);
        Storage::disk('local')->assertExists($document['path']);
    }

    public function test_missing_documents_and_invalid_identifiers_return_404(): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();
        $document = $this->document();
        CrmAiAssistant::factory()->for($user, 'crmUser')->create(['documents' => [$document]]);

        $this->actingAs($user, 'crm')->get(route('crm.ai_assistant.download', $document['id']))->assertNotFound();
        $this->get(route('crm.ai_assistant.download', (string) Str::uuid()))->assertNotFound();
        $this->get(route('crm.ai_assistant.download', 'invalid'))->assertNotFound();
    }

    public function test_permissions_authentication_and_active_subscription_are_required(): void
    {
        $this->get(route('crm.ai_assistant.index'))->assertRedirect(route('crm.login'));
        $this->postJson(route('crm.ai_assistant.store'), ['description' => 'Private'])->assertUnauthorized();
        $user = CrmUser::factory()->create(['permissions' => []]);

        $this->actingAs($user, 'crm')->getJson(route('crm.ai_assistant.index'))->assertForbidden();
        $this->postJson(route('crm.ai_assistant.store'), ['description' => 'Private'])->assertForbidden();
        $this->getJson(route('crm.ai_assistant.download', (string) Str::uuid()))->assertForbidden();
        $this->get(route('crm.dashboard'))->assertDontSee(route('crm.ai_assistant.index'), false);

        $expired = CrmUser::factory()->expired()->create();
        $this->actingAs($expired, 'crm')->postJson(route('crm.ai_assistant.store'), ['description' => 'Private'])->assertPaymentRequired();
        $this->assertDatabaseCount('crm_ai_assistants', 0);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidPayloads(): array
    {
        return [
            'missing description' => [[], 'description'],
            'array instead of text' => [['description' => ['invalid']], 'description'],
            'too much text' => [['description' => str_repeat('a', 100001)], 'description'],
            'not a document list' => [['description' => '', 'documents' => 'invalid'], 'documents'],
            'invalid removal identifier' => [['description' => '', 'remove_documents' => ['invalid']], 'remove_documents.0'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_payload_is_rejected_with_422_before_persistence(array $data, string $field): void
    {
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->postJson(route('crm.ai_assistant.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('crm_ai_assistants', 0);
    }

    /** @return array<string, array{string, int, string}> */
    public static function invalidDocuments(): array
    {
        return [
            'unsupported type' => ['photo.png', 1, 'image/png'],
            'oversized file' => ['large.pdf', 10241, 'application/pdf'],
            'renamed executable' => ['payload.pdf', 1, 'text/x-php'],
            'wrong extension' => ['payload.php', 1, 'application/pdf'],
        ];
    }

    #[DataProvider('invalidDocuments')]
    public function test_invalid_files_are_rejected_with_422_without_storage_writes(string $name, int $size, string $mime): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), [
            'description' => 'Business', 'documents' => [UploadedFile::fake()->create($name, $size, $mime)],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('documents.0');

        $this->assertDatabaseCount('crm_ai_assistants', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_combined_file_limit_includes_saved_files_and_allows_replacement_at_capacity(): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();
        $documents = array_map(fn (int $number): array => $this->document('document-'.$number.'.pdf'), range(1, 10));
        $assistant = CrmAiAssistant::factory()->for($user, 'crmUser')->create(['description' => 'Original', 'documents' => $documents]);

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), [
            'description' => 'Too many', 'documents' => [UploadedFile::fake()->create('extra.pdf', 1, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('documents');

        $this->assertSame('Original', $assistant->fresh()->description);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post(route('crm.ai_assistant.store'), [
            'description' => 'Replaced', 'remove_documents' => [$documents[0]['id']],
            'documents' => [UploadedFile::fake()->create('replacement.pdf', 1, 'application/pdf')],
        ])->assertRedirect();
        $this->assertCount(10, $assistant->fresh()->documents);
        $this->assertSame('replacement.pdf', $assistant->fresh()->documents[9]['name']);
        Storage::disk('local')->assertExists($assistant->fresh()->documents[9]['path']);
    }

    public function test_failed_save_preserves_old_information_and_cleans_new_uploads(): void
    {
        Storage::fake('local');
        $user = CrmUser::factory()->create();
        $document = $this->document();
        $assistant = CrmAiAssistant::factory()->for($user, 'crmUser')->create(['description' => 'Original', 'documents' => [$document]]);
        Storage::disk('local')->put($document['path'], 'original file');
        Exceptions::fake();
        CrmAiAssistant::updating(function (): void {
            throw new RuntimeException('Cannot save assistant');
        });

        $this->actingAs($user, 'crm')->post(route('crm.ai_assistant.store'), [
            'description' => 'Failed update', 'remove_documents' => [$document['id']],
            'documents' => [UploadedFile::fake()->create('new.pdf', 1, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertInternalServerError();

        Exceptions::assertReported(RuntimeException::class);
        $this->assertSame('Original', $assistant->fresh()->description);
        $this->assertSame([$document], $assistant->fresh()->documents);
        $this->assertSame([$document['path']], Storage::disk('local')->allFiles());
    }

    public function test_untrusted_description_and_file_names_are_escaped(): void
    {
        $user = CrmUser::factory()->create();
        $description = '</textarea><script>alert("description")</script>';
        $document = $this->document('<script>alert("filename")</script>.pdf');
        CrmAiAssistant::factory()->for($user, 'crmUser')->create(['description' => $description, 'documents' => [$document]]);

        $this->actingAs($user, 'crm')->get(route('crm.ai_assistant.index'))
            ->assertSee($description)->assertDontSee($description, false)
            ->assertSee($document['name'])->assertDontSee($document['name'], false);
    }

    public function test_english_page_and_assistant_permission_can_be_saved_from_user_management(): void
    {
        $user = CrmUser::factory()->create(['role' => 'admin']);
        $agent = CrmUser::factory()->inTenant($user)->create();

        $this->actingAs($user, 'crm')->withSession(['crm_locale' => 'en'])->get(route('crm.ai_assistant.index'))
            ->assertSee('AI Assistant')->assertSee('Tell me about your business');
        $this->putJson(route('crm.users.update', $agent->id), [
            'name' => $agent->name, 'email' => $agent->email, 'is_active' => true, 'permissions' => ['ai_assistant'],
        ])->assertJsonPath('data.user.permissions', ['ai_assistant']);
    }

    public function test_html_validation_errors_preserve_existing_content_and_render_invalid_input_safely(): void
    {
        $user = CrmUser::factory()->create();
        CrmAiAssistant::factory()->for($user, 'crmUser')->create(['description' => 'Saved business', 'documents' => [$this->document()]]);

        $this->actingAs($user, 'crm')->from(route('crm.ai_assistant.index'))->post(route('crm.ai_assistant.store'), [
            'description' => ['invalid'], 'remove_documents' => 'invalid',
        ])->assertRedirect(route('crm.ai_assistant.index'))->assertSessionHasErrors(['description', 'remove_documents']);

        $this->get(route('crm.ai_assistant.index'))->assertSee('Saved business');
        $this->assertDatabaseHas('crm_ai_assistants', ['crm_user_id' => $user->id, 'description' => 'Saved business']);
    }

    public function test_demo_seeder_is_optional_and_never_overwrites_existing_information(): void
    {
        $this->seed(CrmAiAssistantSeeder::class);
        $this->assertDatabaseCount('crm_ai_assistants', 0);
        $user = CrmUser::factory()->create(['email' => 'crm@test.com']);

        $this->seed(CrmAiAssistantSeeder::class);

        $assistant = CrmAiAssistant::query()->where('crm_user_id', $user->id)->firstOrFail();
        $this->assertStringContainsString('نشاط تجريبي', $assistant->description);
        $assistant->update(['description' => 'Real business information']);
        $this->seed(CrmAiAssistantSeeder::class);
        $this->assertDatabaseCount('crm_ai_assistants', 1);
        $this->assertSame('Real business information', $assistant->fresh()->description);
    }

    /** @return array{id: string, name: string, path: string, size: int, mime_type: string} */
    private function document(string $name = 'catalog.pdf'): array
    {
        $id = (string) Str::uuid();

        return ['id' => $id, 'name' => $name, 'path' => 'crm/ai-assistant/fixtures/'.$id.'.pdf', 'size' => 1024, 'mime_type' => 'application/pdf'];
    }
}
