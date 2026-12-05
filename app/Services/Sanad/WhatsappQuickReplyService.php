<?php

namespace App\Services\Sanad;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappQuickReply;
use App\Repositories\CRM\WhatsappQuickReplyRepository;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;

class WhatsappQuickReplyService extends MainService
{
    public function __construct(WhatsappQuickReply $model, private WhatsappQuickReplyRepository $repository)
    {
        $this->model = $model;
        $this->fileFolder = null;
        $this->files = [];
    }

    public function allForUser(CrmUser $user): Collection
    {
        return $this->repository->allForUser($user->tenantId());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeForUser(CrmUser $user, array $data): WhatsappQuickReply
    {
        return $this->repository->create([
            'crm_user_id' => $user->tenantId(),
            'title' => $this->normalizeString($data['title'] ?? null),
            'shortcut' => $this->normalizeString($data['shortcut'] ?? null),
            'body' => $this->normalizeString($data['body'] ?? null),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateForUser(CrmUser $user, int $id, array $data): WhatsappQuickReply
    {
        $item = $this->findForUser($user, $id);

        abort_if($item === null, 404);

        $attributes = [
            'title' => $this->normalizeString($data['title'] ?? null),
            'shortcut' => $this->normalizeString($data['shortcut'] ?? null),
            'body' => $this->normalizeString($data['body'] ?? null),
        ];

        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = (bool) $data['is_active'];
        }

        return $this->repository->update($item, $attributes);
    }

    public function deleteForUser(CrmUser $user, int $id): bool
    {
        $item = $this->findForUser($user, $id);

        if ($item === null) {
            return false;
        }

        return $this->repository->delete($item);
    }

    public function findForUser(CrmUser $user, int $id): ?WhatsappQuickReply
    {
        return $this->repository->findForUser($user->tenantId(), $id);
    }

    public function recordUsage(int $crmUserId, int $id): void
    {
        $this->repository->incrementUsageForUser($crmUserId, $id);
    }

    protected function normalizeString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
