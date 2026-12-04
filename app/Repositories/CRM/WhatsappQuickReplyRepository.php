<?php

namespace App\Repositories\CRM;

use App\Models\CRM\WhatsappQuickReply;
use Illuminate\Database\Eloquent\Collection;

class WhatsappQuickReplyRepository
{
    public function __construct(private WhatsappQuickReply $model) {}

    /** @return Collection<int, WhatsappQuickReply> */
    public function allForUser(int $crmUserId): Collection
    {
        return $this->model->newQuery()->where('crm_user_id', $crmUserId)->latest('id')->get();
    }

    public function findForUser(int $crmUserId, int $id): ?WhatsappQuickReply
    {
        return $this->model->newQuery()->where('crm_user_id', $crmUserId)->find($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): WhatsappQuickReply
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(WhatsappQuickReply $reply, array $data): WhatsappQuickReply
    {
        $reply->update($data);

        return $reply;
    }

    public function delete(WhatsappQuickReply $reply): bool
    {
        return (bool) $reply->delete();
    }

    public function incrementUsageForUser(int $crmUserId, int $id): void
    {
        $this->model->newQuery()
            ->where('crm_user_id', $crmUserId)
            ->whereKey($id)
            ->where('is_active', true)
            ->increment('usage_count');
    }
}
