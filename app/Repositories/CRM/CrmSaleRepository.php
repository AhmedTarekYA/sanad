<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmSale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;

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

    /** @return Builder<CrmSale> */
    private function filteredForTenant(int $tenantId, ?int $userId, ?string $dateFrom, ?string $dateTo, ?int $teamMemberId = null): Builder
    {
        return $this->forTenant($tenantId)
            ->with(['crmUser:id,name', 'teamMember:id,name'])
            ->when($userId !== null, fn (Builder $query) => $query->where('crm_user_id', $userId))
            ->when($teamMemberId === 0, fn (Builder $query) => $query->whereNull('team_member_id'))
            ->when($teamMemberId !== null && $teamMemberId > 0, fn (Builder $query) => $query->where('team_member_id', $teamMemberId))
            ->when($dateFrom, fn (Builder $query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()->orderByDesc('id');
    }

    /** @return Collection<int, CrmSale> */
    public function allForTenant(int $tenantId, ?int $userId, ?string $dateFrom, ?string $dateTo, ?int $teamMemberId = null): Collection
    {
        return $this->filteredForTenant($tenantId, $userId, $dateFrom, $dateTo, $teamMemberId)->get();
    }

    /** @return LazyCollection<int, CrmSale> */
    public function exportForTenant(int $tenantId, ?int $userId, ?string $dateFrom, ?string $dateTo, ?int $teamMemberId = null): LazyCollection
    {
        return $this->filteredForTenant($tenantId, $userId, $dateFrom, $dateTo, $teamMemberId)->lazy(500);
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

    public function findLatestUpcomingForPhone(int $tenantId, string $phone): ?CrmSale
    {
        return $this->forTenant($tenantId)
            ->where('phone', $phone)
            ->whereNotNull('appointment_at')
            ->where('appointment_at', '>=', now())
            ->orderBy('appointment_at')
            ->first();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CrmSale
    {
        return $this->model->newQuery()->create($data)->load(['crmUser:id,name', 'teamMember:id,name']);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmSale $sale, array $data): CrmSale
    {
        $sale->update($data);

        return $sale->refresh()->load(['crmUser:id,name', 'teamMember:id,name']);
    }

    public function delete(CrmSale $sale): void
    {
        $sale->delete();
    }
}
