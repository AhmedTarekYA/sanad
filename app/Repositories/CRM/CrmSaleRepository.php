<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmSale;
use Illuminate\Database\Eloquent\Collection;

class CrmSaleRepository
{
    public function __construct(private CrmSale $model) {}

    /** @return Collection<int, CrmSale> */
    public function allForTenant(int $tenantId, ?int $userId, ?string $dateFrom, ?string $dateTo): Collection
    {
        return $this->model->newQuery()
            ->where('crm_user_id', $tenantId)
            ->with('crmUser:id,name')
            ->when($userId !== null, fn ($query) => $query->where('crm_user_id', $userId))
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()->get();
    }

    public function findForTenant(int $tenantId, int $id): CrmSale
    {
        return $this->model->newQuery()->where('crm_user_id', $tenantId)->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CrmSale
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmSale $sale, array $data): CrmSale
    {
        $sale->update($data);

        return $sale->refresh()->load('crmUser:id,name');
    }

    public function delete(CrmSale $sale): void
    {
        $sale->delete();
    }
}
