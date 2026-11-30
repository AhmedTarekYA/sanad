<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmUser;
use App\Models\Sanad\Setting;

class CrmAccountRepository
{
    public function __construct(private CrmUser $user, private Setting $setting) {}

    public function find(int $id): ?CrmUser
    {
        return $this->user->newQuery()->find($id);
    }

    public function findByEmail(string $email): ?CrmUser
    {
        return $this->user->newQuery()->where('email', $email)->first();
    }

    public function supportSettings(): ?Setting
    {
        return $this->setting->newQuery()->first();
    }
}
