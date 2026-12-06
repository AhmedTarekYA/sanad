<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmAiAssistant;
use Gemini\Data\Blob;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AssistantKnowledgeService
{
    public function __construct(private AssistantDocumentService $documents, private AssistantWebsiteService $websites) {}

    /** @return array{sources: array<int, array<string, mixed>>, attachments: array<int, Blob>} */
    public function forAssistant(?CrmAiAssistant $assistant): array
    {
        $sources = [];
        $attachments = [];
        if ($assistant === null) {
            return compact('sources', 'attachments');
        }
        $bytes = 0;
        $attachmentBytes = 0;
        foreach (array_slice($assistant->documents ?? [], 0, 10) as $document) {
            $source = ['type' => 'document', 'name' => $document['name'], 'status' => 'unavailable'];
            $bytes += (int) $document['size'];
            try {
                if ($bytes <= 12582912) {
                    $content = $this->documents->read($document);
                    if ($content instanceof Blob) {
                        $attachmentBytes += strlen($content->data);
                        if ($attachmentBytes > 16777216) {
                            throw new RuntimeException('Reference attachments exceed the request budget.');
                        }
                        $source['attachment_index'] = count($attachments);
                        $attachments[] = $content;
                    } else {
                        $source['content'] = $content;
                    }
                    $source['status'] = 'available';
                }
            } catch (Throwable $exception) {
                Log::warning('assistant.document.unavailable', [
                    'tenant_id' => $assistant->crm_user_id,
                    'document_id' => $document['id'],
                    'exception' => $exception::class,
                ]);
            }
            $sources[] = $source;
        }
        preg_match_all('~(?<![\w@/])(?:https?://)?(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}(?::\d+)?(?:/[^\s<>"\x27]*)?~i', $assistant->description ?? '', $matches);
        $urls = array_unique(array_map(static fn (string $url): string => rtrim($url, '.,;!؟،؛)'), $matches[0]));
        foreach (array_slice($urls, 0, 3) as $url) {
            $url = preg_match('~^https?://~i', $url) ? $url : 'https://'.$url;
            $source = ['type' => 'website', 'url' => $url, 'status' => 'unavailable'];
            try {
                $content = Cache::remember('assistant-website:'.$assistant->crm_user_id.':'.hash('sha256', $url),
                    now()->addHour(), fn (): string => $this->websites->read($url));
                if (trim($content) !== '') {
                    $source['content'] = $content;
                    $source['status'] = 'available';
                }
            } catch (Throwable $exception) {
                Log::warning('assistant.website.unavailable', [
                    'tenant_id' => $assistant->crm_user_id,
                    'exception' => $exception::class,
                ]);
            }
            $sources[] = $source;
        }

        return compact('sources', 'attachments');
    }
}
