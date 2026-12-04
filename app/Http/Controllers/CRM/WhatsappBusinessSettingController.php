<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanad\CRM\WhatsappBusinessSettingRequest;
use App\Services\Sanad\WhatsappBusinessSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class WhatsappBusinessSettingController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('crm.whatsapp_setup');
    }

    public function store(WhatsappBusinessSettingRequest $request, WhatsappBusinessSettingService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        $service->syncAccountsForUser($user, $request->validated()['accounts'] ?? []);

        return jsonSuccess($service->allForUser($user), null, 201);
    }

    public function update(WhatsappBusinessSettingRequest $request, int $id, WhatsappBusinessSettingService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if ($request->has('accounts')) {
            $service->syncAccountsForUser($user, $request->validated()['accounts'] ?? []);
        } else {
            $setting = $service->allForUser($user)->firstWhere('id', $id);

            abort_if($setting === null, 404);

            $service->updateAccountForUser($user, $setting, $request->validated());
        }

        return jsonSuccess($service->allForUser($user), null, 201);
    }

    public function destroy(int $id, WhatsappBusinessSettingService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();

        if (! $service->deleteForUser($user, $id)) {
            abort(404);
        }

        return jsonSuccess();
    }
}
