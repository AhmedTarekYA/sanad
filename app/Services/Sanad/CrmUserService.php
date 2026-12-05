<?php

namespace App\Services\Sanad;

use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmSaleRepository;
use App\Repositories\Sanad\CrmUserRepository;
use App\Services\CRM\CrmAccountService;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Builder;

class CrmUserService extends MainService
{
    public function __construct(
        CrmUser $model,
        private CrmUserRepository $repository,
        private CrmSaleRepository $sales,
        private CrmAccountService $accounts,
    ) {
        $this->model = $model;
        $this->fileFolder = 'images/crm-users/';
        $this->files = ['image'];
    }

    /**
     * @param  array{status?: mixed, date_from?: mixed, date_to?: mixed}  $filters
     * @return Builder<CrmUser>
     */
    public function getDataTable(array $filters = []): Builder
    {
        return $this->repository->primaryAccounts($filters);
    }

    public function findPrimaryAccount(int $id): CrmUser
    {
        return $this->repository->findPrimaryAccount($id);
    }

    /** @return array<string, mixed> */
    public function profile(int $id): array
    {
        $owner = $this->findPrimaryAccount($id);
        $statistics = $this->repository->statistics($owner->id);
        $sales = $this->sales->summaryForTenant($owner->id);
        $whatsappAccounts = $this->repository->whatsappAccounts($owner->id);

        return [
            'owner' => $owner,
            'statistics' => [...$statistics,
                'sales' => $sales['count'],
                'sales_total' => $sales['total'],
                'whatsapp_accounts' => $whatsappAccounts->count(),
                'active_whatsapp_accounts' => $whatsappAccounts->where('is_active', true)->count(),
            ],
            'subscription' => $this->accounts->subscription($owner),
            'tenantUsers' => $this->repository->tenantUsers($owner->id),
            'teamMembers' => $this->repository->teamMembers($owner->id),
            'whatsappAccounts' => $whatsappAccounts,
        ];
    }

    public function deletePrimaryAccount(int $id): void
    {
        $this->repository->delete($this->findPrimaryAccount($id));
    }

    /** @param array<string, mixed> $data */
    public function storeCrmUser(array $data): CrmUser
    {
        $isActive = (bool) ($data['is_active'] ?? false);
        $data = $this->clearRequest($data);
        $data['is_active'] = $isActive;

        $data['tenant_owner_id'] = null;
        $data['role'] = 'admin';

        return $this->repository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateCrmUser(int $id, array $data): void
    {
        $isActive = (bool) ($data['is_active'] ?? false);
        $crmUser = $this->findPrimaryAccount($id);
        $data = $this->clearRequest($data);
        $data['is_active'] = $isActive;

        if (empty($data['password'])) {
            unset($data['password']);
        }

        unset($data['tenant_owner_id'], $data['role']);
        $this->repository->update($crmUser, $data);
    }
}
