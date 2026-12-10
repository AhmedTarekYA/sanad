<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmUserRequest;
use App\Services\CRM\CrmUsersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmUsersController extends Controller
{
    public const PERMISSION_PAGES = [
        'team',
        'ai_assistant',
        'whatsapp_business_settings',
        'whatsapp_setup',
        'whatsapp_chat',
        'whatsapp_broadcasts',
        'whatsapp_contacts',
        'whatsapp_labels',
        'whatsapp_quick_replies',
        'whatsapp_business_hours',
        'whatsapp_analytics',
    ];

    public const SALES_PERMISSIONS = [
        'crm_sales',
        'crm_sales_edit',
        'crm_sales_delete',
    ];

    public const OFFER_PERMISSIONS = [
        'crm_offers',
        'crm_offers_create',
        'crm_offers_edit',
        'crm_offers_delete',
    ];

    public function index(Request $request, CrmUsersService $service): View|JsonResponse
    {
        abort_unless(Auth::guard('crm')->user()?->role === 'admin', 403);

        if ($request->ajax() || $request->wantsJson()) {
            return jsonSuccess(['items' => $service->listUsers(Auth::guard('crm')->user())]);
        }

        return view('crm.users.index', [
            'pageTitle' => __('users'),
        ]);
    }

    public function create(): View
    {
        return view('crm.users.create', [
            'pageTitle' => __('users'),
            'permissionPages' => self::PERMISSION_PAGES,
            'salesPermissions' => self::SALES_PERMISSIONS,
            'offerPermissions' => self::OFFER_PERMISSIONS,
        ]);
    }

    public function store(CrmUserRequest $request, CrmUsersService $service): JsonResponse
    {
        $user = $service->storeUser(Auth::guard('crm')->user(), $request->validated());

        return jsonSuccess([
            'user' => $user,
            'url' => route('crm.users.index'),
        ], null, 201);
    }

    public function edit(int $id, CrmUsersService $service): View
    {
        return view('crm.users.edit', [
            'pageTitle' => __('users'),
            'user' => $service->findForUser(Auth::guard('crm')->user(), $id),
            'permissionPages' => self::PERMISSION_PAGES,
            'salesPermissions' => self::SALES_PERMISSIONS,
            'offerPermissions' => self::OFFER_PERMISSIONS,
        ]);
    }

    public function update(CrmUserRequest $request, int $id, CrmUsersService $service): JsonResponse
    {
        $user = $service->updateUser(Auth::guard('crm')->user(), $id, $request->validated());

        return jsonSuccess([
            'user' => $user,
            'url' => route('crm.users.index'),
        ]);
    }

    public function destroy(int $id, CrmUsersService $service): JsonResponse
    {
        $service->deleteUser(Auth::guard('crm')->user(), $id);

        return jsonSuccess();
    }
}
