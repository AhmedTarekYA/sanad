<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmPushToken;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Push notifications for the CRM and the installed app (PWA), through Firebase
 * Cloud Messaging.
 *
 * The browser registers a device token (see public/crm/push.js), the token is stored
 * per CRM user, and this service sends the FCM HTTP v1 message: a notification, a data
 * payload, and a web push link to the conversation, so tapping the notification opens
 * that conversation.
 *
 * Everything is optional: when Firebase is not configured, nothing is sent and the
 * notification button stays hidden.
 */
class CrmPushNotificationService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    /** True when the server has everything it needs to send. */
    public function configured(): bool
    {
        $credentials = trim((string) config('firebase.credentials'));

        return trim((string) config('firebase.project_id')) !== ''
            && $credentials !== ''
            && is_file($credentials);
    }

    /** True when the browser side also has what it needs, so the button can show. */
    public function available(): bool
    {
        return $this->configured()
            && trim((string) config('firebase.vapid_key')) !== ''
            && trim((string) config('firebase.web.apiKey')) !== '';
    }

    /**
     * Notify the people who should see new inbound WhatsApp messages.
     *
     * @param  array<int, int>  $messageIds  ids of the messages just stored
     */
    public function notifyIncomingMessages(array $messageIds): void
    {
        if (! $this->configured() || $messageIds === []) {
            return;
        }

        $messages = WhatsappMessage::query()
            ->whereIn('id', $messageIds)
            ->where('direction', 'in')
            ->orderBy('id')
            ->get();

        if ($messages->isEmpty()) {
            return;
        }

        foreach ($messages->groupBy('conversation_id') as $conversationId => $group) {
            $conversation = WhatsappConversation::query()->find($conversationId);
            if (! $conversation) {
                continue;
            }

            $name = trim((string) ($conversation->display_name ?: $conversation->wa_id));
            $title = $name !== '' ? $name : 'WhatsApp';
            $body = $this->preview($group->last());

            $targets = $this->targetUserIds($conversation);
            $perUser = [];

            foreach ($targets as $userId) {
                $perUser[$userId] = $this->sendToUser($userId, $title, $body, [
                    'conversation_id' => (string) $conversation->id,
                    'url' => $this->conversationUrl($conversation),
                    'type' => 'whatsapp_message',
                ]);
            }

            /* One line per inbound batch, so the next real message can be traced from the log. */
            Log::info('crm.push.inbound', [
                'conversation_id' => $conversation->id,
                'conversation_owner_id' => $conversation->crm_user_id,
                'assigned_crm_user_id' => $conversation->assigned_crm_user_id,
                'message_ids' => $group->pluck('id')->all(),
                'target_user_ids' => $targets,
                'devices' => array_sum(array_map(static fn ($result) => $result['devices'], $perUser)),
                'sent' => array_sum(array_map(static fn ($result) => $result['sent'], $perUser)),
                'failed' => array_sum(array_map(static fn ($result) => $result['failed'], $perUser)),
                'per_user' => $perUser,
            ]);
        }
    }

    /**
     * Send one notification to every device the user registered.
     *
     * @return array{devices: int, sent: int, failed: int, errors?: array<int, array<string, mixed>>}
     */
    public function sendToUser(int $crmUserId, string $title, string $body, array $data = []): array
    {
        $result = ['devices' => 0, 'sent' => 0, 'failed' => 0, 'errors' => []];

        if (! $this->configured()) {
            return $result;
        }

        $tokens = CrmPushToken::query()
            ->where('crm_user_id', $crmUserId)
            ->pluck('token')
            ->filter()
            ->unique();

        $result['devices'] = $tokens->count();

        if ($tokens->isEmpty()) {
            return $result;
        }

        $accessToken = $this->accessToken();
        if ($accessToken === null) {
            $result['failed'] = $tokens->count();
            $result['errors'][] = [
                'status' => 0,
                'code' => 'no_access_token',
                'message' => 'Could not get a Firebase access token. Check FIREBASE_PROJECT_ID and FIREBASE_CREDENTIALS.',
            ];

            return $result;
        }

        $result['errors'] = [];

        foreach ($tokens as $token) {
            $outcome = $this->sendToToken((string) $token, $title, $body, $data, $accessToken);

            if ($outcome['ok']) {
                $result['sent']++;
            } else {
                $result['failed']++;
                $result['errors'][] = [
                    'status' => $outcome['status'],
                    'code' => $outcome['code'],
                    'message' => $outcome['message'],
                ];
            }
        }

        return $result;
    }

    /**
     * Who hears about a new message in this conversation: the assigned teammate, the
     * conversation owner, and that owner's account owner. A conversation is created under
     * the WhatsApp setting's owner, which is not always the person who reads the messages,
     * so the account owner is always included. With no owner and no assignee at all, every
     * active user on the account is told.
     *
     * @return array<int, int>
     */
    private function targetUserIds(WhatsappConversation $conversation): array
    {
        $ownerId = (int) $conversation->crm_user_id;
        $assigneeId = (int) ($conversation->assigned_crm_user_id ?? 0);

        $ids = array_values(array_unique(array_filter([$assigneeId, $ownerId])));

        if ($ids !== []) {
            $tenantOwnerId = (int) (CrmUser::query()->whereKey($ownerId)->value('tenant_owner_id') ?? 0);

            if ($tenantOwnerId > 0) {
                $ids[] = $tenantOwnerId;
            }
        }

        $active = CrmUser::query()->where('is_active', true);

        if ($ids === []) {
            return $active->pluck('id')->map(static fn ($id) => (int) $id)->all();
        }

        return $active
            ->whereIn('id', array_values(array_unique($ids)))
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    private function preview(?WhatsappMessage $message): string
    {
        if (! $message) {
            return '';
        }

        $body = trim((string) $message->body);
        if ($body !== '') {
            return mb_strlen($body) > 120 ? mb_substr($body, 0, 117).'...' : $body;
        }

        $arabic = app()->getLocale() === 'ar';
        $labels = $arabic
            ? ['image' => 'صورة', 'video' => 'فيديو', 'audio' => 'رسالة صوتية', 'document' => 'ملف', 'sticker' => 'ملصق']
            : ['image' => 'Photo', 'video' => 'Video', 'audio' => 'Voice message', 'document' => 'File', 'sticker' => 'Sticker'];

        return $labels[strtolower((string) $message->type)] ?? ($arabic ? 'رسالة جديدة' : 'New message');
    }

    private function conversationUrl(WhatsappConversation $conversation): string
    {
        return $this->baseUrl().route('crm.whatsapp_chat', [], false).'?conversation_id='.$conversation->id;
    }

    private function baseUrl(): string
    {
        $domain = trim((string) config('app.crm_domain'));

        return $domain !== ''
            ? 'https://'.preg_replace('#^https?://#', '', $domain)
            : rtrim((string) config('app.url'), '/');
    }

    /**
     * @return array{ok: bool, status: int, code: string, message: string}
     */
    private function sendToToken(string $token, string $title, string $body, array $data, string $accessToken): array
    {
        $failure = static fn (int $status, string $code, string $message): array => [
            'ok' => false, 'status' => $status, 'code' => $code, 'message' => $message,
        ];
        $project = (string) config('firebase.project_id');
        $icon = $this->baseUrl().'/crm/icons/icon-192.png';
        $link = (string) ($data['url'] ?? $this->baseUrl().route('crm.whatsapp_chat', [], false));

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => array_map(static fn ($value) => (string) $value, $data),
                'webpush' => [
                    'headers' => ['Urgency' => 'high', 'TTL' => '3600'],
                    'notification' => [
                        'icon' => $icon,
                        'badge' => $icon,
                        'tag' => 'wa-conversation-'.($data['conversation_id'] ?? ''),
                        'renotify' => true,
                    ],
                    'fcm_options' => ['link' => $link],
                ],
            ],
        ];

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(10)
                ->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", $payload);
        } catch (Throwable $exception) {
            Log::warning('crm.push.send_failed', ['error' => $exception->getMessage()]);

            return $failure(0, 'transport', $exception->getMessage());
        }

        if ($response->successful()) {
            return ['ok' => true, 'status' => $response->status(), 'code' => '', 'message' => ''];
        }

        $error = $response->json();

        /* A token FCM no longer knows (app removed, permission revoked) is normal: drop it. */
        if ($this->isDeadToken(is_array($error) ? $error : null)) {
            CrmPushToken::query()->where('token', $token)->delete();

            return $failure(
                $response->status(),
                (string) ($error['error']['status'] ?? 'UNREGISTERED'),
                (string) ($error['error']['message'] ?? 'FCM no longer knows this device')
            );
        }

        Log::warning('crm.push.rejected', [
            'status' => $response->status(),
            'body' => mb_substr($response->body(), 0, 500),
        ]);

        return $failure(
            $response->status(),
            (string) ($error['error']['status'] ?? 'rejected'),
            mb_substr((string) ($error['error']['message'] ?? $response->body()), 0, 300)
        );
    }

    private function isDeadToken(?array $error): bool
    {
        $status = $error['error']['status'] ?? null;

        if (in_array($status, ['UNREGISTERED', 'NOT_FOUND'], true)) {
            return true;
        }

        return collect($error['error']['details'] ?? [])
            ->flatMap(static fn ($detail) => $detail['fieldViolations'] ?? [])
            ->contains(static fn ($violation) => ($violation['field'] ?? '') === 'message.token');
    }

    private function accessToken(): ?string
    {
        $cacheKey = 'crm-push-access-token-'.md5((string) config('firebase.project_id').'|'.(string) config('firebase.credentials'));

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = json_decode((string) @file_get_contents((string) config('firebase.credentials')), true);
        if (! is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            Log::warning('crm.push.credentials_invalid', ['path' => config('firebase.credentials')]);

            return null;
        }

        $issuedAt = time();
        $header = $this->base64Url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ]));

        $signature = '';
        if (! openssl_sign($header.'.'.$claims, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::warning('crm.push.sign_failed');

            return null;
        }

        $assertion = $header.'.'.$claims.'.'.$this->base64Url($signature);

        try {
            $response = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
        } catch (Throwable $exception) {
            Log::warning('crm.push.token_failed', ['error' => $exception->getMessage()]);

            return null;
        }

        $accessToken = (string) ($response->json('access_token') ?? '');
        if (! $response->successful() || $accessToken === '') {
            Log::warning('crm.push.token_rejected', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 300),
            ]);

            return null;
        }

        Cache::put($cacheKey, $accessToken, now()->addMinutes(50));

        return $accessToken;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
