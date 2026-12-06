<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;

class WhatsappConversationRepository
{
    public function findByWaId(int $tenantId, string $waId, ?int $accountId): ?WhatsappConversation
    {
        $query = WhatsappConversation::query()
            ->where('crm_user_id', $tenantId)
            ->where('wa_id', $waId);

        if ($accountId !== null) {
            $query->where('whatsapp_business_setting_id', $accountId);
        }

        return $query->orderByDesc('last_message_at')->orderByDesc('id')->first();
    }

    public function contactName(int $tenantId, string $waId): ?string
    {
        return WhatsappContact::query()->where('crm_user_id', $tenantId)->where('wa_id', $waId)->value('name');
    }

    public function create(int $tenantId, string $waId, ?int $accountId, ?string $name): WhatsappConversation
    {
        return WhatsappConversation::query()->firstOrCreate([
            'crm_user_id' => $tenantId,
            'wa_id' => $waId,
            'whatsapp_business_setting_id' => $accountId,
        ], ['display_name' => $name, 'last_message_at' => now()]);
    }

    public function save(WhatsappConversation $conversation): void
    {
        $conversation->save();
    }
}
