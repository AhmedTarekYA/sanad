<?php

namespace App\Services\CRM;

use App\Models\CRM\CrmUser;
use App\Repositories\CRM\WhatsappConversationAssignmentRepository;
use Illuminate\Database\Eloquent\Collection;

class WhatsappConversationAssignmentService
{
    public function __construct(private WhatsappConversationAssignmentRepository $repository) {}

    /** @return Collection<int, CrmUser> */
    public function assignees(CrmUser $user): Collection
    {
        $this->authorize($user);

        return $this->repository->assignees($user->tenantId());
    }

    /** @return array<int, array{id: int, message: string, created_at: string}> */
    public function history(CrmUser $user, int $conversationId): array
    {
        $this->authorize($user);

        return $this->repository->history($user->tenantId(), $conversationId)->map(fn ($event): array => [
            'id' => $event->id,
            'message' => $this->message($event->actor_name, $event->from_name, $event->to_name),
            'created_at' => $event->created_at->toIso8601String(),
        ])->all();
    }

    /** @return array{changed: bool, events: array<int, array{id: int, message: string, created_at: string}>} */
    public function assign(CrmUser $actor, int $conversationId, ?int $assigneeId): array
    {
        $this->authorize($actor);
        $event = $this->repository->assign($actor->tenantId(), $conversationId, $actor, $assigneeId);

        return ['changed' => $event !== null, 'events' => $this->history($actor, $conversationId)];
    }

    public function assignToSender(int $tenantId, int $conversationId, int $senderId): void
    {
        $sender = $this->repository->sender($tenantId, $senderId);

        if ($sender !== null && $sender->canAccess('whatsapp_chat')) {
            $this->repository->assign($tenantId, $conversationId, $sender, $sender->id);
        }
    }

    private function authorize(CrmUser $user): void
    {
        abort_unless($user->canAccess('whatsapp_chat'), 403);
    }

    private function message(string $actor, ?string $from, ?string $to): string
    {
        if ($from === null && $to !== null) {
            return __('whatsapp_assignment_event_assigned', ['actor' => $actor, 'assignee' => $to]);
        }
        if ($to === null) {
            return __('whatsapp_assignment_event_unassigned', ['actor' => $actor, 'assignee' => (string) $from]);
        }

        return __('whatsapp_assignment_event_reassigned', ['actor' => $actor, 'from' => (string) $from, 'to' => $to]);
    }
}
