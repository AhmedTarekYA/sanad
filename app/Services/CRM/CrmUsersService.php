<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmUser;
use App\Repositories\CRM\CrmUsersRepository;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CrmUsersService extends MainService
{
    public function __construct(CrmUser $model, private CrmUsersRepository $repository)
    {
        $this->model = $model;
        $this->fileFolder = 'crm/users/';
        $this->files = ['image'];
    }

    /** @return Collection<int, CrmUser> */
    public function listUsers(CrmUser $actor): Collection
    {
        return $this->repository->allForTenant($actor->tenantId());
    }

    public function findForUser(CrmUser $actor, int $id): CrmUser
    {
        abort_unless($actor->role === 'admin', 403);

        return $this->repository->findForTenant($actor->tenantId(), $id);
    }

    /** @param array<string, mixed> $data */
    public function storeUser(CrmUser $actor, array $data): CrmUser
    {
        abort_unless($actor->role === 'admin', 403);
        $data = $this->normalize($data);
        $data['tenant_owner_id'] = $actor->tenantId();
        $data['role'] = 'agent';

        return $this->repository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateUser(CrmUser $actor, int $id, array $data): CrmUser
    {
        $user = $this->findForUser($actor, $id);
        $data = $this->normalize($data);
        unset($data['tenant_owner_id'], $data['role'], $data['subscription_ends_at']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $this->repository->update($user, $data);
    }

    public function deleteUser(CrmUser $actor, int $id): void
    {
        $user = $this->findForUser($actor, $id);
        abort_if($user->id === $actor->id || $user->id === $actor->tenantId(), 422);
        $image = $user->image;
        DB::transaction(function () use ($user): void {
            $this->repository->preserveTenantRecords($user);
            $this->repository->delete($user);
        });
        deleteFile($image);
    }

    /** @param array<string, mixed> $data */
    protected function normalize(array $data): array
    {
        $isActive = (bool) ($data['is_active'] ?? false);
        $permissions = isset($data['permissions']) && is_array($data['permissions'])
            ? array_values(array_filter($data['permissions']))
            : null;

        $data = $this->clearRequest($data);
        $data['is_active'] = $isActive;
        $data['permissions'] = $permissions;

        return $data;
    }
}
