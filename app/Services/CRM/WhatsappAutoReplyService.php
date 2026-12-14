<?php

namespace App\Services\CRM;

use App\Jobs\SendWhatsappAiReply;
use App\Models\CRM\WhatsappBusinessHoursSetting;
use App\Models\CRM\WhatsappMessage;
use App\Repositories\CRM\CrmAiAssistantRepository;
use App\Repositories\CRM\WhatsappAutoReplyRepository;
use App\Services\Sanad\WhatsappChatService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappAutoReplyService
{
    public function __construct(
        private WhatsappAutoReplyRepository $repository,
        private CrmAiAssistantRepository $assistants,
        private WhatsappReplySuggestionService $suggestions,
    ) {}

    public function suggestionsEnabled(int $tenantId): bool
    {
        return $this->assistants->findForUser($tenantId)?->mode !== 'disabled';
    }

    public function isOutsideBusinessHours(WhatsappBusinessHoursSetting $settings, Carbon $instant): bool
    {
        if (! $settings->business_hours_enabled || ! $settings->hours) {
            return false;
        }

        try {
            $local = $instant->copy()->setTimezone($settings->timezone ?: config('app.timezone', 'UTC'));
        } catch (Throwable) {
            return false;
        }
        foreach ([$local->copy()->subDay(), $local->copy()] as $date) {
            $row = $settings->hours[strtolower($date->format('D'))] ?? null;
            if (! is_array($row) || empty($row['enabled'])) {
                continue;
            }
            $from = $row['from'] ?? '';
            $to = $row['to'] ?? '';
            if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $from)
                || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $to) || $from === $to) {
                return false;
            }
            $start = $date->copy()->setTimeFromTimeString($from);
            $end = $date->copy()->setTimeFromTimeString($to);
            if ($end->lte($start)) {
                $end->addDay();
            }
            if ($local->gte($start) && $local->lt($end)) {
                return false;
            }
        }

        return true;
    }

    private function eligible(WhatsappMessage $message): bool
    {
        $owner = $message->crmUser;
        if (! $owner || ! $owner->is_active || $owner->subscription_ends_at?->isPast()
            || ! $owner->canAccess('ai_assistant') || ! $owner->canAccess('whatsapp_chat')
            || ! $message->wamid || ! $message->whatsapp_business_setting_id) {
            return false;
        }
        if (! $message->conversation || $message->conversation->crm_user_id !== $message->crm_user_id
            || $message->conversation->whatsapp_business_setting_id !== $message->whatsapp_business_setting_id
            || $message->conversation->wa_id !== $message->from_wa_id) {
            return false;
        }
        $account = $message->conversation->whatsappBusinessSetting;
        if (! $account || $account->crm_user_id !== $message->crm_user_id || ! $account->is_active
            || ! $account->phone_number_id || ! $account->access_token || ! $account->api_version) {
            return false;
        }
        $assistant = $this->assistants->findForUser($message->crm_user_id);
        if (! $assistant || ! in_array($assistant->mode, ['night_shift', 'always_on'], true)
            || trim((string) $assistant->description) === '') {
            return false;
        }
        $receivedAt = $message->wa_timestamp ?? $message->created_at;
        if (! $receivedAt->gt(now()->subHours(24)) || ! $receivedAt->lte(now()->addMinute())) {
            return false;
        }
        if ($assistant->mode === 'always_on') {
            return true;
        }
        $hours = $this->repository->businessHoursForTenant($message->crm_user_id);
        if (! $hours) {
            return false;
        }

        return $this->isOutsideBusinessHours($hours, $receivedAt)
            && $this->isOutsideBusinessHours($hours, now());
    }

    /** @param array<int, int> $messageIds */
    public function enqueue(array $messageIds): bool
    {
        $queued = false;
        foreach ($messageIds as $id) {
            $message = $this->repository->findIncoming($id);
            if ($message && $this->eligible($message)) {
                SendWhatsappAiReply::dispatch($id)->onConnection('database')->onQueue('whatsapp-ai')
                    ->delay(now()->addSeconds(3))->afterCommit();
                $queued = true;
            }
        }

        return $queued;
    }

    public function reply(int $messageId, WhatsappChatService $chat): void
    {
        $message = $this->repository->findIncoming($messageId);
        if (! $message || ! $this->repository->claim($message)) {
            return;
        }
        try {
            if (! $this->eligible($message) || $this->repository->hasNewerMessage($message)) {
                $this->repository->finish($message, 'skipped');

                return;
            }
            $reply = $this->suggestWithRetry($message);
            if (! $this->eligible($message) || $this->repository->hasNewerMessage($message)) {
                $this->repository->finish($message, 'skipped');

                return;
            }
            $chat->sendTextMessage($message->crm_user_id, $message->from_wa_id, mb_substr($reply, 0, 4096),
                $message->whatsapp_business_setting_id, $message->wamid);
            $this->repository->finish($message, 'sent');
        } catch (Throwable $exception) {
            Log::warning('whatsapp.ai_reply.failed', [
                'tenant_id' => $message->crm_user_id, 'message_id' => $message->id, 'exception' => $exception::class,
            ]);
            $this->sendFallback($message, $chat);
            $this->repository->finish($message, 'failed');
        }
    }

    private function suggestWithRetry(WhatsappMessage $message): string
    {
        try {
            return $this->suggestions->suggest($message->crm_user_id, $message->conversation_id);
        } catch (Throwable) {
            usleep(500_000);

            return $this->suggestions->suggest($message->crm_user_id, $message->conversation_id);
        }
    }

    private function sendFallback(WhatsappMessage $message, WhatsappChatService $chat): void
    {
        try {
            $chat->sendTextMessage($message->crm_user_id, $message->from_wa_id, __('crm_ai.auto_reply_fallback'),
                $message->whatsapp_business_setting_id, $message->wamid);
        } catch (Throwable $exception) {
            Log::warning('whatsapp.ai_reply.fallback_failed', [
                'tenant_id' => $message->crm_user_id, 'message_id' => $message->id, 'exception' => $exception::class,
            ]);
        }
    }
}
