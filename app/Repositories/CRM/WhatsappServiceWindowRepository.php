<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class WhatsappServiceWindowRepository
{
    public function conversation(int $tenantId, int $id): WhatsappConversation
    {
        return WhatsappConversation::query()->where('crm_user_id', $tenantId)->findOrFail($id);
    }

    public function setting(int $tenantId, ?int $id): WhatsappBusinessSetting
    {
        return WhatsappBusinessSetting::query()->where('crm_user_id', $tenantId)
            ->where('is_active', true)->whereKey($id)->firstOrFail();
    }

    /** @return Collection<int, WhatsappBusinessSetting> */
    public function accounts(int $tenantId): Collection
    {
        return WhatsappBusinessSetting::query()->where('crm_user_id', $tenantId)->where('is_active', true)
            ->orderBy('name')->get(['id', 'name', 'phone_number_id']);
    }

    public function lastInboundAt(int $tenantId, string $waId, ?int $accountId): ?Carbon
    {
        if ($accountId === null) {
            return null;
        }

        $message = WhatsappMessage::query()->where('crm_user_id', $tenantId)->where('direction', 'in')
            ->whereHas('conversation', fn (Builder $query) => $query->where('crm_user_id', $tenantId)
                ->where('wa_id', $waId)->where('whatsapp_business_setting_id', $accountId))
            ->orderByRaw('COALESCE(wa_timestamp, created_at) DESC')->orderByDesc('id')->first();

        return $message ? ($message->wa_timestamp ?? $message->created_at) : null;
    }
}
