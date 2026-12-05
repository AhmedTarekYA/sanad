<?php

namespace App\Repositories\Sanad;

use App\Repositories\Contracts\WhatsappBusinessRepositoryInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsappBusinessCloudApiRepository implements WhatsappBusinessRepositoryInterface
{
    public function getMessageTemplates(string $apiVersion, string $businessAccountId, string $accessToken): array
    {
        $templates = [];
        $after = null;
        do {
            $response = Http::withToken($accessToken)->acceptJson()->connectTimeout(5)->timeout(30)
                ->get('https://graph.facebook.com/'.ltrim($apiVersion, '/').'/'.$businessAccountId.'/message_templates', [
                    'fields' => 'name,status,language,category,components,parameter_format',
                    'limit' => 100,
                    'after' => $after,
                ]);
            $page = $this->parseTemplateResponse($response);
            $templates = array_merge($templates, $page['data'] ?? []);
            $next = isset($page['paging']['next']) ? ($page['paging']['cursors']['after'] ?? null) : null;
            if ($next === $after) {
                break;
            }
            $after = $next;
        } while ($after !== null);

        return $templates;
    }

    public function createMessageTemplate(string $apiVersion, string $businessAccountId, string $accessToken, array $payload): array
    {
        $response = Http::withToken($accessToken)->acceptJson()->connectTimeout(5)->timeout(30)
            ->post('https://graph.facebook.com/'.ltrim($apiVersion, '/').'/'.$businessAccountId.'/message_templates', $payload);

        return $this->parseTemplateResponse($response);
    }

    /** @return array<string, mixed> */
    private function parseTemplateResponse(Response $response): array
    {
        if (! $response->successful()) {
            $code = (int) $response->json('error.code');
            $message = (string) $response->json('error.message');
            $key = match (true) {
                $code === 100 && str_contains($message, 'message_templates') && str_contains($message, 'nonexisting field') => 'whatsapp_window.invalid_waba',
                in_array($code, [10, 190, 200], true) => 'whatsapp_window.template_permissions',
                default => 'whatsapp_window.template_api_error',
            };
            throw new RuntimeException(__($key));
        }

        return $response->json();
    }

    public function sendMessage(string $apiVersion, string $phoneNumberId, string $accessToken, array $payload): array
    {
        return $this->postJson($apiVersion, $phoneNumberId, $accessToken, 'messages', $payload);
    }

    public function markAsRead(string $apiVersion, string $phoneNumberId, string $accessToken, string $messageId): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
        ];

        return $this->postJson($apiVersion, $phoneNumberId, $accessToken, 'messages', $payload);
    }

    public function uploadMedia(
        string $apiVersion,
        string $phoneNumberId,
        string $accessToken,
        string $filePath,
        string $mimeType,
        string $fileName
    ): array {
        $apiVersion = ltrim($apiVersion, '/');
        $url = 'https://graph.facebook.com/'.$apiVersion.'/'.$phoneNumberId.'/media';

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(30)
            ->attach('file', fopen($filePath, 'r'), $fileName, ['Content-Type' => $mimeType])
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'type' => $mimeType,
            ]);

        return $this->parseJson($response, 'WhatsApp API upload');
    }

    protected function postJson(string $apiVersion, string $phoneNumberId, string $accessToken, string $path, array $payload): array
    {
        $apiVersion = ltrim($apiVersion, '/');
        $path = ltrim($path, '/');
        $url = 'https://graph.facebook.com/'.$apiVersion.'/'.$phoneNumberId.'/'.$path;

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(30)
            ->post($url, $payload);

        return $this->parseJson($response, 'WhatsApp API');
    }

    public function getMediaInfo(string $apiVersion, string $accessToken, string $mediaId): array
    {
        $apiVersion = ltrim($apiVersion, '/');
        $url = 'https://graph.facebook.com/'.$apiVersion.'/'.$mediaId;

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(30)
            ->get($url);

        return $this->parseJson($response, 'WhatsApp API get media info');
    }

    public function downloadMedia(string $accessToken, string $url): string
    {
        $response = Http::withToken($accessToken)
            ->timeout(30)
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('WhatsApp API download media error (HTTP '.$response->status().'): '.$response->body());
        }

        return $response->body();
    }

    protected function parseJson(Response $response, string $context): array
    {
        $statusCode = $response->status();
        $body = $response->body();
        $json = json_decode($body, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $apiMessage = is_array($json) ? ($json['error']['message'] ?? null) : null;
            $apiCode = is_array($json) ? ($json['error']['code'] ?? null) : null;
            $apiType = is_array($json) ? ($json['error']['type'] ?? null) : null;

            $details = [];
            if ($apiMessage) {
                $details[] = $apiMessage;
            }
            if ($apiType) {
                $details[] = $apiType;
            }
            if ($apiCode !== null) {
                $details[] = 'code='.$apiCode;
            }

            $extra = '';
            if (! empty($details)) {
                $extra = ' ('.implode(', ', $details).')';
            }

            throw new RuntimeException($context.' error (HTTP '.$statusCode.')'.$extra.': '.$body);
        }

        if (! is_array($json)) {
            throw new RuntimeException($context.' invalid JSON response: '.$body);
        }

        return $json;
    }
}
