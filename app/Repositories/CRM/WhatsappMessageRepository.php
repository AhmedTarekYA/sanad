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
        return $this->threadQuery($tenantId, $conversationId)
            ->when($beforeId !== null, fn (Builder $query) => $query->where('id', '<', $beforeId))
            ->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * Messages newer than the given id, oldest first. Used by the chat poller so a
     * thread refresh fetches only what arrived instead of the whole visible page.
     *
     * @return Collection<int, WhatsappMessage>
     */
    public function newerThan(int $tenantId, int $conversationId, int $afterId, int $limit = 50): Collection
    {
        return $this->threadQuery($tenantId, $conversationId)
            ->where('id', '>', $afterId)
            ->orderBy('id')->limit($limit)->get();
    }

    public function contact(int $tenantId, string $waId): ?WhatsappContact
    {
        return WhatsappContact::query()->where('crm_user_id', $tenantId)->where('wa_id', $waId)->first();
    }

    private function threadQuery(int $tenantId, int $conversationId): Builder
    {
        return WhatsappMessage::query()->where('crm_user_id', $tenantId)->where('conversation_id', $conversationId)
            ->with([
                'sender' => fn ($query) => $query->select(['id', 'name', 'image'])
                    ->where(fn (Builder $query) => $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId)),
                'crmUser:id,name,image',
            ]);
    }
}
