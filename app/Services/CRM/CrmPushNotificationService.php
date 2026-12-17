<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmPushToken;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Support\Carbon;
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
     * @return array{notified_ids: array<int, int>, skipped: string|null}
     */
    public function notifyIncomingMessages(array $messageIds): array
    {
        $notifiedIds = [];
        $skipped = null;

        $messageIds = array_values(array_filter(array_map('intval', $messageIds)));
        $credentials = trim((string) config('firebase.credentials'));

        self::trace('crm.push.notify_entry', [
            'message_ids' => $messageIds,
            'configured' => $this->configured(),
            'project_id' => (string) config('firebase.project_id'),
            'credentials_path' => $credentials,
            'credentials_exists' => $credentials !== '' && is_file($credentials),
            'credentials_readable' => $credentials !== '' && is_readable($credentials),
        ]);

        if ($messageIds === []) {
            self::trace('crm.push.notify_skipped', ['reason' => 'no_message_ids']);

            return ['notified_ids' => [], 'skipped' => 'no_message_ids'];
        }

        if (! $this->configured()) {
            self::trace('crm.push.notify_skipped', [
                'reason' => 'not_configured',
                'project_id_empty' => trim((string) config('firebase.project_id')) === '',
                'credentials_path_empty' => $credentials === '',
                'credentials_file_missing' => $credentials !== '' && ! is_file($credentials),
            ]);

            return ['notified_ids' => [], 'skipped' => 'not_configured'];
        }

        $messages = WhatsappMessage::query()
            ->whereIn('id', $messageIds)
            ->where('direction', 'in')
            ->orderBy('id')
            ->get();

        self::trace('crm.push.notify_rows', [
            'requested_ids' => $messageIds,
            'conditions' => ['id in requested_ids', 'direction = in'],
            'found' => $messages->count(),
            'found_ids' => $messages->pluck('id')->all(),
            'conversation_ids' => $messages->pluck('conversation_id')->unique()->values()->all(),
        ]);

        if ($messages->isEmpty()) {
            self::trace('crm.push.notify_skipped', ['reason' => 'no_inbound_rows_for_ids']);

            return ['notified_ids' => [], 'skipped' => 'no_inbound_rows_for_ids'];
        }

        foreach ($messages->groupBy('conversation_id') as $conversationId => $group) {
            $conversation = WhatsappConversation::query()->find($conversationId);
            if (! $conversation) {
                self::trace('crm.push.notify_skipped', [
                    'reason' => 'conversation_missing',
                    'conversation_id' => $conversationId,
                ]);

                $skipped = 'conversation_missing';

                continue;
            }

            $name = trim((string) ($conversation->display_name ?: $conversation->wa_id));
            $title = $name !== '' ? $name : 'WhatsApp';
            $body = $this->preview($group->last());

            $targets = $this->targetUserIds($conversation);

            self::trace('crm.push.notify_targets', [
                'conversation_id' => $conversation->id,
                'conversation_owner_id' => (int) $conversation->crm_user_id,
                'assigned_crm_user_id' => (int) ($conversation->assigned_crm_user_id ?? 0),
                'target_user_ids' => $targets,
                'token_counts' => $this->tokenCounts($targets),
                'active_user_ids' => $this->activeUserIds(),
            ]);

            $perUser = [];

            foreach ($targets as $userId) {
                $perUser[$userId] = $this->sendToUser($userId, $title, $body, [
                    'conversation_id' => (string) $conversation->id,
                    'url' => $this->conversationUrl($conversation),
                    'type' => 'whatsapp_message',
                ]);
            }

            /* One line per inbound batch, so the next real message can be traced from the log. */
            self::trace('crm.push.inbound', [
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

            /* Handled when a device actually took it, or when there was no device to try: a
               batch that failed on every device stays unnotified, so a later delivery retries it. */
            $sent = array_sum(array_map(static fn ($result) => $result['sent'], $perUser));
            $devices = array_sum(array_map(static fn ($result) => $result['devices'], $perUser));

            if ($sent > 0 || $devices === 0) {
                $notifiedIds = array_merge($notifiedIds, $group->pluck('id')->map(static fn ($id) => (int) $id)->all());
            }
        }

        return ['notified_ids' => array_values(array_unique($notifiedIds)), 'skipped' => $skipped];
    }

    /**
     * One diagnostic line for the inbound push path.
     *
     * Written to the normal log and, at the same time, appended to storage/logs/crm-push.log
     * (falling back to the system temp directory) so the trail still exists when the usual
     * log channel is turned down or cannot be written. A diagnostic never throws: the webhook
     * has to finish whatever the logging does.
     */
    public static function trace(string $event, array $context = []): void
    {
        try {
            Log::info($event, $context);
        } catch (Throwable $exception) {
            // Nothing to do: the file below is the second chance.
        }

        $encoded = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $line = '['.now()->toDateTimeString().'] '.$event.' '.($encoded === false ? '{}' : $encoded).PHP_EOL;

        try {
            $written = @file_put_contents(storage_path('logs/crm-push.log'), $line, FILE_APPEND | LOCK_EX);
        } catch (Throwable $exception) {
            $written = false;
        }

        if ($written === false) {
            try {
                @file_put_contents(sys_get_temp_dir().'/crm-push.log', $line, FILE_APPEND | LOCK_EX);
            } catch (Throwable $exception) {
                // Out of options; the caller must not care.
            }
        }
    }

    /**
     * How many devices each target has registered, so the log says who had nothing to send to.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    private function tokenCounts(array $userIds): array
    {
        $counts = [];

        foreach ($userIds as $userId) {
            $counts[$userId] = CrmPushToken::query()->where('crm_user_id', $userId)->count();
        }

        return $counts;
    }

    /**
     * @return array<int, int>
     */
    private function activeUserIds(): array
    {
        return CrmUser::query()
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Send one notification to every device the user registered.
     *
     * @param  array<string, mixed>  $options  tag, icon, badge, urgency, renotify; each falls back to the chat defaults
     * @return array{devices: int, sent: int, failed: int, errors?: array<int, array<string, mixed>>}
     */
    public function sendToUser(int $crmUserId, string $title, string $body, array $data = [], array $options = []): array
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
            $outcome = $this->sendToToken((string) $token, $title, $body, $data, $accessToken, $options);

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
        return $this->activeAmong($this->ownerAndAccountOwner(
            (int) $conversation->crm_user_id,
            [(int) ($conversation->assigned_crm_user_id ?? 0)],
        ));
    }

    /**
     * Who hears that the assistant closed a booking: the account the sale belongs to and its
     * account owner, or every active user when the sale carries no owner at all.
     *
     * @return array<int, int>
     */
    private function saleTargetUserIds(CrmSale $sale): array
    {
        return $this->activeAmong($this->ownerAndAccountOwner((int) $sale->crm_user_id, []));
    }

    /**
     * @param  array<int, int>  $extra
     * @return array<int, int>
     */
    private function ownerAndAccountOwner(int $ownerId, array $extra): array
    {
        $ids = array_values(array_filter(array_merge($extra, [$ownerId])));

        if ($ids === []) {
            return [];
        }

        $tenantOwnerId = (int) (CrmUser::query()->whereKey($ownerId)->value('tenant_owner_id') ?? 0);

        if ($tenantOwnerId > 0) {
            $ids[] = $tenantOwnerId;
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function activeAmong(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return $this->activeUserIds();
        }

        return CrmUser::query()
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Tell the CRM account that the AI assistant closed a booking.
     *
     * A notification of its own kind, not a chat one: its own tag so it never replaces a
     * conversation notification, its own icon, normal urgency instead of high, and a body
     * picked at random from five different sentences.
     *
     * @return array<int, array{devices: int, sent: int, failed: int, errors?: array<int, array<string, mixed>>}>
     */
    public function notifyAiBooking(CrmSale $sale, ?string $timezone = null): array
    {
        $timezone = $timezone ?: (string) config('app.timezone', 'UTC');

        $name = trim((string) ($sale->customer_name ?: $sale->phone));
        $name = $name !== '' ? $name : (string) __('crm_ai.booking_push_no_name');

        $when = $this->whenText($sale->appointment_at, $timezone);

        /* The sentences come in four forms so a booking with no date, no time or neither still
           reads as a sentence instead of leaving «يوم» or «الساعة» hanging. */
        if ($when['date'] !== null && $when['time'] !== null) {
            $group = 'crm_ai.booking_push';
            $replace = [':name' => $name, ':date' => $when['date'], ':time' => $when['time']];
        } elseif ($when['date'] !== null) {
            $group = 'crm_ai.booking_push_date';
            $replace = [':name' => $name, ':date' => $when['date']];
        } elseif ($when['time'] !== null) {
            $group = 'crm_ai.booking_push_time';
            $replace = [':name' => $name, ':time' => $when['time']];
        } else {
            $group = 'crm_ai.booking_push_bare';
            $replace = [':name' => $name];
        }

        $lines = array_values(array_filter((array) __($group), static fn ($line) => is_string($line) && trim($line) !== ''));
        $line = $lines === [] ? ':name' : $lines[array_rand($lines)];

        $title = (string) __('crm_ai.booking_push_title');
        $body = strtr($line, $replace);

        $tag = 'ai-booking-'.$sale->id;
        $icon = $this->baseUrl().'/crm/icons/assistant-192.png';

        $data = [
            'sale_id' => (string) $sale->id,
            'url' => $this->baseUrl().route('crm.crm_sales.index', [], false),
            'type' => 'ai_booking',
            'tag' => $tag,
            'icon' => $icon,
        ];

        $options = [
            'tag' => $tag,
            'icon' => $icon,
            'badge' => $icon,
            'urgency' => 'normal',
            'renotify' => false,
        ];

        $targets = $this->saleTargetUserIds($sale);
        $perUser = [];

        foreach ($targets as $userId) {
            $perUser[$userId] = $this->sendToUser($userId, $title, $body, $data, $options);
        }

        self::trace('crm.push.ai_booking', [
            'sale_id' => $sale->id,
            'customer' => $name,
            'appointment_at' => $sale->appointment_at?->toIso8601String(),
            'timezone' => $timezone,
            'title' => $title,
            'body' => $body,
            'variant' => $group,
            'tag' => $tag,
            'target_user_ids' => $targets,
            'token_counts' => $this->tokenCounts($targets),
            'devices' => array_sum(array_map(static fn ($result) => $result['devices'], $perUser)),
            'sent' => array_sum(array_map(static fn ($result) => $result['sent'], $perUser)),
            'failed' => array_sum(array_map(static fn ($result) => $result['failed'], $perUser)),
            'per_user' => $perUser,
        ]);

        return $perUser;
    }

    /**
     * The date and the time of a booking, written the way they are read: Arabic day and month
     * names with a 12 hour clock, or the plain local form in any other language.
     *
     * Either half can be null, and the sentence adapts: no appointment at all gives neither,
     * and a booking stored at exactly midnight is a date without a time of day, which is how a
     * date-only entry lands in a datetime column.
     *
     * @return array{date: string|null, time: string|null}
     */
    private function whenText(?Carbon $at, string $timezone): array
    {
        if (! $at) {
            return ['date' => null, 'time' => null];
        }

        $moment = $at->copy()->setTimezone($timezone);
        $hasTime = $moment->format('H:i') !== '00:00';

        if (app()->getLocale() !== 'ar') {
            return [
                'date' => $moment->format('D j F'),
                'time' => $hasTime ? $moment->format('g:i A') : null,
            ];
        }

        $days = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
        $months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

        $hour = (int) $moment->format('G');
        $hour12 = $hour % 12 === 0 ? 12 : $hour % 12;

        return [
            'date' => $days[(int) $moment->format('w')].' '.$moment->format('j').' '.$months[(int) $moment->format('n') - 1],
            'time' => $hasTime ? $hour12.':'.$moment->format('i').' '.($hour < 12 ? 'ص' : 'م') : null,
        ];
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
    private function sendToToken(string $token, string $title, string $body, array $data, string $accessToken, array $options = []): array
    {
        $failure = static fn (int $status, string $code, string $message): array => [
            'ok' => false, 'status' => $status, 'code' => $code, 'message' => $message,
        ];
        $project = (string) config('firebase.project_id');
        $icon = (string) ($options['icon'] ?? $this->baseUrl().'/crm/icons/icon-192.png');
        $badge = (string) ($options['badge'] ?? $icon);
        $tag = (string) ($options['tag'] ?? 'wa-conversation-'.($data['conversation_id'] ?? ''));
        $urgency = (string) ($options['urgency'] ?? 'high');
        $renotify = (bool) ($options['renotify'] ?? true);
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
                    'headers' => ['Urgency' => $urgency, 'TTL' => '3600'],
                    'notification' => [
                        'icon' => $icon,
                        'badge' => $badge,
                        'tag' => $tag,
                        'renotify' => $renotify,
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
            self::trace('crm.push.send_failed', ['error' => $exception->getMessage()]);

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

        self::trace('crm.push.rejected', [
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
            self::trace('crm.push.credentials_invalid', [
                'path' => (string) config('firebase.credentials'),
                'readable' => is_readable((string) config('firebase.credentials')),
            ]);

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
            self::trace('crm.push.sign_failed', ['openssl' => extension_loaded('openssl')]);

            return null;
        }

        $assertion = $header.'.'.$claims.'.'.$this->base64Url($signature);

        try {
            $response = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
        } catch (Throwable $exception) {
            self::trace('crm.push.token_failed', ['error' => $exception->getMessage()]);

            return null;
        }

        $accessToken = (string) ($response->json('access_token') ?? '');
        if (! $response->successful() || $accessToken === '') {
            self::trace('crm.push.token_rejected', [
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
