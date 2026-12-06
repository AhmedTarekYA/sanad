<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmUser;

class CrmAiAssistantRepository
{
    public function __construct(private CrmAiAssistant $model) {}

    public function findForUser(int $crmUserId): ?CrmAiAssistant
    {
        return $this->model->newQuery()->where('crm_user_id', $crmUserId)->first();
    }

    public function lockForUser(int $crmUserId): CrmAiAssistant
    {
        CrmUser::query()->whereKey($crmUserId)->lockForUpdate()->firstOrFail();

        return $this->model->newQuery()->firstOrCreate(['crm_user_id' => $crmUserId]);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmAiAssistant $assistant, array $data): void
    {
        $assistant->update($data);
    }
}
