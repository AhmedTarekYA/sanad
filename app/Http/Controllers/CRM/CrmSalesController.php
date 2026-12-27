<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmSaleIndexRequest;
use App\Http\Requests\CRM\CrmSaleRequest;
use App\Services\CRM\CrmSaleService;
use App\Services\CRM\CrmTeamMembersService;
use App\Services\CRM\CrmUsersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrmSalesController extends Controller
{
    public function index(CrmSaleIndexRequest $request, CrmSaleService $service, CrmUsersService $usersService, CrmTeamMembersService $team): View|JsonResponse
    {
        $tenantId = Auth::guard('crm')->user()->tenantId();

        if ($request->ajax() || $request->wantsJson()) {
            $filters = $request->validated();

            return jsonSuccess([
                'items' => $service->listSales(
                    $tenantId,
                    ! empty($filters['crm_user_id']) ? (int) $filters['crm_user_id'] : null,
                    $filters['date_from'] ?? null,
                    $filters['date_to'] ?? null,
                    $this->teamMemberFilter($filters),
                ),
            ]);
        }

        return view('crm.sales.index', [
            'pageTitle' => __('crm_sales'),
            'users' => $usersService->listUsers(Auth::guard('crm')->user()),
            'teamMembers' => $team->listForUser($tenantId),
        ]);
    }

    public function export(CrmSaleIndexRequest $request, CrmSaleService $service): StreamedResponse
    {
        return $service->exportForUser(Auth::guard('crm')->user(), $request->validated());
    }

    /**
     * Filter value for the execution owner: a team member id, or 0 for orders with no owner yet.
     *
     * @param  array<string, mixed>  $filters
     */
    private function teamMemberFilter(array $filters): ?int
    {
        return isset($filters['team_member_id']) ? (int) $filters['team_member_id'] : null;
    }

    public function create(CrmTeamMembersService $team): View
    {
        return view('crm.sales.create', [
            'pageTitle' => __('crm_sales'),
            'teamMembers' => $team->listForUser(Auth::guard('crm')->user()->tenantId()),
        ]);
    }

    public function store(CrmSaleRequest $request, CrmSaleService $service): JsonResponse
    {
        $user = Auth::guard('crm')->user();
        $sale = $service->storeForUser($user->id, $user->tenantId(), $request->validated());

        return jsonSuccess([
            'sale' => $sale,
            'url' => route('crm.crm_sales.index'),
        ], null, 201);
    }

    public function edit(int $id, CrmSaleService $service, CrmTeamMembersService $team): View
    {
        return view('crm.sales.edit', [
            'pageTitle' => __('crm_sales'),
            'sale' => $service->findForTenant(Auth::guard('crm')->user()->tenantId(), $id),
            'teamMembers' => $team->listForUser(Auth::guard('crm')->user()->tenantId()),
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
