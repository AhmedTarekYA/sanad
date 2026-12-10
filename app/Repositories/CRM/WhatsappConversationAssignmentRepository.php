<?php

namespace App\Repositories\CRM;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappConversationAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class WhatsappConversationAssignmentRepository
{
    public function sender(int $tenantId, int $senderId): ?CrmUser
    {
        return CrmUser::query()->where('is_active', true)
            ->where(fn ($query) => $query->whereKey($tenantId)->orWhere('tenant_owner_id', $tenantId))
            ->find($senderId);
    }

    /** @return Collection<int, CrmUser> */
    public function assignees(int $tenantId): Collection
    {
        return CrmUser::query()->where('is_active', true)
            ->where(fn ($query) => $query->whereKey($tenantId)->orWhere('tenant_owner_id', $tenantId))
            ->orderBy('name')->orderBy('id')->get(['id', 'name']);
    }

    public function assign(int $tenantId, int $conversationId, CrmUser $actor, ?int $assigneeId): ?WhatsappConversationAssignment
    {
        return DB::transaction(function () use ($tenantId, $conversationId, $actor, $assigneeId): ?WhatsappConversationAssignment {
            $conversation = WhatsappConversation::query()->where('crm_user_id', $tenantId)
                ->lockForUpdate()->findOrFail($conversationId);
            $previousAssignee = $conversation->assigned_crm_user_id === null
                ? null
                : CrmUser::query()->find($conversation->assigned_crm_user_id);
            $assignee = $assigneeId === null
                ? null
                : CrmUser::query()->where('is_active', true)
                    ->where(fn ($query) => $query->whereKey($tenantId)->orWhere('tenant_owner_id', $tenantId))
                    ->findOrFail($assigneeId);

            if ($conversation->assigned_crm_user_id === $assignee?->id) {
                return null;
            }

            $conversation->assigned_crm_user_id = $assignee?->id;
            $conversation->save();

            return WhatsappConversationAssignment::query()->create([
                'tenant_id' => $tenantId,
                'conversation_id' => $conversation->id,
                'actor_crm_user_id' => $actor->id,
                'from_crm_user_id' => $previousAssignee?->id,
                'to_crm_user_id' => $assignee?->id,
                'actor_name' => $actor->name,
                'from_name' => $previousAssignee?->name,
                'to_name' => $assignee?->name,
            ]);
        });
    }

    /** @return Collection<int, WhatsappConversationAssignment> */
    public function history(int $tenantId, int $conversationId): Collection
    {
        WhatsappConversation::query()->where('crm_user_id', $tenantId)->findOrFail($conversationId);

        return WhatsappConversationAssignment::query()->where('tenant_id', $tenantId)
            ->where('conversation_id', $conversationId)->latest('id')->limit(20)->get()->reverse()->values();
    }
}
