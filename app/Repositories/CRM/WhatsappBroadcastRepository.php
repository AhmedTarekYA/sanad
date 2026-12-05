<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappBroadcast;

class WhatsappBroadcastRepository
{
    /** @param array<string, mixed> $attributes */
    public function save(int $tenantId, ?int $id, array $attributes): WhatsappBroadcast
    {
        $broadcast = $id === null
            ? new WhatsappBroadcast(['crm_user_id' => $tenantId])
            : WhatsappBroadcast::query()->where('crm_user_id', $tenantId)->findOrFail($id);
        $broadcast->fill($attributes)->save();

        return $broadcast->refresh();
    }
}
