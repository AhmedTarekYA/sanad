<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmSale;
use App\Repositories\CRM\CrmSaleRepository;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;

class CrmSaleService extends MainService
{
    public function __construct(CrmSale $model, private CrmSaleRepository $repository)
    {
        $this->model = $model;
    }

    public function listSales(int $tenantId, ?int $crmUserId = null, ?string $dateFrom = null, ?string $dateTo = null): Collection
    {
        return $this->repository->allForTenant($tenantId, $crmUserId, $dateFrom, $dateTo);
    }

    public function findForTenant(int $tenantId, int $id): CrmSale
    {
        return $this->repository->findForTenant($tenantId, $id);
    }

    /** @param array<string, mixed> $data */
    public function storeForUser(int $crmUserId, array $data): CrmSale
    {
        $data = $this->normalize($data);
        $data['crm_user_id'] = $crmUserId;

        return $this->repository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateForTenant(int $tenantId, int $id, array $data): CrmSale
    {
        $sale = $this->findForTenant($tenantId, $id);
        $data = $this->normalize($data);
        unset($data['crm_user_id']);

        return $this->repository->update($sale, $data);
    }

    public function deleteForTenant(int $tenantId, int $id): void
    {
        $this->repository->delete($this->findForTenant($tenantId, $id));
    }

    /** @param array<string, mixed> $data */
    protected function normalize(array $data): array
    {
        $data = $this->clearRequest($data);

        foreach (['customer_name', 'phone', 'request_text', 'price'] as $key) {
            $data[$key] = $data[$key] ?? null;
        }

        return $data;
    }
}
