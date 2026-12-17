<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Services\CRM\CrmPushNotificationService;
use App\Services\Sanad\WhatsappChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $hubMode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $verifyToken = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($hubMode === 'subscribe' && $verifyToken !== null) {
            $matches = WhatsappBusinessSetting::query()
                ->whereNotNull('webhook_verify_token')
                ->get()
                ->contains(fn (WhatsappBusinessSetting $setting) => hash_equals(
                    (string) $setting->webhook_verify_token,
                    (string) $verifyToken
                ));

            if ($matches) {
                return response((string) $challenge, 200);
            }
        }

        abort(403);
    }

    public function receive(Request $request, WhatsappChatService $service): JsonResponse
    {
        /* The first line of the inbound path: it proves a delivery reached the application
           at all, before any setting, conversation or message is looked at. */
        CrmPushNotificationService::trace('crm.push.webhook_hit', [
            'fields' => array_keys($request->all()),
            'entry_count' => count((array) $request->input('entry', [])),
            'content_type' => (string) $request->header('content-type'),
            'length' => (int) $request->header('content-length'),
        ]);

        try {
            $result = $service->storeIncomingWebhookPayload($request->all());

            CrmPushNotificationService::trace('crm.push.webhook_done', [
                'conversation_id' => $result['conversation_id'] ?? null,
                'incoming_message_count' => $result['incoming_message_count'] ?? 0,
                'created_message_ids' => $result['created_message_ids'] ?? [],
                'away_reply_sent' => (bool) ($result['away_reply_sent'] ?? false),
            ]);
        } catch (Throwable $e) {
            CrmPushNotificationService::trace('whatsapp.webhook.receive.failed', [
                'error' => $e->getMessage(),
                'exception' => $e::class,
            ]);
        }

        return response()->json(['status' => 'received'], 200);
    }
}
