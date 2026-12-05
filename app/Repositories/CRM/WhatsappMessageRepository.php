<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WhatsappMessageRepository
{
    /** @return Collection<int, WhatsappMessage> */
    public function pageForConversation(int $tenantId, int $conversationId, ?int $beforeId, int $limit): Collection
    {
        return WhatsappMessage::query()->where('crm_user_id', $tenantId)->where('conversation_id', $conversationId)
            ->with([
                'sender' => fn ($query) => $query->select(['id', 'name', 'image'])
                    ->where(fn (Builder $query) => $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId)),
                'crmUser:id,name,image',
            ])
            ->when($beforeId !== null, fn (Builder $query) => $query->where('id', '<', $beforeId))
            ->orderByDesc('id')->limit($limit)->get();
    }

    public function contact(int $tenantId, string $waId): ?WhatsappContact
    {
        return WhatsappContact::query()->where('crm_user_id', $tenantId)->where('wa_id', $waId)->first();
    }
}
