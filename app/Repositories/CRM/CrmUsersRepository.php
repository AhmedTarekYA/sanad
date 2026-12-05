<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmContactNote;
use App\Models\CRM\CrmSale;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversationNote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CrmUsersRepository
{
    public function __construct(private CrmUser $model) {}

    /** @return Builder<CrmUser> */
    private function forTenant(int $tenantId): Builder
    {
        return $this->model->newQuery()->where(function (Builder $query) use ($tenantId): void {
            $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId);
        });
    }

    /** @return Collection<int, CrmUser> */
    public function allForTenant(int $tenantId): Collection
    {
        return $this->forTenant($tenantId)->latest('id')->get();
    }

    public function findForTenant(int $tenantId, int $id): CrmUser
    {
        return $this->forTenant($tenantId)->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CrmUser
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmUser $user, array $data): CrmUser
    {
        $user->update($data);

        return $user->refresh();
    }

    public function preserveTenantRecords(CrmUser $user): void
    {
        $owner = ['crm_user_id' => $user->tenantId()];
        CrmSale::query()->where('crm_user_id', $user->id)->update($owner);
        CrmContactNote::query()->where('crm_user_id', $user->id)->update($owner);
        WhatsappConversationNote::query()->where('crm_user_id', $user->id)->update($owner);
    }

    public function delete(CrmUser $user): void
    {
        $user->delete();
    }
}
