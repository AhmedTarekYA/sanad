<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmSaleRequest;
use App\Services\CRM\CrmSaleService;
use App\Services\CRM\CrmUsersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmSalesController extends Controller
{
    public function index(Request $request, CrmSaleService $service, CrmUsersService $usersService): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            $filters = $request->validate([
                'crm_user_id' => ['nullable', 'integer'],
                'date_from' => ['nullable', 'date_format:Y-m-d'],
                'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            ]);

            return jsonSuccess([
                'items' => $service->listSales(
                    Auth::guard('crm')->user()->tenantId(),
                    ! empty($filters['crm_user_id']) ? (int) $filters['crm_user_id'] : null,
                    $filters['date_from'] ?? null,
                    $filters['date_to'] ?? null,
                ),
            ]);
        }

        return view('crm.sales.index', [
            'pageTitle' => __('crm_sales'),
            'users' => $usersService->listUsers(Auth::guard('crm')->user()),
        ]);
    }

    public function create(): View
    {
        return view('crm.sales.create', [
            'pageTitle' => __('crm_sales'),
        ]);
    }

    public function store(CrmSaleRequest $request, CrmSaleService $service): JsonResponse
    {
        $sale = $service->storeForUser(Auth::guard('crm')->user()->tenantId(), $request->validated());

        return jsonSuccess([
            'sale' => $sale,
            'url' => route('crm.crm_sales.index'),
        ], null, 201);
    }

    public function edit(int $id, CrmSaleService $service): View
    {
        return view('crm.sales.edit', [
            'pageTitle' => __('crm_sales'),
            'sale' => $service->findForTenant(Auth::guard('crm')->user()->tenantId(), $id),
        ]);
    }

    public function update(CrmSaleRequest $request, int $id, CrmSaleService $service): JsonResponse
    {
        $sale = $service->updateForTenant(Auth::guard('crm')->user()->tenantId(), $id, $request->validated());

        return jsonSuccess([
            'sale' => $sale,
            'url' => route('crm.crm_sales.index'),
        ]);
    }

    public function destroy(int $id, CrmSaleService $service): JsonResponse
    {
        $service->deleteForTenant(Auth::guard('crm')->user()->tenantId(), $id);

        return jsonSuccess();
    }
}
