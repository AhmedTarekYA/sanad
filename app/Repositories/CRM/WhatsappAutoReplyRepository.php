<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappBusinessHoursSetting;
use App\Models\CRM\WhatsappMessage;

class WhatsappAutoReplyRepository
{
    public function businessHoursForTenant(int $tenantId): ?WhatsappBusinessHoursSetting
    {
        return WhatsappBusinessHoursSetting::query()->where('crm_user_id', $tenantId)->first();
    }

    public function findIncoming(int $messageId): ?WhatsappMessage
    {
        return WhatsappMessage::query()->where('direction', 'in')->with('crmUser', 'conversation.whatsappBusinessSetting')->find($messageId);
    }

    public function hasNewerMessage(WhatsappMessage $message): bool
    {
        return WhatsappMessage::query()->where('crm_user_id', $message->crm_user_id)
            ->where('conversation_id', $message->conversation_id)->where('id', '>', $message->id)->exists();
    }

    public function claim(WhatsappMessage $message): bool
    {
        return WhatsappMessage::query()->whereKey($message->id)->whereNull('ai_reply_status')
            ->update(['ai_reply_status' => 'processing']) === 1;
    }

    public function finish(WhatsappMessage $message, string $status): void
    {
        WhatsappMessage::query()->whereKey($message->id)->update(['ai_reply_status' => $status]);
    }
}
