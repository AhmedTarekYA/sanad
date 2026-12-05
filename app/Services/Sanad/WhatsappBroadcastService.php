<?php

namespace App\Services\Sanad;

use App\Models\CRM\CrmUser;
use App\Models\CRM\WhatsappBroadcast;
use App\Models\CRM\WhatsappBroadcastRecipient;
use App\Models\CRM\WhatsappContact;
use App\Models\CRM\WhatsappQuickReply;
use App\Repositories\CRM\WhatsappBroadcastRepository;
use App\Services\CRM\WhatsappServiceWindowService;
use App\Services\MainService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class WhatsappBroadcastService extends MainService
{
    public function __construct(
        protected WhatsappBroadcast $broadcast,
        protected WhatsappChatService $chatService,
        protected WhatsappServiceWindowService $templateService,
        protected WhatsappBroadcastRepository $repository,
    ) {
        $this->model = $broadcast;
        $this->fileFolder = null;
        $this->files = [];
    }

    public function listForUser(CrmUser $user): Collection
    {
        return $this->broadcast->query()
            ->where('crm_user_id', $user->tenantId())
            ->with(['whatsappBusinessSetting:id,name,phone_number_id'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /** @return array{templates: array<int, array<string, mixed>>, has_templates: bool, errors: array<int, string>} */
    public function templateOptionsForUser(CrmUser $user): array
    {
        $templates = [];
        $hasTemplates = false;
        $errors = [];
        foreach ($this->templateService->accounts($user->tenantId()) as $account) {
            try {
                $catalog = $this->templateService->accountCatalog($user->tenantId(), $account->id);
                $hasTemplates = $hasTemplates || $catalog['statuses'] !== [];
                foreach ($catalog['items'] as $template) {
                    $templates[] = array_merge($template, [
                        'account_id' => $account->id, 'account_name' => $account->name ?: $account->phone_number_id,
                    ]);
                }
            } catch (ConnectionException) {
                $errors[] = __('whatsapp_window.broadcast_load_error');
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }

        return ['templates' => $templates, 'has_templates' => $hasTemplates, 'errors' => array_values(array_unique($errors))];
    }

    /** @param array<string, mixed> $data */
    public function storeForUser(CrmUser $user, array $data): WhatsappBroadcast
    {
        abort_unless($user->canAccess('whatsapp_broadcasts'), 403);

        return $this->repository->save($user->tenantId(), null, $this->templateAttributes($user, $data) + [
            'audience_count' => 0, 'delivered_count' => 0, 'failed_count' => 0,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function updateForUser(CrmUser $user, int $id, array $data): WhatsappBroadcast
    {
        abort_unless($user->canAccess('whatsapp_broadcasts'), 403);
        $broadcast = $this->findForUser($user, $id);
        abort_if($broadcast === null, 404);
        abort_if(in_array($broadcast->status, ['sent', 'canceled', 'sending'], true), 422);

        return $this->repository->save($user->tenantId(), $id, $this->templateAttributes($user, $data));
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function templateAttributes(CrmUser $user, array $data): array
    {
        try {
            $this->templateService->prepareAccountTemplate($user->tenantId(), (int) $data['account_id'], [
                'template_name' => $data['template_name'], 'language' => $data['template_language'],
                'parameters' => $data['template_parameters'] ?? [],
            ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['template_name' => __('whatsapp_window.broadcast_load_error')]);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['template_name' => $exception->getMessage()]);
        }
        $scheduledAt = $data['type'] === 'scheduled' ? Carbon::parse($data['scheduled_at']) : null;

        return [
            'whatsapp_business_setting_id' => $data['account_id'], 'title' => trim($data['title']),
            'type' => $data['type'], 'message_body' => null, 'button_quick_reply_ids' => [],
            'template_name' => $data['template_name'], 'template_language' => $data['template_language'],
            'template_parameters' => $data['template_parameters'] ?? [],
            'scheduled_at' => $scheduledAt, 'status' => $scheduledAt ? 'scheduled' : 'draft',
        ];
    }

    public function findForUser(CrmUser $user, int $id): ?WhatsappBroadcast
    {
        return $this->broadcast->query()
            ->where('crm_user_id', $user->tenantId())
            ->find($id);
    }

    public function sendNowForUser(CrmUser $user, int $id): WhatsappBroadcast
    {
        $broadcast = $this->findForUser($user, $id);

        abort_if($broadcast === null, 404);

        $this->sendBatch($broadcast);

        return $broadcast->fresh(['whatsappBusinessSetting:id,name,phone_number_id']);
    }

    public function cancelForUser(CrmUser $user, int $id): ?WhatsappBroadcast
    {
        $broadcast = $this->findForUser($user, $id);

        if ($broadcast === null) {
            return null;
        }

        $broadcast->status = 'canceled';
        $broadcast->save();

        WhatsappBroadcastRecipient::query()
            ->where('broadcast_id', $broadcast->id)
            ->where('status', 'pending')
            ->update(['status' => 'canceled']);

        return $broadcast;
    }

    /**
     * @return array<string, mixed>
     */
    public function reportForUser(CrmUser $user, int $id): array
    {
        $broadcast = $this->findForUser($user, $id);

        abort_if($broadcast === null, 404);

        $items = WhatsappBroadcastRecipient::query()
            ->where('broadcast_id', $broadcast->id)
            ->leftJoin('whatsapp_contacts', function ($join) use ($user): void {
                $join->on('whatsapp_contacts.wa_id', '=', 'whatsapp_broadcast_recipients.wa_id')
                    ->where('whatsapp_contacts.crm_user_id', '=', $user->tenantId());
            })
            ->orderByDesc('whatsapp_broadcast_recipients.id')
            ->limit(500)
            ->get([
                'whatsapp_broadcast_recipients.id',
                'whatsapp_broadcast_recipients.wa_id',
                'whatsapp_contacts.name as contact_name',
                'whatsapp_broadcast_recipients.status',
                'whatsapp_broadcast_recipients.wamid',
                'whatsapp_broadcast_recipients.error',
                'whatsapp_broadcast_recipients.sent_at',
            ]);

        return [
            'broadcast' => $broadcast,
            'items' => $items,
        ];
    }

    public function sendDueBroadcasts(): int
    {
        $broadcasts = $this->broadcast->query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->get();

        $sent = 0;

        foreach ($broadcasts as $broadcast) {
            $this->sendBatch($broadcast);
            $sent++;
        }

        return $sent;
    }

    /**
     * @param  array<int, int|string>  $buttonIds
     * @return array<int, int>
     */
    protected function normalizedButtonIds(CrmUser $user, array $buttonIds): array
    {
        $buttonIds = array_values(array_filter(array_map('intval', $buttonIds)));

        if ($buttonIds === []) {
            return [];
        }

        $owned = WhatsappQuickReply::query()
            ->where('crm_user_id', $user->tenantId())
            ->where('is_active', true)
            ->whereIn('id', array_slice($buttonIds, 0, 3))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return array_values(array_intersect($buttonIds, $owned));
    }

    protected function sendBatch(WhatsappBroadcast $broadcast): void
    {
        if (in_array($broadcast->status, ['sent', 'canceled'], true)) {
            return;
        }

        $preparedTemplate = $broadcast->template_name ? $this->templateService->prepareAccountTemplate(
            (int) $broadcast->crm_user_id, (int) $broadcast->whatsapp_business_setting_id, [
                'template_name' => $broadcast->template_name, 'language' => $broadcast->template_language,
                'parameters' => $broadcast->template_parameters ?? [],
            ]
        ) : null;

        $broadcast->status = 'sending';
        $broadcast->save();

        $userId = (int) $broadcast->crm_user_id;
        $accountId = $broadcast->whatsapp_business_setting_id
            ? (int) $broadcast->whatsapp_business_setting_id
            : null;

        $buttons = $this->buttonsForBroadcast($broadcast);
        $sent = 0;
        $failed = 0;
        $audience = 0;

        WhatsappContact::query()
            ->where('crm_user_id', $userId)
            ->select(['wa_id'])
            ->orderBy('wa_id')
            ->chunk(200, function ($contacts) use ($broadcast, $userId, $accountId, $buttons, $preparedTemplate, &$sent, &$failed, &$audience): void {
                foreach ($contacts as $contact) {
                    $waId = trim((string) $contact->wa_id);

                    if ($waId === '') {
                        continue;
                    }

                    $audience++;

                    $recipient = WhatsappBroadcastRecipient::query()->updateOrCreate(
                        [
                            'broadcast_id' => $broadcast->id,
                            'wa_id' => $waId,
                        ],
                        [
                            'status' => 'pending',
                            'wamid' => null,
                            'error' => null,
                            'sent_at' => null,
                            'delivered_at' => null,
                        ]
                    );

                    try {
                        $result = $this->dispatchMessage($broadcast, $userId, $waId, $accountId, $buttons, $preparedTemplate);

                        $recipient->status = 'sent';
                        $recipient->wamid = data_get($result, 'messages.0.id');
                        $recipient->sent_at = now();
                        $recipient->save();
                        $sent++;
                    } catch (Throwable $e) {
                        $recipient->status = 'failed';
                        $recipient->error = $e->getMessage();
                        $recipient->save();
                        $failed++;
                    }
                }
            });

        $broadcast->status = 'sent';
        $broadcast->sent_at = now();
        $broadcast->audience_count = $audience;
        $broadcast->delivered_count = $sent;
        $broadcast->failed_count = $failed;
        $broadcast->save();
    }

    /**
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @return array<string, mixed>
     */
    protected function dispatchMessage(
        WhatsappBroadcast $broadcast,
        int $userId,
        string $waId,
        ?int $accountId,
        array $buttons,
        ?array $preparedTemplate = null,
    ): array {
        if ($preparedTemplate !== null) {
            return $this->chatService->sendTemplateMessage(
                $userId,
                $waId,
                (string) $broadcast->template_name,
                $broadcast->template_language ?: 'ar',
                $accountId,
                $preparedTemplate['components'],
                $preparedTemplate['preview'],
            );
        }

        if ($buttons !== []) {
            $body = trim((string) $broadcast->message_body);

            return $this->chatService->sendInteractiveButtonsMessage(
                $userId,
                $waId,
                $body !== '' ? $body : (string) $broadcast->title,
                $buttons,
                $accountId
            );
        }

        return $this->chatService->sendTextMessage(
            $userId,
            $waId,
            (string) $broadcast->message_body,
            $accountId
        );
    }

    /**
     * @return array<int, array{id: string, title: string}>
     */
    protected function buttonsForBroadcast(WhatsappBroadcast $broadcast): array
    {
        if ($broadcast->type === 'template') {
            return [];
        }

        $ids = is_array($broadcast->button_quick_reply_ids)
            ? array_slice(array_values(array_filter(array_map('intval', $broadcast->button_quick_reply_ids))), 0, 3)
            : [];

        if ($ids === []) {
            return [];
        }

        $replies = WhatsappQuickReply::query()
            ->where('crm_user_id', $broadcast->crm_user_id)
            ->where('is_active', true)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get(['id', 'title']);

        $buttons = [];

        foreach ($replies as $reply) {
            $title = trim((string) $reply->title);

            if ($title === '') {
                continue;
            }

            $buttons[] = [
                'id' => 'qr_'.$reply->id,
                'title' => mb_substr($title, 0, 20),
            ];
        }

        return $buttons;
    }
}
