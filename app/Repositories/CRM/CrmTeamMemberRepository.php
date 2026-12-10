<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmTeamMember;
use Illuminate\Database\Eloquent\Collection;

class CrmTeamMemberRepository
{
    public function __construct(private CrmTeamMember $model) {}

    /** @return Collection<int, CrmTeamMember> */
    public function allForTenant(int $tenantId): Collection
    {
        return $this->model->newQuery()
            ->where('crm_user_id', $tenantId)
            ->withCount('schedules')
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, CrmTeamMember> */
    public function activeWithSchedulesForTenant(int $tenantId): Collection
    {
        return $this->model->newQuery()
            ->where('crm_user_id', $tenantId)
            ->where('is_active', true)
            ->with('schedules')
            ->orderBy('name')
            ->get();
    }

    public function findForTenant(int $tenantId, int $id): ?CrmTeamMember
    {
        return $this->model->newQuery()
            ->where('crm_user_id', $tenantId)
            ->where('id', $id)
            ->with('schedules')
            ->first();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CrmTeamMember
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmTeamMember $member, array $data): CrmTeamMember
    {
        $member->update($data);

        return $member->refresh()->load('schedules');
    }

    public function delete(CrmTeamMember $member): bool
    {
        return (bool) $member->delete();
    }
}
