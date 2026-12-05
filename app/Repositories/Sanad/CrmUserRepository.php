<?php

namespace App\Repositories\Sanad;

use App\Models\CRM\CrmAiAssistant;
use App\Models\CRM\CrmOffer;
use App\Models\CRM\CrmTeamMember;
use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBroadcast;
use App\Models\CRM\WhatsappBusinessSetting;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappConversation;
use App\Models\CRM\WhatsappMessage;
use App\Models\CRM\WhatsappQuickReply;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class CrmUserRepository
{
    public function __construct(private CrmUser $model) {}

    /**
     * @param  array{status?: mixed, date_from?: mixed, date_to?: mixed}  $filters
     * @return Builder<CrmUser>
     */
    public function primaryAccounts(array $filters = []): Builder
    {
        return $this->model->newQuery()->whereNull('tenant_owner_id')
            ->when(isset($filters['status']) && $filters['status'] !== '', fn (Builder $query) => $query->where('is_active', (bool) $filters['status']))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']))
            ->latest();
    }

    public function findPrimaryAccount(int $id): CrmUser
    {
        return $this->primaryAccounts()->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): CrmUser
    {
        return $this->model->newQuery()->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(CrmUser $user, array $data): void
    {
        $user->update($data);
    }

    public function delete(CrmUser $user): void
    {
        $user->delete();
    }

    /** @return LengthAwarePaginator<int, CrmUser> */
    public function tenantUsers(int $tenantId): LengthAwarePaginator
    {
        return $this->model->newQuery()->where('tenant_owner_id', $tenantId)->latest('id')
            ->paginate(15, ['id', 'name', 'email', 'phone', 'image', 'role', 'is_active', 'created_at'], 'users_page')
            ->withQueryString();
    }

    /** @return LengthAwarePaginator<int, CrmTeamMember> */
    public function teamMembers(int $tenantId): LengthAwarePaginator
    {
        return CrmTeamMember::query()->where('crm_user_id', $tenantId)->withCount(['schedules' => fn (Builder $query) => $query->where('is_active', true)])->orderBy('name')->orderBy('id')
            ->paginate(15, ['id', 'name', 'phone', 'specialty', 'photo', 'session_duration', 'is_active'], 'team_page')
            ->withQueryString();
    }

    /** @return Collection<int, WhatsappBusinessSetting> */
    public function whatsappAccounts(int $tenantId): Collection
    {
        return WhatsappBusinessSetting::query()->where('crm_user_id', $tenantId)->orderBy('id')
            ->get(['id', 'name', 'phone_number_id', 'is_active']);
    }

    /** @return array<string, mixed> */
    public function statistics(int $tenantId): array
    {
        $users = $this->groupedCounts($this->model->newQuery()->where('tenant_owner_id', $tenantId), 'is_active');
        $team = $this->groupedCounts(CrmTeamMember::query()->where('crm_user_id', $tenantId), 'is_active');
        $messages = $this->groupedCounts(WhatsappMessage::query()->where('crm_user_id', $tenantId), 'direction');
        $conversations = $this->groupedCounts(WhatsappConversation::query()->where('crm_user_id', $tenantId), 'status');
        $catalogue = $this->groupedCounts(CrmOffer::query()->where('crm_user_id', $tenantId), 'is_offer');
        $broadcasts = $this->groupedCounts(WhatsappBroadcast::query()->where('crm_user_id', $tenantId), 'status');
        $assistant = CrmAiAssistant::query()->where('crm_user_id', $tenantId)->first(['id', 'documents']);

        return [
            'users' => array_sum($users),
            'active_users' => $users[1] ?? 0,
            'team' => array_sum($team),
            'active_team' => $team[1] ?? 0,
            'contacts' => WhatsappContact::query()->where('crm_user_id', $tenantId)->count(),
            'messages' => array_sum($messages),
            'inbound_messages' => $messages['in'] ?? 0,
            'outbound_messages' => $messages['out'] ?? 0,
            'conversations' => array_sum($conversations),
            'open_conversations' => $conversations['open'] ?? 0,
            'resolved_conversations' => $conversations['resolved'] ?? 0,
            'unread_messages' => (int) WhatsappConversation::query()->where('crm_user_id', $tenantId)->sum('unread_count'),
            'last_message_at' => WhatsappMessage::query()->where('crm_user_id', $tenantId)->max('wa_timestamp'),
            'products' => $catalogue[0] ?? 0,
            'offers' => $catalogue[1] ?? 0,
            'expired_offers' => CrmOffer::query()->where('crm_user_id', $tenantId)->where('is_offer', true)->whereDate('ends_at', '<', today())->count(),
            'broadcasts' => array_sum($broadcasts),
            'draft_broadcasts' => $broadcasts['draft'] ?? 0,
            'scheduled_broadcasts' => $broadcasts['scheduled'] ?? 0,
            'sending_broadcasts' => $broadcasts['sending'] ?? 0,
            'sent_broadcasts' => $broadcasts['sent'] ?? 0,
            'canceled_broadcasts' => $broadcasts['canceled'] ?? 0,
            'quick_replies' => WhatsappQuickReply::query()->where('crm_user_id', $tenantId)->count(),
            'assistant_configured' => $assistant !== null,
            'assistant_documents' => count($assistant?->documents ?? []),
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @return array<int|string, int>
     */
    private function groupedCounts(Builder $query, string $column): array
    {
        return $query->select($column)->selectRaw('COUNT(*) as aggregate')->groupBy($column)
            ->pluck('aggregate', $column)->map(fn (int|string $count): int => (int) $count)->all();
    }
}
