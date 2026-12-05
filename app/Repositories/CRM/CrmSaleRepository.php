<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmSale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CrmSaleRepository
{
    public function __construct(private CrmSale $model) {}

    /** @return Builder<CrmSale> */
    private function forTenant(int $tenantId): Builder
    {
        return $this->model->newQuery()->whereHas('crmUser', function (Builder $query) use ($tenantId): void {
            $query->where(function (Builder $query) use ($tenantId): void {
                $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId);
            });
        });
    }

    /** @return Collection<int, CrmSale> */
    public function allForTenant(int $tenantId, ?int $userId, ?string $dateFrom, ?string $dateTo): Collection
    {
        return $this->forTenant($tenantId)
            ->with('crmUser:id,name')
            ->when($userId !== null, fn ($query) => $query->where('crm_user_id', $userId))
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()->get();
    }

    /** @return array{count: int, total: string} */
    public function summaryForTenant(int $tenantId): array
    {
        $summary = $this->forTenant($tenantId)->selectRaw('COUNT(*) as sale_count, COALESCE(SUM(price), 0) as sale_total')->first();

        return ['count' => (int) $summary->sale_count, 'total' => (string) $summary->sale_total];
    }

    public function findForTenant(int $tenantId, int $id): CrmSale
    {
        return $this->forTenant($tenantId)->findOrFail($id);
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
