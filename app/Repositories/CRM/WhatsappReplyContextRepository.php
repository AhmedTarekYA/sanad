<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmContactNote;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappConversationNote;
use App\Models\CRM\WhatsappMessage;

class WhatsappReplyContextRepository
{
    /** @return array{conversation: WhatsappConversation, customer: array<string, mixed>, messages: array<int, array<string, mixed>>, internal_notes: array<string, array<int, string>>} */
    public function forConversation(int $tenantId, int $conversationId, int $historyLimit): array
    {
        $conversation = WhatsappConversation::query()->where('crm_user_id', $tenantId)->findOrFail($conversationId);
        $contact = WhatsappContact::query()->where('crm_user_id', $tenantId)->where('wa_id', $conversation->wa_id)->first();
        $messages = WhatsappMessage::query()
            ->where('crm_user_id', $tenantId)->where('conversation_id', $conversation->id)
            ->orderByDesc('id')->limit(max(1, min($historyLimit, 60)))
            ->get(['direction', 'type', 'body'])->reverse()->values()->toArray();

        return [
            'conversation' => $conversation,
            'customer' => [
                'name' => $contact?->name ?: $conversation->display_name,
                'source' => $contact?->source,
                'note' => $contact?->note,
                'custom_fields' => $contact?->custom_fields,
            ],
            'messages' => $messages,
            'internal_notes' => [
                'customer' => $contact ? CrmContactNote::query()
                    ->where('whatsapp_contact_id', $contact->id)
                    ->whereHas('crmUser', fn ($query) => $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId))
                    ->orderByDesc('id')->limit(10)->pluck('note')->all() : [],
                'conversation' => WhatsappConversationNote::query()
                    ->where('conversation_id', $conversation->id)
                    ->whereHas('crmUser', fn ($query) => $query->where('id', $tenantId)->orWhere('tenant_owner_id', $tenantId))
                    ->orderByDesc('id')->limit(10)->pluck('body')->all(),
            ],
        ];
    }
}
