<?php

namespace App\Http\Controllers\CRM;

use App\Http\Controllers\Controller;
use App\Http\Requests\CRM\CrmAppointmentSlotsRequest;
use App\Http\Requests\CRM\CrmTeamMemberRequest;
use App\Http\Requests\CRM\CrmTeamMemberScheduleRequest;
use App\Services\CRM\CrmTeamMembersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CrmTeamMembersController extends Controller
{
    public function index(Request $request, CrmTeamMembersService $service): View|JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();

        if ($request->ajax() || $request->wantsJson()) {
            return jsonSuccess([
                'members' => $service->listForUser($crmUserId),
            ]);
        }

        return view('crm.team.index', [
            'pageTitle' => __('crm_team'),
        ]);
    }

    public function show(int $id, CrmTeamMembersService $service): JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $member = $service->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        return jsonSuccess(['member' => $member]);
    }

    public function store(CrmTeamMemberRequest $request, CrmTeamMembersService $service): JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $member = $service->storeForUser($crmUserId, $request->validated());

        return response()->json([
            'code' => 200,
            'message' => __('auth.done successfully'),
            'url' => route('crm.team.index'),
            'member' => $member,
        ], 201);
    }

    public function update(CrmTeamMemberRequest $request, int $id, CrmTeamMembersService $service): JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $member = $service->updateForUser($crmUserId, $id, $request->validated());

        return response()->json([
            'code' => 200,
            'message' => __('auth.done successfully'),
            'url' => route('crm.team.index'),
            'member' => $member,
        ]);
    }

    public function destroy(int $id, CrmTeamMembersService $service): JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $service->deleteForUser($crmUserId, $id);

        return jsonSuccess();
    }

    public function schedule(int $id, CrmTeamMembersService $service): View
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $member = $service->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        return view('crm.team.schedule', [
            'pageTitle' => __('crm_team_schedule'),
            'member' => $member,
        ]);
    }

    public function appointmentSlots(CrmAppointmentSlotsRequest $request, int $id, CrmTeamMembersService $service): JsonResponse
    {
        $validated = $request->validated();
        $slots = $service->appointmentSlotsForDate(
            Auth::guard('crm')->user()->tenantId(),
            $id,
            $validated['date'],
            $validated['timezone'],
        );

        return jsonSuccess(['slots' => $slots]);
    }

    public function updateSchedule(CrmTeamMemberScheduleRequest $request, int $id, CrmTeamMembersService $service): JsonResponse
    {
        $crmUserId = Auth::guard('crm')->user()->tenantId();
        $member = $service->updateSchedule($crmUserId, $id, $request->validated()['schedules']);

        return response()->json([
            'code' => 200,
            'message' => __('auth.done successfully'),
            'url' => route('crm.team.index'),
            'member' => $member,
        ]);
    }
}
