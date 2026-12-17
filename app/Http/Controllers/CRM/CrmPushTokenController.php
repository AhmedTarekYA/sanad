<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\CrmPushToken;
use App\Services\CRM\CrmPushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Device registration for the CRM push notifications (Firebase Cloud Messaging).
 */
class CrmPushTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::guard('crm')->user();

        CrmPushToken::query()->updateOrCreate(
            ['token' => $validated['token']],
            [
                'crm_user_id' => $user->id,
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return response()->json(['status' => 'ok']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $user = Auth::guard('crm')->user();

        CrmPushToken::query()
            ->where('crm_user_id', $user->id)
            ->where('token', $validated['token'])
            ->delete();

        return response()->json(['status' => 'ok']);
    }

    /** What the self-check needs to know about this user's registered devices. */
    public function status(CrmPushNotificationService $push): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $tokens = CrmPushToken::query()
            ->where('crm_user_id', $user->id)
            ->get(['id', 'created_at']);

        $newest = $tokens->sortByDesc('created_at')->first();

        return response()->json([
            'devices' => $tokens->count(),
            'registered_at' => $newest && $newest->created_at ? $newest->created_at->toIso8601String() : null,
            'configured' => $push->available(),
        ]);
    }

    public function test(CrmPushNotificationService $push): JsonResponse
    {
        if (! $push->available()) {
            return response()->json(['status' => 'unavailable'], 503);
        }

        $user = Auth::guard('crm')->user();
        $arabic = app()->getLocale() === 'ar';

        $result = $push->sendToUser(
            (int) $user->id,
            $arabic ? 'إشعار تجريبي' : 'Test notification',
            $arabic ? 'الإشعارات تعمل على هذا الجهاز.' : 'Notifications are working on this device.',
            ['url' => $this->chatUrl(), 'type' => 'test']
        );

        return response()->json([
            'status' => 'ok',
            'devices' => $result['devices'],
            'sent' => $result['sent'],
            'failed' => $result['failed'],
            'errors' => $result['errors'] ?? [],
        ]);
    }

    /**
     * The Firebase web config, served as a script the service worker imports
     * (public/sw.js). The values are the public web app config, not secrets.
     */
    public function serviceWorkerConfig(CrmPushNotificationService $push): Response
    {
        $config = $push->available()
            ? array_filter((array) config('firebase.web'), static fn ($value) => is_string($value) && $value !== '')
            : [];

        return response(
            'self.FIREBASE_WEB_CONFIG = '.json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).';',
            200,
            [
                'Content-Type' => 'application/javascript; charset=utf-8',
                'Cache-Control' => 'no-cache, must-revalidate',
            ]
        );
    }

    /**
     * The service worker, served by the app rather than from public/, because the host
     * caches public files for a week and an old worker on one domain drops every push.
     */
    public function serviceWorker(): Response
    {
        return response(view('crm.service-worker')->render(), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    private function chatUrl(): string
    {
        $domain = trim((string) config('app.crm_domain'));
        $base = $domain !== ''
            ? 'https://'.preg_replace('#^https?://#', '', $domain)
            : rtrim((string) config('app.url'), '/');

        return $base.route('crm.whatsapp_chat', [], false);
    }
}
