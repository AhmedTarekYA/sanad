<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappChatTag;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WhatsappConversationRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: Collection, pagination: array<string, int|null|bool>}
     */
    public function listForTenant(int $tenantId, array $filters): array
    {
        $limit = max(1, min((int) ($filters['limit'] ?? 50), 200));
        $offset = max(0, (int) ($filters['offset'] ?? 0));
        $status = trim((string) ($filters['status'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $tagId = isset($filters['tag_id']) && $filters['tag_id'] !== '' ? (int) $filters['tag_id'] : null;
        $accountId = isset($filters['account_id']) && $filters['account_id'] !== '' ? (int) $filters['account_id'] : null;
        $assignee = trim((string) ($filters['assigned_to'] ?? ''));

        $query = WhatsappConversation::query()->select([
            'whatsapp_conversations.id', 'whatsapp_conversations.crm_user_id',
            'whatsapp_conversations.assigned_crm_user_id', 'whatsapp_conversations.whatsapp_business_setting_id',
            'whatsapp_conversations.wa_id', 'whatsapp_conversations.display_name',
            'whatsapp_conversations.status', 'whatsapp_conversations.resolved_at',
            'whatsapp_conversations.last_message_at', 'whatsapp_conversations.unread_count',
        ])->addSelect('whatsapp_contacts.profile_pic as profile_pic')
            // One join instead of a correlated subquery per row: the contact photo used to
            // cost an extra lookup for every conversation in the page.
            ->leftJoin('whatsapp_contacts', function ($join) use ($tenantId): void {
                $join->on('whatsapp_contacts.wa_id', '=', 'whatsapp_conversations.wa_id')
                    ->where('whatsapp_contacts.crm_user_id', '=', $tenantId);
            })
            ->where('whatsapp_conversations.crm_user_id', $tenantId)
            ->with(['lastMessage', 'tags:id,name,color', 'assignedTo:id,name']);

        if (in_array($status, ['open', 'resolved'], true)) {
            $query->where('whatsapp_conversations.status', $status);
        }
        if ($accountId !== null) {
            $query->where('whatsapp_conversations.whatsapp_business_setting_id', $accountId);
        }
        if ($assignee === 'unassigned') {
            $query->whereNull('whatsapp_conversations.assigned_crm_user_id');
        } elseif (ctype_digit($assignee) && (int) $assignee > 0) {
            $query->where('whatsapp_conversations.assigned_crm_user_id', (int) $assignee)
                ->whereHas('assignedTo', fn (Builder $related): Builder => $related
                    ->where(fn (Builder $scope): Builder => $scope->whereKey($tenantId)->orWhere('tenant_owner_id', $tenantId)));
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn (Builder $inner): Builder => $inner
                ->where('whatsapp_conversations.wa_id', 'like', $like)
                ->orWhere('whatsapp_conversations.display_name', 'like', $like));
        }
        if ($tagId !== null) {
            $ownedTagId = WhatsappChatTag::query()->where('crm_user_id', $tenantId)->whereKey($tagId)->value('id');
            if ($ownedTagId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('tags', fn (Builder $inner): Builder => $inner->where('whatsapp_chat_tags.id', $ownedTagId));
            }
        }

        $items = $query->orderByDesc('whatsapp_conversations.last_message_at')->orderByDesc('whatsapp_conversations.id')
            ->offset($offset)->limit($limit + 1)->get();
        $hasMore = $items->count() > $limit;
        if ($hasMore) {
            $items = $items->take($limit)->values();
        }

        return [
            'items' => $items,
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'next_offset' => $hasMore ? $offset + $limit : null,
                'has_more' => $hasMore,
            ],
        ];
    }

    public function findByWaId(int $tenantId, string $waId, ?int $accountId): ?WhatsappConversation
    {
        $query = WhatsappConversation::query()
            ->where('crm_user_id', $tenantId)
            ->where('wa_id', $waId);

        if ($accountId !== null) {
            $query->where('whatsapp_business_setting_id', $accountId);
        }

        return $query->orderByDesc('whatsapp_conversations.last_message_at')->orderByDesc('whatsapp_conversations.id')->first();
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
