<?php

namespace App\Http\Controllers\Sanad\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sanad\CRM\CrmUserRequest as ObjRequest;
use App\Services\Sanad\CrmUserService as ObjService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\DataTables;

class CrmUserController extends Controller
{
    public string $folderPath = 'sanad.crm-users';

    public string $mainRoute = 'crm-users';

    /**
     * @throws \Exception
     */
    public function index(Request $request, ObjService $service): mixed
    {
        if ($request->ajax()) {
            $data = $service->getDataTable($request->only(['status', 'date_from', 'date_to']));

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('name', fn ($row) => e($row->name))
                ->addColumn('email', fn ($row) => e($row->email))
                ->addColumn('subscription_ends_at', fn ($row) => $row->subscription_ends_at?->format('Y-m-d H:i') ?? '-')
                ->addColumn('is_active', fn ($row) => $row->is_active
                    ? '<span class="badge bg-success">'.__('active').'</span>'
                    : '<span class="badge bg-danger">'.__('inactive').'</span>')
                ->addColumn('actions', function ($row) {
                    $editBtn = checkIfHasPermission('crm-users-update')
                        ? editButton(route($this->mainRoute.'.edit', $row->id), $row->name ?? '')
                        : '';
                    $deleteBtn = checkIfHasPermission('crm-users-delete')
                        ? deleteButton(route($this->mainRoute.'.destroy', $row->id))
                        : '';

                    $profileBtn = checkIfHasPermission('crm-users-read')
                        ? '<a href="'.e(route($this->mainRoute.'.show', $row->id)).'" class="btn btn-info" aria-label="'.e(__('crm_user_profile.title')).'">'
                            .'<i class="ti ti-id" aria-hidden="true"></i> '.e(__('crm_user_profile.title')).'</a>'
                        : '';

                    return $editBtn.' '.$profileBtn.' '.$deleteBtn;
                })
                ->escapeColumns([])
                ->make(true);
        }

        $data['bladeTitle'] = __('auth.crm_users');
        $data['createRoute'] = route($this->mainRoute.'.create');
        $data['dataTableRoute'] = route($this->mainRoute.'.index');
        $data['addButtonText'] = __('auth.crm_user');
        $data['modalType'] = 'modal-lg';

        return view($this->folderPath.'.index', $data);
    }

    public function show(int $id, ObjService $service): View
    {
        return view($this->folderPath.'.show', $service->profile($id));
    }

    /**
     * @throws \Throwable
     */
    public function create(Request $request): ?JsonResponse
    {
        if ($request->ajax()) {
            $html = view($this->folderPath.'.create', [
                'storeRoute' => route($this->mainRoute.'.store'),
            ])->render();

            return jsonSuccess(['html' => $html]);
        }

        return null;
    }

    public function store(ObjRequest $request, ObjService $service): JsonResponse
    {
        $service->storeCrmUser($request->validated());

        return jsonSuccess();
    }

    /**
     * @throws \Throwable
     */
    public function edit(int $id, Request $request, ObjService $service): ?JsonResponse
    {
        if ($request->ajax()) {
            $html = view($this->folderPath.'.edit', [
                'obj' => $service->findPrimaryAccount($id),
                'updateRoute' => route($this->mainRoute.'.update', $id),
            ])->render();

            return jsonSuccess(['html' => $html]);
        }

        return null;
    }

    public function update(ObjRequest $request, int $id, ObjService $service): JsonResponse
    {
        $service->updateCrmUser($id, $request->validated());

        return jsonSuccess();
    }

    public function destroy(int $id, ObjService $service): JsonResponse
    {
        $service->deletePrimaryAccount($id);

        return jsonSuccess();
    }
}
