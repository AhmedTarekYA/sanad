<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Services\CRM\CrmPushNotificationService;
use App\Services\CRM\CrmPushPromptCopy;
use App\Services\Sanad\WhatsappAnalyticsService;
use App\Services\Sanad\WhatsappBusinessSettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmDashboardController extends Controller
{
    public function __construct(private WhatsappBusinessSettingService $whatsappBusinessSettingService) {}

    public function index(Request $request, WhatsappAnalyticsService $analyticsService): View
    {
        $days = (int) $request->query('days', 30);
        if (! in_array($days, [7, 30, 90], true)) {
            $days = 30;
        }

        $user = Auth::guard('crm')->user();

        return view('crm.dashboard', array_merge($analyticsService->summaryForUser($user, $days), [
            'pageTitle' => __('auth.dashboard'),
            'crmPushPromptAvailable' => app(CrmPushNotificationService::class)->available(),
            'crmPushPromptCopy' => CrmPushPromptCopy::all(),
        ]));
    }

    public function businessSettings(): View
    {
        return $this->placeholder('whatsapp_business_settings');
    }

    public function setup(): View
    {
        $user = Auth::guard('crm')->user();
        $whatsappSettings = $this->whatsappBusinessSettingService->allForUser($user);
        $settings = $whatsappSettings->first();

        return view('crm.whatsapp.setup', [
            'pageTitle' => __('whatsapp_setup'),
            'settings' => $settings,
            'whatsapp_settings' => $whatsappSettings,
            'webhookUrl' => route('crm.whatsapp.webhook.receive'),
            'verifyUrl' => route('crm.whatsapp.webhook.verify'),
            'hasActive' => $whatsappSettings->contains('is_active', true),
            'hasRequired' => $settings && $settings->api_version && $settings->phone_number_id && $settings->access_token,
            'metaAppsUrl' => 'https://developers.facebook.com/apps/',
        ]);
    }

    private function placeholder(string $titleKey): View
    {
        return view('crm.pages.placeholder', [
            'pageTitle' => __($titleKey),
        ]);
    }
}
