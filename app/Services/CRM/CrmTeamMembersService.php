<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmTeamMember;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;

class CrmTeamMembersService extends MainService
{
    public function __construct(CrmTeamMember $model)
    {
        $this->model = $model;
        $this->fileFolder = 'crm/team/';
        $this->files = ['photo'];
    }

    public function listForUser(int $crmUserId): Collection
    {
        return $this->model->query()
            ->where('crm_user_id', $crmUserId)
            ->withCount('schedules')
            ->orderBy('name')
            ->get();
    }

    public function findForUser(int $crmUserId, int $id): ?CrmTeamMember
    {
        return $this->model->query()
            ->where('crm_user_id', $crmUserId)
            ->where('id', $id)
            ->with('schedules')
            ->first();
    }

    public function storeForUser(int $crmUserId, array $data): CrmTeamMember
    {
        $data = $this->clearRequest($data);
        $data['crm_user_id'] = $crmUserId;

        return $this->model->create($data);
    }

    public function updateForUser(int $crmUserId, int $id, array $data): CrmTeamMember
    {
        $member = $this->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        $data = $this->clearRequest($data);
        unset($data['crm_user_id']);

        $member->update($data);

        return $member->refresh()->load('schedules');
    }

    public function deleteForUser(int $crmUserId, int $id): bool
    {
        $member = $this->findForUser($crmUserId, $id);
        abort_if($member === null, 404);

        return (bool) $member->delete();
    }

    /**
     * @param  array<int, array{day_of_week: int, start_time: string, end_time: string, is_active: bool|int}>  $schedules
     */
    public function updateSchedule(int $crmUserId, int $memberId, array $schedules): CrmTeamMember
    {
        $member = $this->findForUser($crmUserId, $memberId);
        abort_if($member === null, 404);

        foreach ($schedules as $schedule) {
            $day = (int) $schedule['day_of_week'];
            $member->schedules()->updateOrCreate(
                ['team_member_id' => $memberId, 'day_of_week' => $day],
                [
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                    'is_active' => (bool) ($schedule['is_active'] ?? false),
                ]
            );
        }

        return $member->refresh()->load('schedules');
    }
}
