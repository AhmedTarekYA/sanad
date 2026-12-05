<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;

class WhatsappContactRepository
{
    public function conversation(int $tenantId, int $id): WhatsappConversation
    {
        return WhatsappConversation::query()->where('crm_user_id', $tenantId)->findOrFail($id);
    }

    public function saveConversationContact(int $tenantId, WhatsappConversation $conversation, string $name): WhatsappContact
    {
        $contact = WhatsappContact::query()->firstOrCreate(
            ['crm_user_id' => $tenantId, 'wa_id' => $conversation->wa_id],
            ['registered_at' => now(), 'source' => 'whatsapp_chat']
        );
        $contact->name = $name;
        $contact->registered_at ??= now();
        $contact->save();
        WhatsappConversation::query()->where('crm_user_id', $tenantId)->where('wa_id', $conversation->wa_id)
            ->update(['display_name' => $name]);

        return $contact;
    }
}
