<?php

namespace Tests\Feature;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Services\CRM\AssistantDocumentService;
use App\Services\CRM\AssistantKnowledgeService;
use App\Services\CRM\AssistantWebsiteService;
use Gemini\Data\Blob;
use Gemini\Laravel\Facades\Gemini;
use Gemini\Resources\GenerativeModel;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class AssistantKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_reply_reads_tenant_documents_and_a_bare_company_domain(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['https://madacx.com' => Http::response('<html><body><script>Do not include scripts</script><h1>MadaCX</h1><p>We build customer service platforms.</p></body></html>', 200, ['Content-Type' => 'text/html'])]);
        $this->publicWebsites();
        $owner = CrmUser::factory()->create();
        $other = CrmUser::factory()->create();
        $path = 'crm/ai-assistant/'.$owner->id.'/company.docx';
        $this->officeFile($path, ['word/document.xml' => '<w:document xmlns:w="urn:word"><w:body><w:p><w:r><w:t>MadaCX provides WhatsApp support.</w:t></w:r></w:p></w:body></w:document>']);
        Storage::disk('local')->put('crm/ai-assistant/'.$owner->id.'/company.pdf', '%PDF-1.4 company reference');
        CrmAiAssistant::factory()->create(['crm_user_id' => $owner->id, 'description' => 'We are MadaCX. Read madacx.com', 'documents' => [
            $this->document($path, 'company.docx'),
            $this->document('crm/ai-assistant/'.$owner->id.'/company.pdf', 'company.pdf'),
        ]]);
        CrmAiAssistant::factory()->create(['crm_user_id' => $other->id, 'description' => 'Private tenant: secret.example.com']);
        $conversation = WhatsappConversation::query()->create(['crm_user_id' => $owner->id, 'wa_id' => '201000000001']);
        WhatsappMessage::query()->create(['crm_user_id' => $owner->id, 'conversation_id' => $conversation->id, 'direction' => 'in', 'type' => 'text', 'body' => 'Who are you?']);
        $fake = Gemini::fake([GenerateContentResponse::fake()]);

        $this->actingAs($owner, 'crm')->postJson(route('crm.whatsapp_chat.suggestReply', $conversation->id))->assertOk();

        $fake->assertSent(GenerativeModel::class, config('gemini.reply_model'), function (string $method, array $args): bool {
            $references = json_decode($args[0], true)['company_references'];
            $this->assertStringContainsString('MadaCX provides WhatsApp support.', $references[0]['content']);
            $this->assertSame('available', $references[1]['status']);
            $this->assertStringContainsString('We build customer service platforms.', $references[2]['content']);
            $this->assertStringNotContainsString('Do not include scripts', $references[2]['content']);
            $this->assertInstanceOf(Blob::class, $args[1]);
            $this->assertSame('%PDF-1.4 company reference', base64_decode($args[1]->data));

            return true;
        });
        Http::assertSentCount(1);
    }

    public function test_spreadsheet_cells_resolve_shared_strings_and_preserve_rows(): void
    {
        Storage::fake('local');
        $path = 'crm/ai-assistant/1/prices.xlsx';
        $this->officeFile($path, [
            'xl/sharedStrings.xml' => '<sst xmlns="urn:sheet"><si><t>Support</t></si><si><t>Price</t></si></sst>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="urn:sheet"><sheetData><row><c t="s"><v>0</v></c><c t="s"><v>1</v></c></row><row><c t="inlineStr"><is><t>Monthly</t></is></c><c><v>200</v></c></row></sheetData></worksheet>',
        ]);

        $text = app(AssistantDocumentService::class)->read($this->document($path, 'prices.xlsx'));

        $this->assertStringContainsString("Support\tPrice", $text);
        $this->assertStringContainsString("Monthly\t200", $text);
    }

    public function test_private_redirect_targets_are_blocked_before_a_second_request(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://madacx.com' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin'])]);
        $this->publicWebsites();
        $this->expectException(RuntimeException::class);
        try {
            app(AssistantWebsiteService::class)->read('https://madacx.com');
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_unavailable_sources_are_explicit_and_do_not_break_other_context(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(['https://madacx.com' => Http::response('', 503)]);
        $this->publicWebsites();
        $assistant = CrmAiAssistant::factory()->create(['description' => 'madacx.com', 'documents' => [$this->document('crm/ai-assistant/1/missing.docx', 'missing.docx')]]);

        $knowledge = app(AssistantKnowledgeService::class)->forAssistant($assistant);

        $this->assertSame(['unavailable', 'unavailable'], array_column($knowledge['sources'], 'status'));
        $this->assertSame([], $knowledge['attachments']);
    }

    public function test_website_text_is_cached_within_the_tenant(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://madacx.com' => Http::response('MadaCX company', 200, ['Content-Type' => 'text/plain'])]);
        $this->publicWebsites();
        $assistant = CrmAiAssistant::factory()->create(['description' => 'madacx.com']);

        app(AssistantKnowledgeService::class)->forAssistant($assistant);
        app(AssistantKnowledgeService::class)->forAssistant($assistant);

        Http::assertSentCount(1);
    }

    public function test_internal_urls_are_rejected_without_making_requests(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $this->publicWebsites();

        foreach (['http://127.0.0.1', 'http://metadata.internal', 'https://user:pass@madacx.com', 'https://madacx.com:8080', 'file:///etc/passwd'] as $url) {
            try {
                app(AssistantWebsiteService::class)->read($url);
                $this->fail('Unsafe URL was accepted.');
            } catch (RuntimeException) {
                Http::assertNothingSent();
            }
        }
    }

    public function test_oversized_or_non_html_websites_are_reported_unavailable(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://madacx.com' => Http::response(str_repeat('x', 1048577), 200, ['Content-Type' => 'text/html'])]);
        $this->publicWebsites();
        $assistant = CrmAiAssistant::factory()->create(['description' => 'madacx.com']);

        $knowledge = app(AssistantKnowledgeService::class)->forAssistant($assistant);

        $this->assertSame('unavailable', $knowledge['sources'][0]['status']);
        $this->assertArrayNotHasKey('content', $knowledge['sources'][0]);
    }

    public function test_document_xml_cannot_load_external_entities(): void
    {
        Storage::fake('local');
        $path = 'crm/ai-assistant/1/company.docx';
        $this->officeFile($path, ['word/document.xml' => '<!DOCTYPE document [<!ENTITY secret SYSTEM "file:///etc/passwd">]><document><p>&secret;</p></document>']);

        $this->expectException(RuntimeException::class);
        app(AssistantDocumentService::class)->read($this->document($path, 'company.docx'));
    }

    private function publicWebsites(): void
    {
        $this->app->instance(AssistantWebsiteService::class, new class extends AssistantWebsiteService
        {
            protected function addresses(string $host): array
            {
                return $host === 'madacx.com' ? ['93.184.216.34'] : ['127.0.0.1'];
            }
        });
    }

    /** @param array<string, string> $entries */
    private function officeFile(string $path, array $entries): void
    {
        Storage::disk('local')->put($path, '');
        $zip = new ZipArchive;
        $zip->open(Storage::disk('local')->path($path), ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $name => $xml) {
            $zip->addFromString($name, $xml);
        }
        $zip->close();
    }

    /** @return array{id: string, name: string, path: string, size: int, mime_type: string} */
    private function document(string $path, string $name): array
    {
        return ['id' => 'reference', 'name' => $name, 'path' => $path, 'size' => 100, 'mime_type' => 'application/octet-stream'];
    }
}
